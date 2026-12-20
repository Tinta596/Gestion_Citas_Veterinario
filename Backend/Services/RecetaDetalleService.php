<?php

namespace Backend\Services;

use Backend\Interfaces\IReceta;
use Backend\Interfaces\IRecetaDetalle;
use Backend\Models\AccesoDenegadoException;
use Backend\Models\EstadoDetalle;
use Backend\Models\EstadoReceta;
use Backend\Models\RecetaDetalle;
use Backend\Models\Rol;
use Backend\Models\Usuario;
use InvalidArgumentException;
use RuntimeException;

class RecetaDetalleServices
{
    private const MAX_MEDICAMENTOS   = 20;
    private const MEDICAMENTO_MAX    = 150;
    private const FRECUENCIA_MAX_HRS = 72;
    private const DURACION_MAX_DIAS  = 90;
    private const MOTIVO_MIN         = 10;
    private const MOTIVO_MAX         = 255;

    public function __construct(
        private IRecetaDetalle $detalles,
        private IReceta $recetas
    ) {}

    public function agregar(Usuario $usuario, RecetaDetalle $detalle): RecetaDetalle
    {
        $this->exigirVeterinario($usuario, 'agregar medicamentos');
        $this->validarRecetaActiva($detalle->RecetaId);

        if (count($this->detalles->obtenerPorReceta($detalle->RecetaId)) >= self::MAX_MEDICAMENTOS) {
            throw new InvalidArgumentException(
                'La receta admite hasta ' . self::MAX_MEDICAMENTOS . ' medicamentos'
            );
        }

        $this->validar($detalle);

        $detalle->Estado           = EstadoDetalle::ACTIVO;
        $detalle->MotivoSuspension = null;
        $detalle->FechaSuspension  = null;

        return $this->detalles->agregarDetalle($detalle);
    }

    public function actualizar(Usuario $usuario, RecetaDetalle $detalle): RecetaDetalle
    {
        $this->exigirVeterinario($usuario, 'modificar medicamentos');

        if ($detalle->Id === null || $detalle->Id <= 0) {
            throw new InvalidArgumentException('Falta el id del medicamento');
        }

        $existente = $this->detalles->obtenerPorId($detalle->Id);
        if ($existente === null) {
            throw new RuntimeException('Medicamento no encontrado');
        }
        if ($existente->Estado === EstadoDetalle::SUSPENDIDO) {
            throw new RuntimeException('No se puede modificar un medicamento suspendido');
        }

        $this->validarRecetaActiva($existente->RecetaId);
        $this->validar($detalle);

        $detalle->RecetaId = $existente->RecetaId; // no se puede mover a otra receta
        $detalle->Estado   = $existente->Estado;

        return $this->detalles->actualizarDetalle($detalle);
    }

    public function suspender(Usuario $usuario, int $idDetalle, string $motivo): RecetaDetalle
    {
        $this->exigirVeterinario($usuario, 'suspender medicamentos');

        $motivo = trim($motivo);
        if (mb_strlen($motivo) < self::MOTIVO_MIN || mb_strlen($motivo) > self::MOTIVO_MAX) {
            throw new InvalidArgumentException(
                'El motivo debe tener entre ' . self::MOTIVO_MIN . ' y ' . self::MOTIVO_MAX . ' caracteres'
            );
        }

        $existente = $this->detalles->obtenerPorId($idDetalle);
        if ($existente === null) {
            throw new RuntimeException('Medicamento no encontrado');
        }
        if ($existente->Estado === EstadoDetalle::SUSPENDIDO) {
            throw new RuntimeException('El medicamento ya está suspendido');
        }

        return $this->detalles->suspenderDetalle($idDetalle, $motivo);
    }

    /** @return RecetaDetalle[] */
    public function obtenerPorReceta(Usuario $usuario, int $idReceta): array
    {
        if ($usuario->id === null || !$usuario->isActivo) {
            throw new AccesoDenegadoException('Debes iniciar sesión');
        }

        $esPersonal = in_array($usuario->rol, [Rol::VETERINARIO, Rol::ADMIN], true);

        // Si no es suya, responde igual que si no existiera
        if (!$esPersonal && !$this->detalles->recetaPerteneceACliente($idReceta, $usuario->id)) {
            throw new RuntimeException('Receta no encontrada');
        }

        return $this->detalles->obtenerPorReceta($idReceta);
    }

    /** Pública para que RecetaService también la use al crear una receta completa */
    public function validar(RecetaDetalle $d, int $numero = 1): void
    {
        $medicamento = trim($d->Medicamento ?? '');

        if ($medicamento === '' || mb_strlen($medicamento) > self::MEDICAMENTO_MAX) {
            throw new InvalidArgumentException(
                "Medicamento $numero: el nombre es obligatorio y admite hasta " . self::MEDICAMENTO_MAX . ' caracteres'
            );
        }
        if ($d->DosisCantidad === null || $d->DosisCantidad <= 0) {
            throw new InvalidArgumentException("Medicamento $numero: la dosis debe ser mayor que 0");
        }
        if ($d->DosisUnidad === null) {
            throw new InvalidArgumentException("Medicamento $numero: falta la unidad de la dosis");
        }
        if ($d->FrecuenciaHoras === null || $d->FrecuenciaHoras < 1 || $d->FrecuenciaHoras > self::FRECUENCIA_MAX_HRS) {
            throw new InvalidArgumentException(
                "Medicamento $numero: la frecuencia debe estar entre 1 y " . self::FRECUENCIA_MAX_HRS . ' horas'
            );
        }
        if ($d->DuracionDias === null || $d->DuracionDias < 1 || $d->DuracionDias > self::DURACION_MAX_DIAS) {
            throw new InvalidArgumentException(
                "Medicamento $numero: la duración debe estar entre 1 y " . self::DURACION_MAX_DIAS . ' días'
            );
        }

        $d->Medicamento = $medicamento;
    }

    private function validarRecetaActiva(?int $idReceta): void
    {
        if ($idReceta === null || $idReceta <= 0) {
            throw new InvalidArgumentException('Falta la receta del medicamento');
        }

        $receta = $this->recetas->obtenerPorId($idReceta);

        if ($receta === null) {
            throw new RuntimeException('Receta no encontrada');
        }
        if ($receta->Estado !== EstadoReceta::ACTIVA) {
            throw new RuntimeException('La receta está cancelada');
        }
    }

    private function exigirVeterinario(Usuario $usuario, string $accion): void
    {
        if ($usuario->id === null || !$usuario->isActivo || $usuario->rol !== Rol::VETERINARIO) {
            throw new AccesoDenegadoException("Solo un veterinario puede $accion");
        }
    }
}