<?php

$host = "localhost";
$dbname = "mantenimiento_iot_publicacion";
$username = "root";
$password = "";

try {

    $conexion = new PDO(
        "mysql:host=$host;port=3306;dbname=$dbname;charset=utf8mb4",
        $username,
        $password
    );

    $conexion->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $conexion->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

} catch (PDOException $e) {

    error_log($e->getMessage());
    http_response_code(500);
    exit("Error al conectar con la base de datos.");

}
