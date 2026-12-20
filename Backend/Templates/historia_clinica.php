<?php
/** @var array $mascota */
/** @var array $consultas */
/** @var Closure $e */
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<style>
    body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #222; }
    h1 { font-size: 18px; margin: 0 0 8px; }
    .datos td { padding: 2px 10px 2px 0; }
    .consulta { margin-top: 14px; page-break-inside: avoid; }
    .consulta h3 { font-size: 12px; margin: 0 0 4px; border-bottom: 1px solid #999; }
    .etiqueta { font-weight: bold; }
</style>
</head>
<body>
    <h1>Historia clínica</h1>

    <table class="datos">
        <tr><td class="etiqueta">Mascota</td><td><?= $e($mascota['Nombre_Mascota']) ?></td></tr>
        <tr><td class="etiqueta">Especie</td><td><?= $e($mascota['Especie']) ?></td></tr>
        <tr><td class="etiqueta">Raza</td><td><?= $e($mascota['Raza'] ?? 'No registrada') ?></td></tr>
        <tr><td class="etiqueta">Nacimiento</td><td><?= $e($mascota['FechaNacimiento']) ?></td></tr>
    </table>

    <h2>Consultas</h2>

    <?php if ($consultas === []): ?>
        <p><em>Aún no hay consultas registradas.</em></p>
    <?php endif; ?>

    <?php foreach ($consultas as $c): ?>
        <div class="consulta">
            <h3><?= $e($c['Fecha']) ?></h3>
            <p><span class="etiqueta">Diagnóstico:</span><br><?= nl2br($e($c['Diagnostico'])) ?></p>
            <p><span class="etiqueta">Tratamiento:</span><br><?= nl2br($e($c['Tratamiento'])) ?></p>
            <p><span class="etiqueta">Observaciones:</span><br><?= nl2br($e($c['Observaciones'])) ?></p>
        </div>
    <?php endforeach; ?>
</body>
</html>