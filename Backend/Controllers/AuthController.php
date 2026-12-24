<?php

namespace Backend\Controllers;

use Backend\Http\Peticion;
use Backend\Http\Respuesta;
use Backend\Models\Usuario;
use Backend\Services\AuthServices;
use Throwable;

class AuthController
{
    public function __construct(private AuthServices $auth) {}

    // POST /api/login
    public function login(Peticion $p): void
    {
        try {
            $d = $p->cuerpo();

            // Si llega un arreglo u otro tipo en lugar de texto, se trata como vacío
            $correo = $this->texto($d, 'email') ?? '';
            $clave  = $this->texto($d, 'password') ?? '';

            if (!$this->auth->acceso($correo, $clave)) {
                Respuesta::json(['error' => 'Correo o contraseña incorrectos'], 401);
            }

            Respuesta::json($this->publico($this->auth->usuarioActual()));
        } catch (Throwable $e) {
            Respuesta::error($e);
        }
    }

    // POST /api/registro
    public function registrar(Peticion $p): void
    {
        try {
            $d = $p->cuerpo();

            $usuario = new Usuario(
                nombre_Completo: $this->texto($d, 'nombre'),
                email: $this->texto($d, 'email'),
                telefono: $this->texto($d, 'telefono')
            );

            // El rol lo fija el servicio: quien se registra siempre es cliente
            $creado = $this->auth->registrar($usuario, $this->texto($d, 'password') ?? '');

            Respuesta::json($this->publico($creado), 201);
        } catch (Throwable $e) {
            Respuesta::error($e);
        }
    }

    // GET /api/yo
    public function yo(Peticion $p): void
    {
        try {
            // ExigeSesion ya lo cargó; si la ruta no la usa, lo pide aquí
            $usuario = $p->usuario ?? $this->auth->usuarioActual();

            Respuesta::json($this->publico($usuario));
        } catch (Throwable $e) {
            Respuesta::error($e);
        }
    }

    // POST /api/logout
    public function logout(): void
    {
        $this->auth->cerrarSesion();

        Respuesta::vacio();
    }

    private function texto(array $datos, string $clave): ?string
    {
        return isset($datos[$clave]) && is_string($datos[$clave]) ? $datos[$clave] : null;
    }

    /** Lo único del usuario que sale hacia el frontend */
    private function publico(Usuario $u): array
    {
        return [
            'id'       => $u->id,
            'nombre'   => $u->nombre_Completo,
            'email'    => $u->email,
            'telefono' => $u->telefono,
            'rol'      => $u->rol->value,
        ];
    }
}
?>