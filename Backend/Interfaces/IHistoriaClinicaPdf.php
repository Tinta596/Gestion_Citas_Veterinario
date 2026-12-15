<?php

namespace Backend\Interfaces;

interface IHistoriaClinicaPdf
{
    public function generarParaCliente(int $idMascota, int $idCliente): string;
}