<?php 

namespace Backend\Models;

enum Rol: string {
    case CLIENTE = 'CLIENTE';
    case ADMIN = 'ADMIN';
    case VETERINARIO = 'VETERINARIO';
}

?>