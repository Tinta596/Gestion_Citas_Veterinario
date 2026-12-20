<?php 

/** @var array $factura */
/** @var array $cliente */
/** @var array $lineas */
/** @var Closure $e */
/** @var Closure $moneda */
?>

<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<style>
    body{
        font-family: DejaVu Sans sans-serif;
        font-size: 11px;
        color: #222;
    }

    h1{
        font-size: 20px;
        margin: 0 0 4px;
    }

    .items {
        width: 100%;
        border-collapse: collapse;
        margin-top: 14px;
    }

    .items th {
        background: #eee;
        text-align: left;
        padding: 5px;
        border-bottom: 1px solid #999;
    }

    .items td {
        padding: 5px;
        border-bottom: 1px solid #ddd;
    }

    .der {
        text-align: right;
    }

    .totales {
        float: right;
        width: 45%;
        margin-top: 10px; 
        border-collapse: collapse; 
    }

    .totales td { 
        padding: 3px 5px; 
    }

    .total td { 
        font-weight: bold; 
        border-top: 1px solid #333; 
    }

    .anulada { 
        color: #b00020; 
        font-weight: bold;
    }
</style>
</head>
<body>
    <h1>Factura <?= $e($factura['Numero'])?></h1>
    <p>
        Fecha: <?= $e($factura['Fecha'])?><br>
        Estado: <span class="<?= $factura['Estado'] === 'ANULADA' ? 'anulada' : '' ?> "><?= $e($factura['Estado'])  ?></span>
        <?php if ($factura['MetodoPago'] !== null): ?>
            <br>Metodo de pago: <?= $e($factura['MetodoPago']) ?>
        <?php endif; ?>
    </p>
    <table class="items">
            <tr>
                <th>Descripcion</th>
                <th class="der">Cant.</th>
                <th class="der">Precio</th>
                <th class="der">Subtotal</th>
            </tr>
            <?php foreach ($lineas as $l): ?>
            <tr>
                <td><?= $e($l['Descripcion']) ?></td>
                <td class="der"><?= $e($l['Cantidad']) ?></td>
                <td class="der"><?= $moneda($l['Precio']) ?></td>
                <td class="der"><?= $moneda($l['Subtotal']) ?></td>
            </tr>
            <?php endforeach; ?>
    </table>

    <table class="totales">
        <tr><td>Subtotal</td><td class="der"><?= $moneda($factura['Subtotal']) ?></td></tr>
        <tr><td>Impuesto</td><td class="der"><?= $moneda($factura['Impuesto']) ?></td></tr>
        <tr class="total"><td>Total</td><td class="der"><?= $moneda($factura['Total']) ?></td></tr>
    </table>
</body>
</html>