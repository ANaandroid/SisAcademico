<?php

namespace App\Services\Integracion;

use App\Exceptions\MatriculaApiException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

/**
 * Cliente de la API v1 del Sistema de Matrículas (sistema-matriculas/docs/API.md).
 * Reintenta solo los cortes de conexión y los errores 5xx; un 4xx se informa tal cual.
 */
class MatriculaApiClient
{
    public function configurado(): bool
    {
        return filled(config('academico.matricula.url')) && filled(config('academico.matricula.token'));
    }

    /** @return list<array<string, mixed>> */
    public function programas(): array
    {
        return $this->get('programas')['data'];
    }

    /** @return list<array<string, mixed>> */
    public function cursos(): array
    {
        return $this->get('cursos')['data'];
    }

    /** @return list<array<string, mixed>> */
    public function periodos(): array
    {
        return $this->get('periodos')['data'];
    }

    /** Tope de páginas de matriculados (500 filas cada una en Matrícula): pasarlo es un error, no un corte silencioso. */
    public const MAX_PAGINAS = 200;

    /**
     * Todos los matriculados (matrícula confirmada) de un período, o de un curso del período, recorriendo las páginas.
     * Fase 7.6: si hay más páginas que el tope, o si al final no llegaron tantas filas como dice «total»
     * (cambiaron mientras se leían), falla con un mensaje en vez de devolver una lista incompleta.
     *
     * @return list<array<string, mixed>>
     */
    public function matriculados(int $periodoRefId, ?int $cursoRefId = null): array
    {
        $filas = [];
        $pagina = 1;
        $total = null;
        do {
            $respuesta = $this->get("periodos/{$periodoRefId}/matriculados", array_filter(['page' => $pagina, 'curso_id' => $cursoRefId]));
            array_push($filas, ...$respuesta['data']);
            $ultima = (int) ($respuesta['meta']['ultima_pagina'] ?? 1);
            $total = isset($respuesta['meta']['total']) ? (int) $respuesta['meta']['total'] : null;
            if ($ultima > self::MAX_PAGINAS) {
                throw new MatriculaApiException("El Sistema de Matrículas tiene {$ultima} páginas de matriculados y el tope es ".self::MAX_PAGINAS.'. No se importó nada para no dejar la lista incompleta: sincronice por curso o pida ampliar el tope.');
            }
        } while (++$pagina <= $ultima);

        if ($total !== null && count($filas) !== $total) {
            throw new MatriculaApiException('La lista de matriculados cambió mientras se descargaba ('.count($filas)." de {$total}). No se importó nada: vuelva a sincronizar en un momento.");
        }

        return $filas;
    }

    /**
     * Envía un acta (Fase 5). Devuelve el cuerpo de la respuesta 200/201.
     *
     * @param  array<string, mixed>  $acta
     * @return array<string, mixed>
     */
    public function enviarActa(array $acta): array
    {
        return $this->procesar(fn () => $this->http()->post('actas', $acta));
    }

    /** @return array<string, mixed> */
    private function get(string $ruta, array $query = []): array
    {
        $cuerpo = $this->procesar(fn () => $this->http()->get($ruta, $query));
        if (! isset($cuerpo['data']) || ! is_array($cuerpo['data'])) {
            throw new MatriculaApiException('El Sistema de Matrículas respondió en un formato inesperado.');
        }

        return $cuerpo;
    }

    /** @return array<string, mixed> */
    private function procesar(callable $peticion): array
    {
        if (! $this->configurado()) {
            throw new MatriculaApiException('Falta configurar la conexión con el Sistema de Matrículas (MATRICULA_API_URL y MATRICULA_API_TOKEN en el .env).');
        }

        try {
            /** @var Response $respuesta */
            $respuesta = $peticion();
        } catch (ConnectionException) {
            throw new MatriculaApiException('No se pudo conectar con el Sistema de Matrículas. Revise la conexión e inténtelo más tarde.');
        } catch (RequestException $e) {
            $respuesta = $e->response; // 5xx después de los reintentos
        }

        if ($respuesta->successful()) {
            return (array) $respuesta->json();
        }

        $mensaje = match (true) {
            $respuesta->status() === 401 => 'El Sistema de Matrículas rechazó el token (401): venció o fue revocado. Pida un token nuevo y actualice MATRICULA_API_TOKEN.',
            $respuesta->status() === 403 && str_contains((string) $respuesta->json('message'), 'dirección') => 'El Sistema de Matrículas no acepta peticiones desde la IP de este servidor (403). Agréguela a API_IPS_PERMITIDAS en el .env de Matrícula.',
            $respuesta->status() === 403 => 'El token no tiene permiso para esta operación o el cliente está desactivado en Matrícula (403).',
            $respuesta->status() === 429 => 'Demasiadas peticiones al Sistema de Matrículas. Espere un minuto e inténtelo de nuevo.',
            $respuesta->serverError() => 'El Sistema de Matrículas tuvo un error interno ('.$respuesta->status().'). Inténtelo más tarde.',
            default => (string) ($respuesta->json('message') ?: 'El Sistema de Matrículas respondió con el código '.$respuesta->status().'.'),
        };

        throw new MatriculaApiException($mensaje, $respuesta->status(), (array) $respuesta->json());
    }

    /** Opciones de cURL: con MATRICULA_API_IP se conecta a esa IP sin cambiar el nombre del host (CURLOPT_RESOLVE). */
    public function opcionesCurl(): array
    {
        $ip = config('academico.matricula.ip');
        $url = parse_url((string) config('academico.matricula.url'));
        if (blank($ip) || empty($url['host'])) {
            return [];
        }
        $puerto = $url['port'] ?? (($url['scheme'] ?? 'https') === 'https' ? 443 : 80);

        return [CURLOPT_RESOLVE => ["{$url['host']}:{$puerto}:{$ip}"]];
    }

    private function http(): PendingRequest
    {
        return Http::baseUrl(rtrim((string) config('academico.matricula.url'), '/'))
            ->withOptions(['curl' => $this->opcionesCurl()])
            ->withToken((string) config('academico.matricula.token'))
            ->acceptJson()
            ->timeout(config('academico.matricula.timeout'))
            ->connectTimeout(5)
            ->retry(3, 500, fn ($e) => $e instanceof ConnectionException
                || ($e instanceof RequestException && $e->response->serverError()), throw: false);
    }
}
