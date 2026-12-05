<?php

namespace Tests\Feature;

use App\Enums\Rol;
use App\Mail\Aviso;
use App\Mail\RespaldoBaseDatos;
use App\Models\User;
use App\Services\RespaldoService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/** Fase 7.4: respaldo diario, copia por correo, aviso si falla y prueba de restauración en otra base. */
class RespaldoTest extends TestCase
{
    use RefreshDatabase;

    private string $dir;

    private string $basePrueba;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        $this->dir = app(RespaldoService::class)->directorio();
        File::deleteDirectory($this->dir);
        $this->basePrueba = storage_path('framework/testing/respaldo-prueba.sqlite');
        File::ensureDirectoryExists(dirname($this->basePrueba));
        File::put($this->basePrueba, '');
        config(['database.connections.respaldo_prueba.driver' => 'sqlite', 'database.connections.respaldo_prueba.database' => $this->basePrueba]);
        DB::purge('respaldo_prueba');
    }

    protected function tearDown(): void
    {
        DB::purge('respaldo_prueba');
        File::deleteDirectory($this->dir);
        File::delete($this->basePrueba);
        parent::tearDown();
    }

    public function test_el_volcado_lleva_estructura_datos_y_conteos_pero_no_las_sesiones(): void
    {
        User::factory()->rol(Rol::ADMIN)->create(['name' => "O'Brien \"Prueba\"", 'email' => 'respaldo@iestp.test']);

        $sql = gzdecode(file_get_contents(app(RespaldoService::class)->respaldarBaseDeDatos()));

        $this->assertStringContainsString('CREATE TABLE "users"', $sql);
        $this->assertStringContainsString("'O''Brien \"Prueba\"'", $sql); // comillas escapadas
        $this->assertStringContainsString('CREATE TABLE "sessions"', $sql);
        $this->assertStringNotContainsString('INSERT INTO "sessions"', $sql);
        $this->assertMatchesRegularExpression('/^-- Filas: \{.*"users":1.*\}$/m', $sql);
    }

    public function test_crea_rota_y_envia_la_copia_por_correo(): void
    {
        config(['academico.respaldos.correo' => 'respaldos@iestp.test', 'academico.respaldos.conservar' => 2]);
        File::ensureDirectoryExists($this->dir);
        foreach (['20260101-000000', '20260102-000000', '20260103-000000'] as $fecha) {
            File::put($this->dir."/bd-{$fecha}.sql.gz", 'x');
        }

        $this->artisan('respaldo:crear --sin-archivos')->assertSuccessful();

        $restantes = collect(File::glob($this->dir.'/bd-*.sql.gz'))->map(fn ($r) => basename($r))->sort()->values();
        $this->assertCount(2, $restantes);
        $this->assertSame('bd-20260103-000000.sql.gz', $restantes[0]);
        Mail::assertSent(RespaldoBaseDatos::class, fn ($m) => $m->hasTo('respaldos@iestp.test') && count($m->attachments()) === 1);
    }

    public function test_si_el_respaldo_falla_avisa_por_correo(): void
    {
        config(['academico.respaldos.correo' => 'respaldos@iestp.test', 'academico.respaldos.directorio' => 'composer.json/respaldos']);

        $this->artisan('respaldo:crear --sin-archivos')->expectsOutputToContain('ERROR')->assertFailed();
        Mail::assertSent(Aviso::class, fn (Aviso $m) => $m->hasTo('respaldos@iestp.test') && str_contains($m->asunto, 'FALLÓ'));
    }

    public function test_la_restauracion_se_comprueba_en_otra_base_y_luego_se_vacia(): void
    {
        $this->usuario(Rol::ADMIN);
        $this->docente();
        $this->artisan('respaldo:crear --sin-correo')->assertSuccessful();

        $this->artisan('respaldo:probar')
            ->expectsOutputToContain('Restauración comprobada')
            ->assertSuccessful();

        $this->assertSame([], Schema::connection('respaldo_prueba')->getTableListing()); // no deja datos personales
    }

    public function test_un_respaldo_incompleto_no_pasa_la_prueba(): void
    {
        $this->usuario(Rol::ADMIN);
        $ruta = app(RespaldoService::class)->respaldarBaseDeDatos();
        // Simula un archivo dañado: dice que había 2 usuarios, pero solo trae 1.
        file_put_contents($ruta, gzencode(preg_replace('/"users":1/', '"users":2', gzdecode(file_get_contents($ruta)))));

        $this->artisan('respaldo:probar', ['archivo' => $ruta])
            ->expectsOutputToContain('NO coincide')
            ->assertFailed();
    }

    public function test_nunca_restaura_sobre_la_base_de_produccion(): void
    {
        $this->artisan('respaldo:crear --sin-correo')->assertSuccessful();
        config(['database.connections.respaldo_prueba.database' => config('database.connections.sqlite.database')]);
        DB::purge('respaldo_prueba');

        $this->artisan('respaldo:probar')->expectsOutputToContain('la restauración la borraría')->assertFailed();
        $this->assertTrue(Schema::hasTable('users'));
    }
}
