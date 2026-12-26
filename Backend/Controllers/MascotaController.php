<?php 

namespace Backend\Controllers;

use Backend\Http\Peticion;
use Backend\Http\Respuesta;
use Backend\Models\AccesoDenegadoException;
use Backend\Models\Mascota;
use Backend\Models\Sexo;
use Backend\Services\MascotaService;
use InvalidArgumentException;
use Throwable;
use DateTimeImmutable;

class MascotaController
{
    public function __construct(private MascotaService $service){}

    public function listar(Peticion $p): void{
        try{
            $mascota = $this->service->obtenerPorCliente($p->usuario->id);

            Respuesta::json(array_map(fn(Mascota $m) => $this->aArreglo($m), $mascota));
        }
        catch(Throwable $e){
            Respuesta::error($e);
        }
    }

    public function ver(Peticion $p): void
    {
        try
        {
            $mascota = $this->service->obtenerPorId((int) $p->parametros['id'], $p->usuario->id);

            if($mascota === null){
                Respuesta::json(['error' => 'Mascota no encontrado'], 404);
            }

            Respuesta::json($this->aArreglo($mascota));
        }
        catch(Throwable $e){
            Respuesta::error($e);
        }
    }

    public function crear(Peticion $p): void
    {
        try {
            $mascota = $this->desdeCuerpo($p->cuerpo());

            $creada = $this->service->crearMascota($mascota, $p->usuario->id);

            Respuesta::json($this->aArreglo($creada), 201);
        } catch (Throwable $e) {
            Respuesta::error($e);
        }
    }

    public function actualizar(Peticion $p): void
    {
        try {
            if ($p->usuario === null || $p->usuario->id === null) {
                throw new AccesoDenegadoException('Debes iniciar sesión');
            }

            $id = $p->parametros['id'] ?? $p->parametros['Id'] ?? null;
            if (!is_scalar($id) || filter_var($id, FILTER_VALIDATE_INT) === false || (int) $id <= 0) {
                throw new InvalidArgumentException('El id de la mascota no es válido');
            }

            $mascota = $this->desdeCuerpo($p->cuerpo(), (int) $id, $p->usuario->id);
            $actualizada = $this->service->actualizar($mascota, $p->usuario->id);

            Respuesta::json($this->aArreglo($actualizada));
        } catch (Throwable $e) {
            Respuesta::error($e);
        }
    }

    private function desdeCuerpo(array $d, ?int $id = null, ?int $idCliente = null): Mascota
    {
        $sexo = Sexo::tryFrom(strtoupper(trim((string) ($d['sexo'] ?? ''))));

        $fecha = null;
        if (!empty($d['fechaNacimiento'])) {
            $fecha = DateTimeImmutable::createFromFormat('!Y-m-d', (string) $d['fechaNacimiento']);

            if ($fecha === false) {
                throw new InvalidArgumentException('La fecha de nacimiento debe tener el formato AAAA-MM-DD');
            }
        }

        $peso = null;
        if (isset($d['peso']) && $d['peso'] !== '') {
            if (!is_numeric($d['peso'])) {
                throw new InvalidArgumentException('El peso debe ser un número');
            }
            $peso = (float) $d['peso'];
        }

        return new Mascota(
            id: $id,
            idCliente: $idCliente,
            nombre_Mascota: isset($d['Nombre_mascota']) ? (string) $d['nombre_mascota'] : null,
            especie: isset($d['especie']) ? (string) $d['especie'] : null,
            raza: isset($d['raza']) ? (string) $d['raza'] : null,
            sexo: $sexo,
            fechaNacimiento: $fecha,
            peso: $peso
        );
    }

    private function aArreglo(Mascota $m): array
    {
        return [
            'id' => $m->id,
            'nombre' => $m->nombre_Mascota,
            'especie' => $m->especie,
            'raza' => $m->raza,
            'sexo' => $m->sexo?->value,
            'fechaNacimiento' => $m->fechaNacimiento?->format('Y-m-d'),
            'peso' => $m->peso,
        ];
    }
}

?>
