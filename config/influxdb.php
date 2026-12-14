<?php

function consultarInfluxDB($consulta) {

    $archivoToken = "C:/xampp/private/influxdb_token.txt";

    if (!file_exists($archivoToken)) {
        return ["error" => "No se encontró el token de InfluxDB."];
    }

    $token = trim(file_get_contents($archivoToken));

    if ($token === "") {
        return ["error" => "El token de InfluxDB está vacío."];
    }

    $url = "http://127.0.0.1:8181/api/v3/query_sql";

    $datos = [
        "db" => "mantenimiento_iot",
        "q" => $consulta,
        "format" => "json"
    ];

    $ch = curl_init($url);

    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => [
            "Authorization: Bearer " . $token,
            "Content-Type: application/json"
        ],
        CURLOPT_POSTFIELDS => json_encode($datos),
        CURLOPT_TIMEOUT => 15
    ]);

    $respuesta = curl_exec($ch);
    $codigo = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $error = curl_error($ch);

    curl_close($ch);

    if ($respuesta === false) {
        return ["error" => $error];
    }

    if ($codigo !== 200) {
        return [
            "error" => "InfluxDB respondió con HTTP " . $codigo,
            "detalle" => $respuesta
        ];
    }

    return json_decode($respuesta, true);
}