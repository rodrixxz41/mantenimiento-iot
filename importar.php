<?php
require_once 'config/database.php';
$sql = file_get_contents('mantenimiento_iot_publicacion.sql');
$conexion->exec($sql);
echo "<h1>Base de datos importada con exito</h1>";
