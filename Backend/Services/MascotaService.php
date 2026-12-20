<?php

namespace Backend\Services;

use Backend\Interfaces\IMascota;
use Backend\Models\Mascota;
use DateTime;
use InvalidArgumentException;
use RuntimeException;

class MascotaService
{
    private const PESO_MAX_KG = 150;
    private const EDAD_MAX_ANIOS = 40;

    public function __construct(private IMascota $repositorio) {}

    public function crearMascota(Mascota $mascota, int $idCliente): Mascota
    {
        $this->validar($mascota);

        $mascota->idCliente = $idCliente;

        return $this->repositorio->registrarMascota($mascota);
    }

    public function obtenerPorId(int $idMascota, int $idCliente): ?Mascota
    {
        $mascota = $this->repositorio->obtenerPorId($idMascota);

        if ($mascota === null || $mascota->idCliente !== $idCliente) {
            return null;
        }

        return $mascota;
    }

    public function actualizar(Mascota $mascota, int $idCliente): Mascota
    {
        if ($mascota->id === null) {
            throw new InvalidArgumentException('Falta el id de la mascota');
        }

        $existente = $this->obtenerPorId($mascota->id, $idCliente);
        if ($existente === null) {
            throw new RuntimeException('Mascota no encontrada');
        }

        $this->validar($mascota);

        $mascota->idCliente = $existente->idCliente;

        return $this->repositorio->actualizarMascota($mascota);
    }

    /** @return Mascota[] */
    public function obtenerPorCliente(int $idCliente): array
    {
        return $this->repositorio->obtenerPorCliente($idCliente);
    }

    private function validar(Mascota $m): void
    {
        $nombre  = trim($m->Nombre ?? '');
        $especie = trim($m->Especie ?? '');
        $raza    = trim($m->Raza ?? '');
        $sexo    = strtoupper(trim($m->Sexo ?? ''));

        if ($nombre === '' || mb_strlen($nombre) > 50) {
            throw new InvalidArgumentException('El nombre es obligatorio y admite hasta 50 caracteres');
        }
        if ($especie === '' || mb_strlen($especie) > 30) {
            throw new InvalidArgumentException('La especie es obligatoria y admite hasta 30 caracteres');
        }
        if (mb_strlen($raza) > 50) {
            throw new InvalidArgumentException('La raza admite hasta 50 caracteres');
        }
        if ($m->sexo === null) {
            throw new InvalidArgumentException('El sexo debe ser MACHO o HEMBRA');
        }

        if ($m->fechaNacimiento !== null) {
            $hoy    = new DateTime('today');
            $limite = (clone $hoy)->modify('-' . self::EDAD_MAX_ANIOS . ' years');

            if ($m->fechaNacimiento > $hoy) {
                throw new InvalidArgumentException('La fecha de nacimiento no puede ser futura');
            }
            if ($m->fechaNacimiento < $limite) {
                throw new InvalidArgumentException('La fecha de nacimiento no es válida');
            }
        }

        if ($m->peso !== null && ($m->peso <= 0 || $m->peso > self::PESO_MAX_KG)) {
            throw new InvalidArgumentException(
                'El peso debe ser mayor que 0 y de máximo ' . self::PESO_MAX_KG . ' kg'
            );
        }

        // Guarda los datos ya limpios
        $m->nombre_Mascota  = $nombre;
        $m->especie = $especie;
        $m->raza    = $raza === '' ? null : $raza;
    }
}