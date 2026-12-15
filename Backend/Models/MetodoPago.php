<?php 

namespace Backend\Models;

enum MetodoPago: string {
    case EFECTIVO = 'EFECTIVO';
    case TARJETA = 'TARJETA';
    case TRANSFERENCIA = 'TRANSFERENCIA';
}

?>