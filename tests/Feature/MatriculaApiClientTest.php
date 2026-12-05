<?php

namespace Tests\Feature;

use App\Exceptions\MatriculaApiException;
use App\Services\Integracion\MatriculaApiClient;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Sleep;
use Tests\TestCase;

class MatriculaApiClientTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Sleep::fake(); // los reintentos no esperan de verdad
        config(['academico.matricula.url' => 'https://matricula.test/api/v1', 'academico.matricula.token' => 'sismat_prueba']);
    }

    public function test_envia_el_token_y_lee_los_catalogos(): void
    {
        Http::fake(['matricula.test/api/v1/programas' => Http::response(['data' => [['id' => 1, 'nombre' => 'APSTI']]])]);

        $this->assertSame('APSTI', app(MatriculaApiClient::class)->programas()[0]['nombre']);
        Http::assertSent(fn (Request $r) => $r->hasHeader('Authorization', 'Bearer sismat_prueba') && $r->hasHeader('Accept', 'application/json'));
    }

    public function test_recorre_todas_las_paginas_de_matriculados(): void
    {
        Http::fake(['matricula.test/api/v1/periodos/3/matriculados*' => Http::sequence()
            ->push(['data' => [['curso_id' => 1]], 'meta' => ['pagina' => 1, 'ultima_pagina' => 2]])
            ->push(['data' => [['curso_id' => 2]], 'meta' => ['pagina' => 2, 'ultima_pagina' => 2]])]);

        $this->assertCount(2, app(MatriculaApiClient::class)->matriculados(3));
        Http::assertSentCount(2);
    }

    public function test_no_corta_en_silencio_si_hay_demasiadas_paginas(): void
    {
        Http::fake(['*' => Http::response(['data' => [['curso_id' => 1]], 'meta' => ['pagina' => 1, 'ultima_pagina' => MatriculaApiClient::MAX_PAGINAS + 1]])]);
        $this->assertMensaje(fn () => app(MatriculaApiClient::class)->matriculados(3), 'el tope es '.MatriculaApiClient::MAX_PAGINAS);
        Http::assertSentCount(1);
    }

    public function test_falla_si_la_lista_cambio_mientras_se_descargaba(): void
    {
        Http::fake(['*' => Http::sequence()
            ->push(['data' => [['curso_id' => 1]], 'meta' => ['pagina' => 1, 'ultima_pagina' => 2, 'total' => 3]])
            ->push(['data' => [['curso_id' => 2]], 'meta' => ['pagina' => 2, 'ultima_pagina' => 2, 'total' => 3]])]);
        $this->assertMensaje(fn () => app(MatriculaApiClient::class)->matriculados(3), 'cambió mientras se descargaba (2 de 3)');
    }

    public function test_pide_solo_los_matriculados_de_un_curso(): void
    {
        Http::fake(['*' => Http::response(['data' => [], 'meta' => ['pagina' => 1, 'ultima_pagina' => 1, 'total' => 0]])]);
        app(MatriculaApiClient::class)->matriculados(3, 13);
        Http::assertSent(fn (Request $r) => str_contains($r->url(), 'periodos/3/matriculados') && $r['curso_id'] === 13 && $r['page'] === 1);
    }

    public function test_puede_conectarse_por_127_0_0_1_sin_cambiar_el_host(): void
    {
        $cliente = app(MatriculaApiClient::class);
        $this->assertSame([], $cliente->opcionesCurl());

        config(['academico.matricula.url' => 'https://matriculas.navussync.com/api/v1', 'academico.matricula.ip' => '127.0.0.1']);
        $this->assertSame([CURLOPT_RESOLVE => ['matriculas.navussync.com:443:127.0.0.1']], $cliente->opcionesCurl());
    }

    public function test_mensajes_claros_ante_errores(): void
    {
        $cliente = app(MatriculaApiClient::class);

        Http::fake(['*' => Http::response(['message' => 'Unauthenticated.'], 401)]);
        $this->assertMensaje(fn () => $cliente->periodos(), 'rechazó el token');

        config(['academico.matricula.token' => null]);
        $this->assertMensaje(fn () => $cliente->periodos(), 'Falta configurar');
    }

    public function test_avisa_si_matricula_no_acepta_la_ip_del_servidor(): void
    {
        Http::fake(['*' => Http::response(['message' => 'Acceso a la API no permitido desde esta dirección.'], 403)]);
        $this->assertMensaje(fn () => app(MatriculaApiClient::class)->periodos(), 'API_IPS_PERMITIDAS');
    }

    public function test_reintenta_si_se_corta_la_conexion(): void
    {
        Http::fake(['*' => Http::sequence()->pushFailedConnection()->push(['data' => []])]);
        $this->assertSame([], app(MatriculaApiClient::class)->periodos());
    }

    public function test_si_matricula_no_responde_avisa(): void
    {
        Http::fake(['*' => fn () => throw new ConnectionException('caído')]);
        $this->assertMensaje(fn () => app(MatriculaApiClient::class)->periodos(), 'No se pudo conectar');
    }

    public function test_no_reintenta_errores_del_cliente(): void
    {
        Http::fake(['*' => Http::response(['message' => 'El acta no se registró'], 422)]);
        $this->assertMensaje(fn () => app(MatriculaApiClient::class)->enviarActa(['codigo' => 'X']), 'El acta no se registró');
        Http::assertSentCount(1);
    }

    private function assertMensaje(callable $accion, string $texto): void
    {
        try {
            $accion();
            $this->fail('Se esperaba MatriculaApiException');
        } catch (MatriculaApiException $e) {
            $this->assertStringContainsString($texto, $e->getMessage());
        }
    }
}
