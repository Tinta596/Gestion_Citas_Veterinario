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

    public function login(Peticion $p): void
    {
        try {
            $datos = $p->cuerpo();
            $correo = $this->texto($datos, 'email') ?? '';
            $clave = $this->texto($datos, 'password') ?? '';
            $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? 'desconocida');
            $acceso = $this->auth->acceso($correo, $clave, $ip);

            Respuesta::json([
                'token_type' => 'Bearer',
                'access_token' => $acceso['token'],
                'expires_in' => $acceso['expira_en'],
                'expires_at' => $acceso['expira_en_unix'],
                'usuario' => $this->publico($acceso['usuario']),
            ]);
        } catch (Throwable $e) {
            Respuesta::error($e);
        }
    }

    public function registrar(Peticion $p): void
    {
        try {
            $datos = $p->cuerpo();
            $usuario = new Usuario(
                nombre_Completo: $this->texto($datos, 'nombre'),
                email: $this->texto($datos, 'email'),
                telefono: $this->texto($datos, 'telefono')
            );
            $creado = $this->auth->registrar($usuario, $this->texto($datos, 'password') ?? '');
            Respuesta::json($this->publico($creado), 201);
        } catch (Throwable $e) {
            Respuesta::error($e);
        }
    }

    public function yo(Peticion $p): void
    {
        if ($p->usuario === null) {
            Respuesta::json(['error' => 'Debes iniciar sesión'], 401);
        }

        Respuesta::json($this->publico($p->usuario));
    }

    public function logout(Peticion $p): void
    {
        // El frontend elimina el JWT; no existe estado de sesión en el servidor.
        Respuesta::vacio();
    }

    private function texto(array $datos, string $clave): ?string
    {
        return isset($datos[$clave]) && is_string($datos[$clave]) ? $datos[$clave] : null;
    }

    private function publico(Usuario $usuario): array
    {
        return [
            'id' => $usuario->id,
            'nombre' => $usuario->nombre_Completo,
            'email' => $usuario->email,
            'telefono' => $usuario->telefono,
            'rol' => $usuario->rol->value,
        ];
    }
}
