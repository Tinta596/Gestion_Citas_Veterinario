<?php 

namespace Backend\Controllers;

use Backend\Http\Peticion;
use Backend\Http\Respuesta;
use Backend\Services\ClienteService;
use Backend\Models\Usuario;
use InvalidArgumentException;
use Throwable;

class ClienteController
{
    public function __construct(private ClienteService $services){}

    public function listar(): void
    {
        try
        {
            $servicio = $this->services->listar();

            Respuesta::json(array_map(fn(Usuario $u) => $this->aArreglo($u), $servicio));
        }
        catch(Throwable $e)
        {
            Respuesta::error($e);
        }
    }

    public function agregar(Peticion $p): void
    {
        try{
            $usuario = $this->desdeCuerpo($p->cuerpo());
            $creado = $this->services->agregar($usuario, $usuario->password_Hash ?? '');
            Respuesta::json($this->aArreglo($creado),201);
        }
        catch(Throwable $e){
            Respuesta::error($e);
        }
    }

    public function ObtenerId(Peticion $p): void
    {
        try{
            $servicio = $this->services->obtenerPorId($this->idDesdePeticion($p));
            if ($servicio === null){
                Respuesta::json(['error' => 'Cliente no encontrado'],404);
            }

            Respuesta::json($this->aArreglo($servicio));
        }
        catch(Throwable $e){
            Respuesta::error($e);
        }
    }

    public function actualizar(Peticion $p): void
    {
        try {
            $id = $this->idDesdePeticion($p);
            $existente = $this->services->obtenerPorId($id);

            if ($existente === null) {
                Respuesta::json(['error' => 'Cliente no encontrado'], 404);
            }

            $datos = $p->cuerpo();

            $usuario = $this->desdeCuerpo($datos);
            $usuario->id = $id;

            Respuesta::json(
                $this->aArreglo($this->services->actualizar($usuario))
            );
        } catch (Throwable $e) {
            Respuesta::error($e);
        }
    }

    public function estados(Peticion $p): void
    {
        try{
            $datos = $p->cuerpo();
            $activo = $datos['IsActivo'] ?? $datos['isActivo'] ?? null;
            if (!is_bool($activo)){
                throw new InvalidArgumentException('El estado activo debe ser verdadero o falso');
            }

            $servicio = $this->services->cambiarEstado($this->idDesdePeticion($p), $activo);
            Respuesta::json($this->aArreglo($servicio));
        }
        catch(Throwable $e){
            Respuesta::error($e);
        }
    }

    private function desdeCuerpo(array $datos): Usuario
    {
        $nombre = $datos['Nombre'] ?? $datos['nombre'] ?? null;
        if (!is_string($nombre) || trim($nombre) === ''){
            throw new InvalidArgumentException('El nombre del cliente es obligatorio');
        }

        $email = $datos['Email'] ?? $datos['email'] ?? null;
        if (!is_string($email) || trim($email) === ''){
            throw new InvalidArgumentException('El email del cliente es obligatorio');
        }

        $telefono = $datos['Telefono'] ?? $datos['telefono'] ?? null;
        if (!is_string($telefono) || trim($telefono) === '') {
            throw new InvalidArgumentException('El teléfono es obligatorio');
        }

        $password = $datos['Password_Hash'] ?? $datos['password_Hash'] ?? null;
        if (
            !is_string($password) ||
            strlen($password) < 8 ||
            strlen($password) > 72 ||
            preg_match('/[A-Z]/', $password) !== 1 ||
            preg_match('/[a-z]/', $password) !== 1 ||
            preg_match('/[0-9]/', $password) !== 1
        ) {
            throw new InvalidArgumentException(
                'La contraseña debe tener entre 8 y 72 caracteres e incluir mayúscula, minúscula y número'
            );
        }

        $usuario = new Usuario(
            nombre_Completo: trim($nombre),
            email: strtolower(trim($email)),
            password_Hash: $password,
            telefono: trim($telefono)
        );

        return $usuario;
    }

    private function aArreglo(Usuario $cliente): array
    {
        return [
            'Id' => $cliente->id,
            'Nombre_Completo' => $cliente->nombre_Completo,
            'Email' => $cliente->email,
            'Telefono' => $cliente->telefono,
            'Rol' => $cliente->rol?->value,
            'IsActivo' => $cliente->isActivo
        ];
    }
    
    private function idDesdePeticion(Peticion $p): int
    {
        $id = $p->parametros['id'] ?? $p->parametros['Id'] ?? null;
        if (!is_scalar($id) || filter_var($id, FILTER_VALIDATE_INT) === false || (int) $id <= 0) {
            throw new InvalidArgumentException('El id del servicio no es válido');
        }

        return (int) $id;
    }
}

?>
