<?php

namespace Backend\Interfaces;

use Backend\Models\Mascota;

interface IMascota
{
    public function registrarMascota(Mascota $mascota): Mascota;
    public function actualizarMascota(Mascota $mascota): Mascota;
    public function obtenerPorId(int $idMascota): ?Mascota;
    /** @return Mascota[] */
    public function obtenerPorCliente(int $idCliente): array;
}