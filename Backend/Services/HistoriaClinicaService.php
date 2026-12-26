<?php 

namespace Backend\Services;

use Backend\Interfaces\IHistoriaClinica;
use Backend\Models\AccesoDenegadoException;
use Backend\Models\Usuario;
use Backend\Models\Rol;
use InvalidArgumentException;

class HistoriaClinicaService
{
    private const MOTIVO_MIN = 10;
    private const MOTIVO_MAX = 255;
    private const TEXTO_MAX= 2000;

    public function __construct(private IHistoriaClinica $repositorio){}

    public function corregirConsulta(
        int $idConsulta,
        string $diagnostico,
        string $tratamiento,
        Usuario $usuario,
        string $motivo
    ): void
    {
        if ($usuario->id === null || !$usuario->isActivo || $usuario->rol !== Rol::VETERINARIO){
            throw new AccesoDenegadoException('Solo un veterinario puede corregir una consulta');
        }

        $diagnostico = trim($diagnostico);
        $tratamiento = trim($tratamiento);
        $motivo = trim($motivo);

        if ($diagnostico === '' || mb_strlen($diagnostico) > self::TEXTO_MAX) {
            throw new InvalidArgumentException(
                'El diagnóstico es obligatorio y admite hasta ' . self::TEXTO_MAX . ' caracteres'
            );
        }
        if ($tratamiento === '' || mb_strlen($tratamiento) > self::TEXTO_MAX) {
            throw new InvalidArgumentException(
                'El tratamiento es obligatorio y admite hasta ' . self::TEXTO_MAX . ' caracteres'
            );
        }
        if (mb_strlen($motivo) < self::MOTIVO_MIN || mb_strlen($motivo) > self::MOTIVO_MAX) {
            throw new InvalidArgumentException(
                'El motivo de la corrección debe tener entre ' . self::MOTIVO_MIN . ' y ' . self::MOTIVO_MAX . ' caracteres'
            );
        }

        $this->repositorio->corregirConsulta($idConsulta, $diagnostico, $tratamiento, $usuario->id, $motivo);
    }

    public function obtenerCambios(int $idConsulta, Usuario $usuario): array
    {
        $puedeVer = in_array($usuario->rol, [Rol::VETERINARIO, Rol::ADMIN], true);

        if (!$usuario->isActivo || !$puedeVer) {
            throw new AccesoDenegadoException('No tienes permiso para ver el historial de cambios');
        }

        return $this->repositorio->obtenerCambios($idConsulta);
    }
}

?>
