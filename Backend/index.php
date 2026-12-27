<?php

declare(strict_types=1);

use Backend\Controllers\AuthController;
use Backend\Controllers\ClienteController;
use Backend\Controllers\CitaController;
use Backend\Controllers\DetalleFacturaController;
use Backend\Controllers\FacturaController;
use Backend\Controllers\HistorialController;
use Backend\Controllers\MascotaController;
use Backend\Controllers\RecetaController;
use Backend\Controllers\RecetaDetalleController;
use Backend\Controllers\ServicioController;
use Backend\Data\AuthRepository;
use Backend\Data\ClienteRepository;
use Backend\Data\Conexion;
use Backend\Data\CitaRepository;
use Backend\Data\DetalleFacturaRepository;
use Backend\Data\FacturaRepository;
use Backend\Data\HistoriaClinicaRepository;
use Backend\Data\MascotaRepository;
use Backend\Data\RecetaDetalleRepository;
use Backend\Data\RecetaRepository;
use Backend\Data\ServicioRepository;
use Backend\Data\VeterinarioRepository;
use Backend\Http\Middleware\ExigeJson;
use Backend\Http\Middleware\ExigeRol;
use Backend\Http\Middleware\ExigeSesion;
use Backend\Http\Peticion;
use Backend\Http\Respuesta;
use Backend\Http\Router;
use Backend\Models\Rol;
use Backend\Services\AuthServices;
use Backend\Services\ClienteService;
use Backend\Services\CitaServices;
use Backend\Services\DetalleFacturaServices;
use Backend\Services\FacturaService;
use Backend\Services\HistoriaClinicaPdf;
use Backend\Services\HistoriaClinicaService;
use Backend\Services\MascotaService;
use Backend\Services\RecetaDetalleServices;
use Backend\Services\RecetaServices;
use Backend\Services\ServicioServices;
use Backend\Security\JwtTokenService;
use Backend\Security\LoginRateLimiter;

$raizProyecto = dirname(__DIR__);

$clasesConArchivoNoEstandar = [
    'Backend\\Models\\SesionNoValidaException' => $raizProyecto . '/Backend/Models/use SesionNoValidaException.php',
    'Backend\\Services\\ClienteService' => $raizProyecto . '/Backend/Services/ClienteServices.php',
    'Backend\\Services\\FacturaService' => $raizProyecto . '/Backend/Services/FacturaServices.php',
    'Backend\\Services\\HistoriaClinicaPdf' => $raizProyecto . '/Backend/Services/HistorialClinicaPdf.php',
    'Backend\\Services\\RecetaDetalleServices' => $raizProyecto . '/Backend/Services/RecetaDetalleService.php',
];

spl_autoload_register(static function (string $clase) use ($clasesConArchivoNoEstandar, $raizProyecto): void {
    if (isset($clasesConArchivoNoEstandar[$clase])) {
        require_once $clasesConArchivoNoEstandar[$clase];
        return;
    }

    $archivo = $raizProyecto . DIRECTORY_SEPARATOR
        . str_replace('\\', DIRECTORY_SEPARATOR, $clase)
        . '.php';

    if (is_file($archivo)) {
        require_once $archivo;
    }
});

require_once $raizProyecto . '/Backend/Services/GeneradorPdf.php';

