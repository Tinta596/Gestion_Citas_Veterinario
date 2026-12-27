<?php

namespace Backend\Models;

final class LoginBloqueadoException extends \RuntimeException
{
    public function __construct(public readonly int $segundosRestantes)
    {
        parent::__construct('Demasiados intentos. Vuelve a intentar más tarde.');
    }
}
