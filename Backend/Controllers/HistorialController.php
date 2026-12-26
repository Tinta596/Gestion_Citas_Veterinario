<?php

namespace Backend\Controllers;

use Backend\Http\Peticion;
use Backend\Http\Respuesta;
use Backend\Models\AccesoDenegadoException;
use Backend\Models\ConsultaHistorial;
use Backend\Models\Usuario;
use Backend\Services\HistoriaClinicaService;
use Backend\Services\HistoriaClinicaPdf;
use InvalidArgumentException;
use Throwable;

class HistorialController
{
    public function __construct(
        private HistoriaClinicaService $services,
        private HistoriaClinicaPdf $pdf
    ) {}

    public function corregir(Peticion $p): void
    {
        try {
            $idConsulta = $this->idDesdePeticion($p, 'idConsulta');
            $usuario = $this->usuarioDesdePeticion($p);
            $datos = $this->desdeCuerpo($p->cuerpo());

            $this->services->corregirConsulta(
                $idConsulta,
                $datos['diagnostico'],
                $datos['tratamiento'],
                $usuario,
                $datos['motivo']
            );

            Respuesta::vacio();
        } catch (Throwable $e) {
            Respuesta::error($e);
        }
    }

    public function obtenerCambios(Peticion $p): void
    {
        try {
            $idConsulta = $this->idDesdePeticion($p, 'idConsulta');
            $usuario = $this->usuarioDesdePeticion($p);
            $cambios = $this->services->obtenerCambios($idConsulta, $usuario);

            Respuesta::json(array_map(
                fn(ConsultaHistorial $cambio): array => $this->aArreglo($cambio),
                $cambios
            ));
        } catch (Throwable $e) {
            Respuesta::error($e);
        }
    }

    public function generarPdf(Peticion $p): void
    {
        try {
            $idMascota = $this->idDesdePeticion($p, 'idMascota');
            $usuario = $this->usuarioDesdePeticion($p);
            $contenido = $this->pdf->generarParaCliente($idMascota, $usuario->id);

            Respuesta::pdf(
                $contenido,
                'Historia clinica mascota ' . $idMascota . '.pdf'
            );
        } catch (Throwable $e) {
            Respuesta::error($e);
        }
    }

    private function desdeCuerpo(array $datos): array
    {
        $diagnostico = $datos['Diagnostico'] ?? $datos['diagnostico'] ?? null;
        if (
            !is_string($diagnostico) ||
            trim($diagnostico) === '' ||
            mb_strlen(trim($diagnostico)) > 2000
        ) {
            throw new InvalidArgumentException(
                'El diagnostico es obligatorio y admite hasta 2000 caracteres'
            );
        }

        $tratamiento = $datos['Tratamiento'] ?? $datos['tratamiento'] ?? null;
        if (
            !is_string($tratamiento) ||
            trim($tratamiento) === '' ||
            mb_strlen(trim($tratamiento)) > 2000
        ) {
            throw new InvalidArgumentException(
                'El tratamiento es obligatorio y admite hasta 2000 caracteres'
            );
        }

        $motivo = $datos['Motivo'] ?? $datos['motivo'] ?? null;
        if (
            !is_string($motivo) ||
            mb_strlen(trim($motivo)) < 10 ||
            mb_strlen(trim($motivo)) > 255
        ) {
            throw new InvalidArgumentException(
                'El motivo debe tener entre 10 y 255 caracteres'
            );
        }

        return [
            'diagnostico' => trim($diagnostico),
            'tratamiento' => trim($tratamiento),
            'motivo' => trim($motivo),
        ];
    }

    private function idDesdePeticion(Peticion $p, string $clave): int
    {
        $id = $p->parametros[$clave] ?? null;
        if (!is_scalar($id) || filter_var($id, FILTER_VALIDATE_INT) === false || (int) $id <= 0) {
            throw new InvalidArgumentException('El id solicitado no es valido');
        }

        return (int) $id;
    }

    private function usuarioDesdePeticion(Peticion $p): Usuario
    {
        if ($p->usuario === null || $p->usuario->id === null) {
            throw new AccesoDenegadoException('Debes iniciar sesion');
        }

        return $p->usuario;
    }

    private function aArreglo(ConsultaHistorial $consulta): array
    {
        return [
            'Id' => $consulta->Id,
            'IdConsulta' => $consulta->IdConsulta,
            'IdUsuario' => $consulta->IdUsuario,
            'DatosAnteriores' => $consulta->DatosAnteriores,
            'Motivo' => $consulta->Motivo,
            'Fecha' => $consulta->Fecha?->format('Y-m-d H:i:s'),
        ];
    }
}
