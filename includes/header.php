<?php
$rutaBase = (
    strpos($_SERVER['SCRIPT_NAME'], '/modules/') !== false ||
    strpos($_SERVER['SCRIPT_NAME'], '/admin/') !== false
) ? '../../' : '';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>
        <?= htmlspecialchars($tituloPagina ?? 'Dashboard') ?>
        | Industrial Maintenance
    </title>

    <link rel="stylesheet" href="<?= $rutaBase ?>assets/css/estilos.css">
    <link rel="stylesheet" href="<?= $rutaBase ?>assets/css/modulos.css">

    <link rel="stylesheet"
          href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
</head>

<body>
<div class="app-shell">
