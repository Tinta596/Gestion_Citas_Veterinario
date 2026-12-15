<?php 

namespace Backend\Models;

enum EstadoDosis: string {
    case ML='ML'; 
    case MG='MG'; 
    case TABLETA='TABLETA';
}

?>