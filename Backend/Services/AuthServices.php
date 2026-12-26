<?php 

namespace Backend\Services;

use Backend\Models\SesionNoValidaException;
use Backend\Interfaces\IAuth;
use Backend\Models\Usuario;
use Backend\Models\Rol;
use Override;

class AuthServices{

    private ?Usuario $actual = null;

    public function __construct(
        private IAuth $auth,
    ) 
    {
        if(session_status() === PHP_SESSION_NONE){
            session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
            session_start();
        }
    }

    public function acceso(string $correo, string $contrasena): bool
    {
        if ($correo === '' || filter_var($correo, FILTER_VALIDATE_EMAIL) === false) {
            throw new \InvalidArgumentException('El correo electrónico no es válido.');
        }

        if(!is_string($contrasena) ||
            strlen($contrasena) < 8 ||
            strlen($contrasena) > 72 ||
            preg_match('/[A-Z]/', $contrasena) !== 1 ||
            preg_match('/[a-z]/', $contrasena) !== 1 ||
            preg_match('/[0-9]/', $contrasena) !== 1)
            {
                 throw new \InvalidArgumentException('El contraseña no es válido.');
            }
        return $this->auth->login($correo,$contrasena);
        
    }
    
    public function cerrarSesion(){
        return $this->auth->logout();
    }

    public function registrar(Usuario $usuario, string $password){
        
        $nombre = trim($usuario->nombre_Completo ?? '');
        if ($nombre === '') {
            throw new \InvalidArgumentException('El nombre completo es obligatorio.');
        }

        $email = trim($usuario->email ?? '');
        if ($email === '' || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            throw new \InvalidArgumentException('El correo electrónico no es válido.');
        }

        $telefono = trim($usuario->telefono ?? '');
        if ($telefono === '') {
            throw new \InvalidArgumentException('El teléfono es obligatorio.');
        }

        if (
            strlen($password) < 8 ||
            strlen($password) > 72 ||
            preg_match('/[A-Z]/', $password) !== 1 ||
            preg_match('/[a-z]/', $password) !== 1 ||
            preg_match('/[0-9]/', $password) !== 1
        ) {
            throw new \InvalidArgumentException(
                'La contraseña debe tener entre 8 y 72 caracteres e incluir mayúscula, minúscula y número.'
            );
        }

        $emailNormalizado = mb_strtolower($email);

        if ($this->auth->existePorEmail($emailNormalizado)) {
            throw new \RuntimeException('Ese correo ya está registrado');
        }

        $hash = password_hash($password, PASSWORD_DEFAULT);

        $usuario->nombre_Completo = $nombre;
        $usuario->email = $emailNormalizado;
        $usuario->telefono = $telefono;
        $usuario->password_Hash = $hash;
        $usuario->rol = Rol::CLIENTE;
        $usuario->isActivo = true;

        return $this->auth->register($usuario, $password);
    }

    public function usuarioActual(): Usuario
    {
        if ($this->actual !== null){
            return $this->actual;
        }

        $id = $_SESSION['usuario_id'] ?? null;

        if ($id === null) {
            throw new SesionNoValidaException('No hay una sesión iniciada');
        }

        $usuario = $this->auth->obtenerPorId((int) $id);
        if ($usuario === null || !$usuario->isActivo){
            $this->logout();
            throw new SesionNoValidaException('Sesion no valida');
        }

        return $this->actual = $usuario;
    }

    public function tieneRol(Rol $rol): bool
    {
        if(!isset($_SESSION['usuario_id'])){
            return false;
        }

        try{
            return $this->usuarioActual()->rol === $rol;
        }
        catch(SesionNoValidaException){
            return false;
        }
    }
    
    public function logout(): void
    {
        $this->actual = null;
        $_SESSION = [];

        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
        }

        session_destroy();
    }

    public function existePorEmail(string $email): bool
    {
        return $this->auth->existePorEmail($email);
    }

    public function obtenerPorId(int $id): ?Usuario
    {
        return $this->auth->obtenerPorId($id);
    }
}

?>
