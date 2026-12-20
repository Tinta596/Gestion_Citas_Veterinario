<?php

namespace Backend\Interfaces;

interface IHistoriaClinicaRepository
{
    /**
     * Obtiene las filas de la historia clínica de una mascota perteneciente a un cliente.
     *
     * Cada fila contiene los datos de la mascota y, cuando corresponde, de una consulta.
     *
     * @return array<string,mixed>[] Filas con claves como IdMascota, Nombre_Mascota, Especie,
     *                               Raza, FechaNacimiento, IdConsulta, Fecha, Diagnostico,
     *                               Tratamiento y Observaciones.
     */
    public function obtenerHistoriaPorMascota(int $idMascota, int $idCliente): array;
}
