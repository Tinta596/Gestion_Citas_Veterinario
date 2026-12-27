<?php

namespace Backend\Services;

use Backend\Interfaces\IAuth;
use Backend\Models\LoginBloqueadoException;
use Backend\Models\Rol;
use Backend\Models\SesionNoValidaException;
use Backend\Models\Usuario;
use Backend\Security\JwtTokenService;
use Backend\Security\LoginRateLimiter;
use InvalidArgumentException;

class AuthServices
{
    public function __construct(
        private readonly IAuth $auth,
        private readonly JwtTokenService $tokens,
        private readonly LoginRateLimiter $limitador
    ) {}

    /** @return array{token: string, expira_en: int, expira_en_unix: int, usuario: Usuario} */
    public function acceso(string $correo, string $contrasena, string $ip): array
    {
        $correo = mb_strtolower(trim($correo));
        if ($correo === '' || filter_var($correo, FILTER_VALIDATE_EMAIL) === false) {
            throw new InvalidArgumentException('El correo electrónico no es válido.');
        }

        $bloqueo = $this->limitador->segundosBloqueo($correo, $ip);
        if ($bloqueo > 0) {
            throw new LoginBloqueadoException($bloqueo);
        }

        if (!$this->auth->login($correo, $contrasena)) {
            $this->limitador->registrarFallo($correo, $ip);
            $bloqueo = $this->limitador->segundosBloqueo($correo, $ip);
            if ($bloqueo > 0) {
                throw new LoginBloqueadoException($bloqueo);
            }

            throw new SesionNoValidaException('Correo o contraseña incorrectos.');
        }

        $this->limitador->limpiar($correo, $ip);
        $usuario = $this->auth->obtenerPorEmail($correo);
        if ($usuario === null || !$usuario->isActivo) {
            throw new SesionNoValidaException('La cuenta no está disponible.');
        }

        return [...$this->tokens->emitir($usuario), 'usuario' => $usuario];
    }

    public function usuarioActual(string $authorization): Usuario
    {
        $id = $this->tokens->validarAuthorization($authorization);
        $usuario = $this->auth->obtenerPorId($id);

        if ($usuario === null || !$usuario->isActivo) {
            throw new SesionNoValidaException('La sesión no es válida.');
        }

        return $usuario;
    }

    public function registrar(Usuario $usuario, string $password): Usuario
    {
        $nombre = trim($usuario->nombre_Completo ?? '');
        if ($nombre === '') {
            throw new InvalidArgumentException('El nombre completo es obligatorio.');
        }

        $email = mb_strtolower(trim($usuario->email ?? ''));
        if ($email === '' || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            throw new InvalidArgumentException('El correo electrónico no es válido.');
        }

        $telefono = trim($usuario->telefono ?? '');
        if ($telefono === '') {
            throw new InvalidArgumentException('El teléfono es obligatorio.');
        }

        if (
            strlen($password) < 8 ||
            strlen($password) > 72 ||
            preg_match('/[A-Z]/', $password) !== 1 ||
            preg_match('/[a-z]/', $password) !== 1 ||
            preg_match('/[0-9]/', $password) !== 1
        ) {
            throw new InvalidArgumentException(
                'La contraseña debe tener entre 8 y 72 caracteres e incluir mayúscula, minúscula y número.'
            );
        }

        if ($this->auth->existePorEmail($email)) {
            throw new \RuntimeException('Ese correo ya está registrado.');
        }

        $usuario->nombre_Completo = $nombre;
        $usuario->email = $email;
        $usuario->telefono = $telefono;
        $usuario->password_Hash = password_hash($password, PASSWORD_DEFAULT);
        $usuario->rol = Rol::CLIENTE;
        $usuario->isActivo = true;

        return $this->auth->register($usuario, $password);
    }
}
