<?php

namespace Backend\Models;

enum Estado : string {
    case PENDIENTE = 'PENDIENTE';
    case PAGADA = 'PAGADA';
    case ANULADA = 'ANULADA';
}

?>