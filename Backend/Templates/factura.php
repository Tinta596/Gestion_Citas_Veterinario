<?php
/** @var array $factura */
/** @var array $cliente */
/** @var array $lineas */
/** @var array|null $clinica */
/** @var Closure $e */
/** @var Closure $moneda */

$clinica = $clinica ?? ['Nombre' => 'Clínica Veterinaria'];
$anulada = $factura['Estado'] === 'ANULADA';
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<style>
    @page { margin: 30px 35px; }

    body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #222; }
    table { border-collapse: collapse; }
    .ancho { width: 100%; }
    .der { text-align: right; }
    .gris { color: #666; }

    .encabezado td { vertical-align: top; }
    .clinica { font-size: 17px; font-weight: bold; margin-bottom: 3px; }
    .titulo { font-size: 20px; font-weight: bold; }

    .estado { display: inline-block; padding: 2px 8px; border: 1px solid #888; font-size: 10px; }
    .estado.pagada   { color: #1b6e2b; border-color: #1b6e2b; }
    .estado.anulada  { color: #b00020; border-color: #b00020; }
    .estado.pendiente { color: #8a5a00; border-color: #8a5a00; }

    .aviso-anulada { margin: 12px 0; padding: 8px; border: 2px solid #b00020; color: #b00020;
                     text-align: center; font-weight: bold; font-size: 13px; }

    .cuadro { margin-top: 16px; }
    .cuadro .etiqueta { font-size: 9px; text-transform: uppercase; color: #666; margin-bottom: 3px; }

    .items { margin-top: 18px; }
    .items thead { display: table-header-group; }   /* se repite si la tabla pasa de página */
    .items th { background: #efefef; text-align: left; padding: 6px; border-bottom: 1px solid #888; }
    .items td { padding: 6px; border-bottom: 1px solid #ddd; }
    .items tr { page-break-inside: avoid; }

    .totales { margin-top: 12px; margin-left: 55%; width: 45%; }
    .totales td { padding: 4px 6px; }
    .totales .total td { font-size: 13px; font-weight: bold; border-top: 2px solid #333; }

    .pie { position: fixed; bottom: 0; left: 0; right: 0; text-align: center;
           font-size: 9px; color: #777; border-top: 1px solid #ccc; padding-top: 6px; }
</style>
</head>
<body>

    <table class="ancho encabezado">
        <tr>
            <td>
                <div class="clinica"><?= $e($clinica['Nombre']) ?></div>
                <?php if (!empty($clinica['Nit'])): ?>
                    <div class="gris">NIT <?= $e($clinica['Nit']) ?></div>
                <?php endif; ?>
                <?php if (!empty($clinica['Direccion'])): ?>
                    <div class="gris"><?= $e($clinica['Direccion']) ?></div>
                <?php endif; ?>
                <?php if (!empty($clinica['Telefono'])): ?>
                    <div class="gris">Tel. <?= $e($clinica['Telefono']) ?></div>
                <?php endif; ?>
            </td>
            <td class="der">
                <div class="titulo">Factura</div>
                <div><strong><?= $e($factura['Numero']) ?></strong></div>
                <div class="gris"><?= $e($factura['Fecha']) ?></div>
                <div style="margin-top:5px;">
                    <span class="estado <?= $e(strtolower($factura['Estado'])) ?>"><?= $e($factura['Estado']) ?></span>
                </div>
            </td>
        </tr>
    </table>

    <?php if ($anulada): ?>
        <div class="aviso-anulada">FACTURA ANULADA — Este documento no tiene validez de cobro</div>
    <?php endif; ?>

    <table class="ancho cuadro">
        <tr>
            <td style="width:55%; vertical-align: top;">
                <div class="etiqueta">Cliente</div>
                <div><strong><?= $e($cliente['Nombre']) ?></strong></div>
                <div><?= $e($cliente['Email']) ?></div>
                <div><?= $e($cliente['Telefono']) ?></div>
            </td>
            <td style="vertical-align: top;">
                <?php if ($factura['MetodoPago'] !== null): ?>
                    <div class="etiqueta">Método de pago</div>
                    <div><?= $e($factura['MetodoPago']) ?></div>
                <?php endif; ?>
            </td>
        </tr>
    </table>

    <table class="ancho items">
        <thead>
            <tr>
                <th>Descripción</th>
                <th class="der" style="width:50px;">Cant.</th>
                <th class="der" style="width:95px;">Precio</th>
                <th class="der" style="width:100px;">Subtotal</th>
            </tr>
        </thead>
        <tbody>
            <?php if ($lineas === []): ?>
                <tr><td colspan="4" class="gris">Sin ítems</td></tr>
            <?php endif; ?>

            <?php foreach ($lineas as $l): ?>
                <tr>
                    <td><?= $e($l['Descripcion']) ?></td>
                    <td class="der"><?= $e($l['Cantidad']) ?></td>
                    <td class="der"><?= $moneda($l['Precio']) ?></td>
                    <td class="der"><?= $moneda($l['Subtotal']) ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <table class="totales">
        <tr>
            <td>Subtotal</td>
            <td class="der"><?= $moneda($factura['Subtotal']) ?></td>
        </tr>
        <tr>
            <td>Impuesto</td>
            <td class="der"><?= $moneda($factura['Impuesto']) ?></td>
        </tr>
        <tr class="total">
            <td>Total</td>
            <td class="der"><?= $moneda($factura['Total']) ?></td>
        </tr>
    </table>

    <div class="pie">
        Comprobante interno de la clínica. No reemplaza la factura electrónica.
    </div>

</body>
</html>