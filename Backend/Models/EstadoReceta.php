<?php 

namespace Backend\Models;

enum EstadoReceta : string {
    case ACTIVA = 'ACTIVA';
    case CANCELADA = 'CANCELADA';
}

?>