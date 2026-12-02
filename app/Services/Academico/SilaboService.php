<?php

namespace App\Services\Academico;

use App\Enums\EstadoSilabo;
use App\Exceptions\ReglaNegocioException;
use App\Mail\Aviso;
use App\Models\Asignacion;
use App\Models\Silabo;
use App\Models\User;
use App\Services\AuditoriaService;
use App\Services\NotificacionService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

/** RF-A07: el docente sube el sílabo (PDF); el jefe lo aprueba u observa. Archivos en el disco privado. */
class SilaboService
{
    public const DISCO = 'local';

    public function __construct(private AuditoriaService $auditoria) {}

    public function subir(Asignacion $asignacion, UploadedFile $archivo): Silabo
    {
        $asignacion->loadMissing(['periodo', 'curso', 'silabo']);
        if (! $asignacion->periodo->estaActivo()) {
            throw new ReglaNegocioException('Solo se suben sílabos de cursos del período activo.');
        }
        if ($asignacion->silabo?->estado === EstadoSilabo::APROBADO) {
            throw new ReglaNegocioException('El sílabo ya fue aprobado. Si necesita cambiarlo, pida a la Unidad Académica que lo observe.');
        }
        // La extensión y el tipo MIME los revisa el FormRequest; aquí, la firma real del archivo.
        if (file_get_contents($archivo->getRealPath(), false, null, 0, 5) !== '%PDF-') {
            throw new ReglaNegocioException('El archivo no es un PDF válido.');
        }

        $anterior = $asignacion->silabo?->archivo;
        $ruta = $archivo->storeAs("silabos/{$asignacion->periodo->nombre}", $asignacion->id.'-'.bin2hex(random_bytes(8)).'.pdf', self::DISCO);
        if ($ruta === false) {
            throw new ReglaNegocioException('No se pudo guardar el archivo. Intente de nuevo.');
        }

        $silabo = DB::transaction(function () use ($asignacion, $archivo, $ruta) {
            $silabo = Silabo::updateOrCreate(['asignacion_id' => $asignacion->id], [
                'archivo' => $ruta,
                'nombre_original' => mb_substr($archivo->getClientOriginalName(), 0, 150),
                'tamano' => $archivo->getSize(),
                'estado' => EstadoSilabo::PENDIENTE, 'observacion' => null,
                'subido_en' => now(), 'revisado_por' => null, 'revisado_en' => null,
            ]);
            $this->auditoria->registrar('subir_silabo', $asignacion, $asignacion->descripcion());

            return $silabo;
        });
        if ($anterior && $anterior !== $ruta) {
            Storage::disk(self::DISCO)->delete($anterior);
        }

        return $silabo;
    }

    public function aprobar(Silabo $silabo, User $jefe): void
    {
        $this->revisar($silabo, $jefe, EstadoSilabo::APROBADO, null);
    }

    public function observar(Silabo $silabo, User $jefe, string $observacion): void
    {
        $this->revisar($silabo, $jefe, EstadoSilabo::OBSERVADO, $observacion);
    }

    private function revisar(Silabo $silabo, User $jefe, EstadoSilabo $estado, ?string $observacion): void
    {
        $silabo->loadMissing('asignacion.curso', 'asignacion.docente.user');
        // Se revisa lo pendiente; uno aprobado se puede observar para que el docente lo corrija.
        $permitido = $silabo->estado === EstadoSilabo::PENDIENTE || ($silabo->estado === EstadoSilabo::APROBADO && $estado === EstadoSilabo::OBSERVADO);
        if (! $permitido) {
            throw new ReglaNegocioException("El sílabo está «{$silabo->estado->label()}»: no hay nada que revisar.");
        }

        $silabo->update(['estado' => $estado, 'observacion' => $observacion, 'revisado_por' => $jefe->id, 'revisado_en' => now()]);
        $curso = $silabo->asignacion->descripcion();
        $this->auditoria->registrar($estado === EstadoSilabo::APROBADO ? 'aprobar_silabo' : 'observar_silabo', $silabo->asignacion, $curso.($observacion ? ': '.$observacion : ''));
        $this->avisar($silabo, $estado, $curso, $observacion);
    }

    private function avisar(Silabo $silabo, EstadoSilabo $estado, string $curso, ?string $observacion): void
    {
        $docente = $silabo->asignacion->docente;
        $lineas = $estado === EstadoSilabo::APROBADO
            ? ["La Unidad Académica aprobó el sílabo de {$curso}."]
            : ["La Unidad Académica observó el sílabo de {$curso}.", 'Observación: '.$observacion, 'Corríjalo y vuelva a subirlo.'];
        try {
            NotificacionService::enviar($docente->user->email, new Aviso('Sílabo '.mb_strtolower($estado->label()), $docente->nombreCompleto(), $lineas, route('silabos.index'), 'Ver mis sílabos'));
        } catch (\Throwable $e) {
            Log::error('No se pudo avisar la revisión del sílabo', ['silabo' => $silabo->id, 'error' => $e->getMessage()]);
        }
    }
}
