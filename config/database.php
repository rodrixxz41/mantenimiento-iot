<?php

$host_domain = "mysql-147d0908-mantenimientoiot-b442.l.aivencloud.com";
$host = gethostbyname($host_domain);
$port = 19985;
$dbname = "defaultdb";
$username = "avnadmin";
$password = getenv('DB_PASSWORD');

try {

    $opciones = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_TIMEOUT => 15,
        PDO::MYSQL_ATTR_SSL_CA => __DIR__ . '/ca.pem',
        PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT => false,
    ];

    $conexion = new PDO(
        "mysql:host=$host;port=$port;dbname=$dbname;charset=utf8mb4",
        $username,
        $password,
        $opciones
    );

} catch (PDOException $e) {

    error_log($e->getMessage());
    http_response_code(500);
    exit("Error al conectar con la base de datos (IP resuelta: $host): " . $e->getMessage());

}
