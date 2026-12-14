<?php

$host = "sql5.freesqldatabase.com";
$port = 3306;
$dbname = "sql5842615";
$username = "sql5842615";
$password = "8A1UNcQFQG";

try {

    $conexion = new PDO(
        "mysql:host=$host;port=$port;dbname=$dbname;charset=utf8mb4",
        $username,
        $password,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]
    );

} catch (PDOException $e) {

    error_log($e->getMessage());
    http_response_code(500);
    exit("Error al conectar con la base de datos: " . $e->getMessage());

}
