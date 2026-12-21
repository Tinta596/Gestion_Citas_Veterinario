<?php

namespace Backend\Services;

use Backend\Interfaces\ICita;
use Backend\Interfaces\ICliente;
use Backend\Interfaces\IDetalleFactura;
use Backend\Interfaces\IFactura;
use Backend\Interfaces\IMascota;
use Backend\Interfaces\IServicio;
use Backend\Models\AccesoDenegadoException;
use Backend\Models\ArchivoPdf;
use Backend\Models\DetalleFactura;
use Backend\Models\Estado;
use Backend\Models\EstadoCita;
use Backend\Models\Factura;
use Backend\Models\MetodoPago;
use Backend\Models\Rol;
use Backend\Models\Usuario;
use DateTime;
use GeneradorPdf as GlobalGeneradorPdf;
use InvalidArgumentException;
use PDOException;
use RuntimeException;



class FacturaService
{
    private const PLANTILLA = __DIR__ . '/../Templates/factura.php';
    private const TASA_IMPUESTO = 0.19; // confírmala con tu contador
    private const MAX_ITEMS     = 50;
    private const MAX_CANTIDAD  = 1000;

    public function __construct(
        private IFactura $facturas,
        private IDetalleFactura $detalles,
        private IServicio $servicios,
        private ICita $citas,
        private IMascota $mascotas,
        private ICliente $clientes,
        private GlobalGeneradorPdf $generador
    ) {}

    /** @param DetalleFactura[] $detalles */
    public function crear(Usuario $usuario, int $idCliente, ?int $idCita, array $detalles): Factura
    {
        $this->exigirAdmin($usuario, 'crear facturas');

        $cliente = $this->clientes->obtenerPorId($idCliente);
        if ($cliente === null || !$cliente->isActivo) {
            throw new RuntimeException('Cliente no encontrado o inactivo');
        }

        if ($idCita !== null) {
            $this->validarCita($idCita, $idCliente);
        }

        if ($detalles === []) {
            throw new InvalidArgumentException('La factura debe tener al menos un ítem');
        }
        if (count($detalles) > self::MAX_ITEMS) {
            throw new InvalidArgumentException('La factura admite hasta ' . self::MAX_ITEMS . ' ítems');
        }

        $subtotal = 0.0;
        foreach ($detalles as $i => $detalle) {
            $this->prepararDetalle($detalle, $i + 1);
            $subtotal += $detalle->subtotal();
        }

        $subtotal = round($subtotal, 2);
        $impuesto = round($subtotal * self::TASA_IMPUESTO, 2);

        $factura = new Factura(
            Id: null,
            Numero: null,
            IdCliente: $idCliente,
            IdCita: $idCita,
            Fecha: new DateTime(),
            Subtotal: $subtotal,
            Impuesto: $impuesto,
            Total: round($subtotal + $impuesto, 2),
            Estado: Estado::PENDIENTE,
            Detalles: $detalles
        );

        try {
            return $this->facturas->crearFactura($factura);
        } catch (PDOException $e) {
            // 1062 = valor duplicado: otra petición facturó la misma cita justo antes
            if (($e->errorInfo[1] ?? null) === 1062) {
                throw new RuntimeException('Esa cita ya tiene una factura');
            }
            throw $e;
        }
    }

    public function obtenerPorId(Usuario $usuario, int $idFactura): ?Factura
    {
        $this->exigirAdmin($usuario, 'consultar cualquier factura');

        return $this->buscarConDetalles($idFactura);
    }

    /** Para el cliente: si la factura no es suya, responde como si no existiera */
    public function obtenerDeCliente(int $idFactura, int $idCliente): ?Factura
    {
        $factura = $this->buscarConDetalles($idFactura);

        if ($factura === null || $factura->IdCliente !== $idCliente) {
            return null;
        }

        return $factura;
    }

    /** @return Factura[] */
    public function listarDeCliente(int $idCliente): array
    {
        return $this->facturas->obtenerPorCliente($idCliente);
    }

    /** @return Factura[] */
    public function listarTodas(Usuario $usuario): array
    {
        $this->exigirAdmin($usuario, 'ver todas las facturas');

        return $this->facturas->obtenerTodas();
    }

    public function registrarPago(Usuario $usuario, int $idFactura, MetodoPago $metodoPago): Factura
    {
        $this->exigirAdmin($usuario, 'registrar pagos');

        // El repositorio valida estado y total dentro de la transacción con bloqueo
        return $this->facturas->registrarPago($idFactura, $metodoPago);
    }

    public function anular(Usuario $usuario, int $idFactura): Factura
    {
        $this->exigirAdmin($usuario, 'anular facturas');

        return $this->facturas->anularFactura($idFactura);
    }