try {
    $configuracion = Conexion::configuracion();
    $pdo = Conexion::conectar();

    $authRepository = new AuthRepository($pdo);
    $jwt = new JwtTokenService(
        (string) $configuracion['JWT_SECRET'],
        isset($configuracion['JWT_TTL_SECONDS']) ? (int) $configuracion['JWT_TTL_SECONDS'] : 3600
    );
    $limitadorLogin = new LoginRateLimiter($pdo, (string) $configuracion['JWT_SECRET']);
    $authServices = new AuthServices($authRepository, $jwt, $limitadorLogin);
    $exigeSesion = new ExigeSesion($authServices);

    $clienteRepository = new ClienteRepository($pdo);
    $servicioRepository = new ServicioRepository($pdo);
    $mascotaRepository = new MascotaRepository($pdo);
    $recetaRepository = new RecetaRepository($pdo);
    $recetaDetalleRepository = new RecetaDetalleRepository($pdo);
    $facturaRepository = new FacturaRepository($pdo);
    $detalleFacturaRepository = new DetalleFacturaRepository($pdo);
    $citaRepository = new CitaRepository($pdo);
    $veterinarioRepository = new VeterinarioRepository($pdo);
    $historiaRepository = new HistoriaClinicaRepository($pdo);

    $clienteServices = new ClienteService($clienteRepository);
    $servicioServices = new ServicioServices($servicioRepository);
    $mascotaServices = new MascotaService($mascotaRepository);
    $citaServices = new CitaServices(
        $citaRepository,
        $mascotaRepository,
        $servicioRepository,
        $veterinarioRepository
    );
    $recetaServices = new RecetaServices($recetaRepository);
    $recetaDetalleServices = new RecetaDetalleServices($recetaDetalleRepository, $recetaRepository);
    $historiaServices = new HistoriaClinicaService($historiaRepository);
    $historiaPdf = new HistoriaClinicaPdf($historiaRepository);

    $generadorPdf = new \GeneradorPdf();
    $facturaServices = new FacturaService(
        $facturaRepository,
        $detalleFacturaRepository,
        $servicioRepository,
        $citaRepository,
        $mascotaRepository,
        $clienteRepository,
        $generadorPdf
    );
    $detalleFacturaServices = new DetalleFacturaServices(
        $detalleFacturaRepository,
        $facturaRepository,
        $servicioRepository
    );

    $authController = new AuthController($authServices);
    $clienteController = new ClienteController($clienteServices);
    $servicioController = new ServicioController($servicioServices);
    $mascotaController = new MascotaController($mascotaServices);
    $citaController = new CitaController($citaServices);
    $recetaController = new RecetaController($recetaServices);
    $recetaDetalleController = new RecetaDetalleController($recetaDetalleServices);
    $facturaController = new FacturaController($facturaServices);
    $detalleFacturaController = new DetalleFacturaController($detalleFacturaServices);
    $historialController = new HistorialController($historiaServices, $historiaPdf);

    $router = new Router();
    $json = new ExigeJson();
    $admin = new ExigeRol(Rol::ADMIN);
    $veterinarioOAdmin = new ExigeRol(Rol::VETERINARIO, Rol::ADMIN);
    $veterinario = new ExigeRol(Rol::VETERINARIO);
    $cliente = new ExigeRol(Rol::CLIENTE);

    // Autenticación
    $router->agregar('POST', '/api/login', [$authController, 'login'], [$json]);
    $router->agregar('POST', '/api/registro', [$authController, 'registrar'], [$json]);
    $router->agregarProtegida('GET', '/api/yo', [$authController, 'yo'], $exigeSesion);
    $router->agregarProtegida('POST', '/api/logout', [$authController, 'logout'], $exigeSesion);

    // Clientes: lectura y administración restringidas al administrador.
    $router->agregarProtegida('GET', '/api/clientes', [$clienteController, 'listar'], $exigeSesion, [$admin]);
    $router->agregarProtegida('POST', '/api/clientes', [$clienteController, 'agregar'], $exigeSesion, [$admin, $json]);
    $router->agregarProtegida('GET', '/api/clientes/{id}', [$clienteController, 'ObtenerId'], $exigeSesion, [$admin]);
    $router->agregarProtegida('PUT', '/api/clientes/{id}', [$clienteController, 'actualizar'], $exigeSesion, [$admin, $json]);
    $router->agregarProtegida('PATCH', '/api/clientes/{id}/estado', [$clienteController, 'estados'], $exigeSesion, [$admin, $json]);

    // Mascotas: cada operación usa el cliente de la sesión.
    $router->agregarProtegida('GET', '/api/mascotas', [$mascotaController, 'listar'], $exigeSesion);
    $router->agregarProtegida('GET', '/api/mascotas/{id}', [$mascotaController, 'ver'], $exigeSesion);
    $router->agregarProtegida('POST', '/api/mascotas', [$mascotaController, 'crear'], $exigeSesion, [$json]);
    $router->agregarProtegida('PUT', '/api/mascotas/{id}', [$mascotaController, 'actualizar'], $exigeSesion, [$json]);

    // Citas: el cliente solicita y consulta las suyas; el administrador asigna veterinario.
    $router->agregarProtegida('POST', '/api/citas', [$citaController, 'crear'], $exigeSesion, [$cliente, $json]);
    $router->agregarProtegida('GET', '/api/citas', [$citaController, 'listar'], $exigeSesion);
    $router->agregarProtegida('GET', '/api/citas/{id}', [$citaController, 'verId'], $exigeSesion);
    $router->agregarProtegida('PATCH', '/api/citas/{id}/veterinario', [$citaController, 'asignarVeterinario'], $exigeSesion, [$admin, $json]);
    $router->agregarProtegida('PATCH', '/api/citas/{id}/estado', [$citaController, 'cambiarEstado'], $exigeSesion, [$json]);

    // Servicios: catálogo público; administración solo para ADMIN.
    $router->agregar('GET', '/api/servicios', [$servicioController, 'listar'], []);
    $router->agregarProtegida('GET', '/api/servicios/todos', [$servicioController, 'listarTodos'], $exigeSesion, [$admin]);
    $router->agregar('GET', '/api/servicios/{id}', [$servicioController, 'verId'], []);
    $router->agregarProtegida('POST', '/api/servicios', [$servicioController, 'crear'], $exigeSesion, [$admin, $json]);
    $router->agregarProtegida('PUT', '/api/servicios/{id}', [$servicioController, 'actualizar'], $exigeSesion, [$admin, $json]);
    $router->agregarProtegida('PATCH', '/api/servicios/{id}/estado', [$servicioController, 'cambiarEstado'], $exigeSesion, [$admin, $json]);
    $router->agregarProtegida('PATCH', '/api/servicios/{id}/precio', [$servicioController, 'cambiarPrecio'], $exigeSesion, [$admin, $json]);

    // Recetas: el servicio no comprueba propiedad por cliente, así que se limita a personal.
    $router->agregarProtegida('POST', '/api/recetas', [$recetaController, 'crear'], $exigeSesion, [$veterinarioOAdmin, $json]);
    $router->agregarProtegida('GET', '/api/recetas/mascota/{idMascota}', [$recetaController, 'listarPorMascota'], $exigeSesion, [$veterinarioOAdmin]);
    $router->agregarProtegida('GET', '/api/recetas/{id}', [$recetaController, 'verId'], $exigeSesion, [$veterinarioOAdmin]);
    $router->agregarProtegida('PUT', '/api/recetas/{id}', [$recetaController, 'actualizar'], $exigeSesion, [$veterinarioOAdmin, $json]);
    $router->agregarProtegida('PATCH', '/api/recetas/{id}/cancelar', [$recetaController, 'cancelar'], $exigeSesion, [$veterinarioOAdmin, $json]);

    // Medicamentos de receta.
    $router->agregarProtegida('GET', '/api/recetas/{idReceta}/detalles', [$recetaDetalleController, 'listarPorReceta'], $exigeSesion);
    $router->agregarProtegida('POST', '/api/recetas/detalles', [$recetaDetalleController, 'crear'], $exigeSesion, [$veterinarioOAdmin, $json]);
    $router->agregarProtegida('PUT', '/api/recetas/detalles/{id}', [$recetaDetalleController, 'actualizar'], $exigeSesion, [$veterinarioOAdmin, $json]);
    $router->agregarProtegida('PATCH', '/api/recetas/detalles/{id}/suspender', [$recetaDetalleController, 'suspender'], $exigeSesion, [$veterinarioOAdmin, $json]);

    // Facturas y sus detalles.
    $router->agregarProtegida('POST', '/api/facturas', [$facturaController, 'agregarFact'], $exigeSesion, [$admin, $json]);
    $router->agregarProtegida('GET', '/api/facturas', [$facturaController, 'listar'], $exigeSesion);
    $router->agregarProtegida('GET', '/api/facturas/{id}/pdf', [$facturaController, 'generarPdf'], $exigeSesion, [$cliente]);
    $router->agregarProtegida('GET', '/api/facturas/{id}', [$facturaController, 'verId'], $exigeSesion);
    $router->agregarProtegida('POST', '/api/facturas/{id}/pago', [$facturaController, 'registrarPago'], $exigeSesion, [$admin, $json]);
    $router->agregarProtegida('PATCH', '/api/facturas/{id}/anular', [$facturaController, 'anular'], $exigeSesion, [$admin, $json]);
    $router->agregarProtegida('GET', '/api/facturas/{idFactura}/detalles', [$detalleFacturaController, 'listarPorFactura'], $exigeSesion);
    $router->agregarProtegida('POST', '/api/detalles-factura', [$detalleFacturaController, 'agregar'], $exigeSesion, [$admin, $json]);
    $router->agregarProtegida('PUT', '/api/detalles-factura/{id}', [$detalleFacturaController, 'actualizar'], $exigeSesion, [$admin, $json]);
    $router->agregarProtegida('DELETE', '/api/detalles-factura/{id}', [$detalleFacturaController, 'eliminar'], $exigeSesion, [$admin]);

    // Historia clínica.
    $router->agregarProtegida('PUT', '/api/consultas/{idConsulta}/corregir', [$historialController, 'corregir'], $exigeSesion, [$veterinario, $json]);
    $router->agregarProtegida('GET', '/api/consultas/{idConsulta}/cambios', [$historialController, 'obtenerCambios'], $exigeSesion, [$veterinarioOAdmin]);
    $router->agregarProtegida('GET', '/api/mascotas/{idMascota}/historia/pdf', [$historialController, 'generarPdf'], $exigeSesion, [$cliente]);

    $router->despachar(Peticion::desdeGlobales());
} catch (Throwable $e) {
    error_log((string) $e);
    Respuesta::json(['error' => 'Error interno'], 500);
}
