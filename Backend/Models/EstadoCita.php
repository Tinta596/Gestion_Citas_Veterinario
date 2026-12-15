<?php 

namespace Backend\Models;

enum EstadoCita: string {
    case PENDIENTE = 'PENDIENTE'; 
    case CONFIRMADA = 'CONFIRMADA'; 
    case ATENDIDA ='ATENDIDA'; 
    case CANCELADA ='CANCELADA';
}

?>