    private function exigirAdmin(Usuario $usuario, string $accion): void
    {
        if ($usuario->id === null || !$usuario->isActivo || $usuario->rol !== Rol::ADMIN) {
            throw new AccesoDenegadoException("Solo el administrador puede $accion");
        }
    }

    private function buscarConDetalles(int $idFactura): ?Factura
    {
        $factura = $this->facturas->obtenerPorId($idFactura);

        if ($factura === null) {
            return null;
        }

        $factura->Detalles = $this->detalles->obtenerPorFactura($idFactura);

        return $factura;
    }

    private function validarCita(int $idCita, int $idCliente): void
    {
        $cita = $this->citas->obtenerPorId($idCita);

        if ($cita === null) {
            throw new RuntimeException('Cita no encontrada');
        }
        if ($cita->estadoCita !== EstadoCita::ATENDIDA) {
            throw new RuntimeException('Solo se pueden facturar citas atendidas');
        }

        $mascota = $this->mascotas->obtenerPorId($cita->IdMascota);
        if ($mascota === null || $mascota->idCliente !== $idCliente) {
            throw new RuntimeException('La cita no pertenece a ese cliente');
        }

        if ($this->facturas->existeActivaPorCita($idCita)) {
            throw new RuntimeException('Esa cita ya tiene una factura');
        }
    }
    
    public function generarParaCliente(int $idFactura, int $idCliente): ArchivoPdf
    {
        $datos = $this->cargarDatos($idFactura, $idCliente);
        $html = $this->generador->renderizar(self::PLANTILLA, $datos);

        return new ArchivoPdf(
            $this->generador->convertir($html),
            'Factura ' . $datos['factura']['Numero'] . ' - ' . $datos['cliente']['Nombre'] . '.pdf'
        );
    }

    public function generarHtml(int $idFactura, int $idCliente): string
    {
        return $this->generador->renderizar(
            self::PLANTILLA,
            $this->cargarDatos($idFactura, $idCliente)
        );
    }

    private function cargarDatos(int $idFactura, int $idCliente): array
    {
        $factura = $this->facturas->obtenerPorId($idFactura);

        if ($factura === null || $factura->IdCliente !== $idCliente) {
            throw new RuntimeException('Factura no encontrada');
        }

        $cliente = $this->clientes->obtenerPorId($idCliente);
        if ($cliente === null) {
            throw new RuntimeException('Cliente no encontrado');
        }

        $lineas = array_map(fn($d) => [
            'Descripcion' => $d->Descripcion,
            'Cantidad'    => $d->Cantidad,
            'Precio'      => $d->PrecioUnitario,
            'Subtotal'    => $d->subtotal(),
        ], $this->detalles->obtenerPorFactura($idFactura));

        return [
            'clinica' => [
                'Nombre'    => 'Clínica Veterinaria',
                'Nit'       => '000.000.000-0',
                'Direccion' => 'Dirección de la clínica',
                'Telefono'  => '000 000 0000',
            ],
            'factura' => [
                'Numero'     => $factura->Numero,
                'Fecha'      => $factura->Fecha?->format('d/m/Y H:i'),
                'Estado'     => $factura->Estado->value,
                'MetodoPago' => $factura->MetodoPago?->value,
                'Subtotal'   => $factura->Subtotal,
                'Impuesto'   => $factura->Impuesto,
                'Total'      => $factura->Total,
            ],
            'cliente' => [
                'Nombre'   => $cliente->nombre_Completo,
                'Email'    => $cliente->email,
                'Telefono' => $cliente->telefono,
            ],
            'lineas' => $lineas,
        ];
    }

    private function prepararDetalle(DetalleFactura $d, int $numero): void
    {
        if ($d->Cantidad < 1 || $d->Cantidad > self::MAX_CANTIDAD) {
            throw new InvalidArgumentException(
                "Ítem $numero: la cantidad debe estar entre 1 y " . self::MAX_CANTIDAD
            );
        }

        if ($d->IdServicio !== null) {
            // El nombre y el precio salen del catálogo, no del formulario
            $servicio = $this->servicios->obtenerPorId($d->IdServicio);

            if ($servicio === null || !$servicio->IsActivo) {
                throw new RuntimeException("Ítem $numero: el servicio no existe o está inactivo");
            }

            $d->Descripcion    = $servicio->Nombre;
            $d->PrecioUnitario = $servicio->Precio;
            return;
        }

        // Ítem libre (por ejemplo, un medicamento suelto)
        $descripcion = trim($d->Descripcion ?? '');

        if ($descripcion === '' || mb_strlen($descripcion) > 150) {
            throw new InvalidArgumentException(
                "Ítem $numero: la descripción es obligatoria y admite hasta 150 caracteres"
            );
        }
        if ($d->PrecioUnitario < 0) {
            throw new InvalidArgumentException("Ítem $numero: el precio no puede ser negativo");
        }

        $d->Descripcion = $descripcion;
    }
}