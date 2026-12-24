<?php

namespace Backend\Controllers;

use Backend\Http\Peticion;
use Backend\Http\Respuesta;
use Backend\Models\Servicio;
use Backend\Services\ServicioServices;
use InvalidArgumentException;
use Throwable;

class ServicioController
{
    public function __construct(private ServicioServices $services) {}

    public function listar(): void
    {
        try {
            $servicios = $this->services->obtenerTodo();
            Respuesta::json(array_map(
                fn(Servicio $servicio): array => $this->aArreglo($servicio),
                $servicios
            ));
        } catch (Throwable $e) {
            Respuesta::error($e);
        }
    }

    public function listarTodos(): void
    {
        try {
            $servicios = $this->services->obtenerTodo(false);
            Respuesta::json(array_map(
                fn(Servicio $servicio): array => $this->aArreglo($servicio),
                $servicios
            ));
        } catch (Throwable $e) {
            Respuesta::error($e);
        }
    }

    public function verId(Peticion $p): void
    {
        try {
            $servicio = $this->services->obtenerId($this->idDesdePeticion($p));
            if ($servicio === null) {
                Respuesta::json(['error' => 'Servicio no encontrado'], 404);
            }

            Respuesta::json($this->aArreglo($servicio));
        } catch (Throwable $e) {
            Respuesta::error($e);
        }
    }

    public function crear(Peticion $p): void
    {
        try {
            $servicio = $this->services->crearServicio($this->desdeCuerpo($p->cuerpo()));
            Respuesta::json($this->aArreglo($servicio), 201);
        } catch (Throwable $e) {
            Respuesta::error($e);
        }
    }

    public function actualizar(Peticion $p): void
    {
        try {
            $id = $this->idDesdePeticion($p);
            $existente = $this->services->obtenerId($id);
            if ($existente === null) {
                Respuesta::json(['error' => 'Servicio no encontrado'], 404);
            }

            $datos = $p->cuerpo();
            $servicio = $this->desdeCuerpo($datos, $id, $existente->IsActivo ?? false);
            Respuesta::json($this->aArreglo($this->services->actualizar($servicio)));
        } catch (Throwable $e) {
            Respuesta::error($e);
        }
    }

    public function cambiarEstado(Peticion $p): void
    {
        try {
            $datos = $p->cuerpo();
            $activo = $datos['IsActivo'] ?? $datos['isActivo'] ?? null;
            if (!is_bool($activo)) {
                throw new InvalidArgumentException('El estado activo debe ser verdadero o falso');
            }

            $servicio = $this->services->cambioEstado($this->idDesdePeticion($p), $activo);
            Respuesta::json($this->aArreglo($servicio));
        } catch (Throwable $e) {
            Respuesta::error($e);
        }
    }

    public function cambiarPrecio(Peticion $p): void
    {
        try {
            $datos = $p->cuerpo();
            $precio = $datos['Precio'] ?? $datos['precio'] ?? null;
            if (!is_numeric($precio) || (float) $precio <= 0) {
                throw new InvalidArgumentException('El precio debe ser numérico y mayor que cero');
            }

            $servicio = $this->services->cambiarPrecios(
                $this->idDesdePeticion($p),
                (float) $precio
            );
            Respuesta::json($this->aArreglo($servicio));
        } catch (Throwable $e) {
            Respuesta::error($e);
        }
    }

    private function desdeCuerpo(
        array $datos,
        ?int $id = null,
        bool $activoPredeterminado = false
    ): Servicio {
        $nombre = $datos['Nombre'] ?? $datos['nombre'] ?? null;
        if (!is_string($nombre) || trim($nombre) === '') {
            throw new InvalidArgumentException('El nombre del servicio es obligatorio');
        }

        $descripcion = $datos['Descripcion'] ?? $datos['descripcion'] ?? null;
        if (!is_string($descripcion) || trim($descripcion) === '') {
            throw new InvalidArgumentException('La descripción del servicio es obligatoria');
        }

        $duracion = $datos['DuracionServicio'] ?? $datos['duracionServicio'] ?? null;
        if (!is_string($duracion) || trim($duracion) === '') {
            throw new InvalidArgumentException('La duración del servicio es obligatoria');
        }

        $precio = $datos['Precio'] ?? $datos['precio'] ?? null;
        if (!is_numeric($precio)) {
            throw new InvalidArgumentException('El precio debe ser numérico');
        }

        $activo = $datos['IsActivo'] ?? $datos['isActivo'] ?? $activoPredeterminado;
        if (!is_bool($activo)) {
            throw new InvalidArgumentException('El estado activo debe ser verdadero o falso');
        }

        return new Servicio(
            Id: $id,
            Nombre: trim($nombre),
            Descripcion: trim($descripcion),
            DuracionServicio: trim($duracion),
            Precio: (float) $precio,
            IsActivo: $activo
        );
    }

    private function idDesdePeticion(Peticion $p): int
    {
        $id = $p->parametros['id'] ?? $p->parametros['Id'] ?? null;
        if (!is_scalar($id) || filter_var($id, FILTER_VALIDATE_INT) === false || (int) $id <= 0) {
            throw new InvalidArgumentException('El id del servicio no es válido');
        }

        return (int) $id;
    }

    private function aArreglo(Servicio $servicio): array
    {
        return [
            'id' => $servicio->Id,
            'nombre' => $servicio->Nombre,
            'descripcion' => $servicio->Descripcion,
            'duracionServicio' => $servicio->DuracionServicio,
            'precio' => $servicio->Precio,
            'activo' => $servicio->IsActivo,
        ];
    }
}
