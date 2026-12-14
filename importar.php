<?php
$host = "mysql-147d0908-mantenimientoiot-b442.l.aivencloud.com";
$port = 19985;
$ip = gethostbyname($host);
echo "Host: $host <br>IP resuelta: $ip <br>";
$fp = @fsockopen($ip, $port, $errno, $errstr, 10);
if ($fp) {
    echo "<h2 style='color:green'>PUERTO $port ABIERTO Y CONECTADO</h2>";
    fclose($fp);
} else {
    echo "<h2 style='color:red'>BLOQUEADO: ($errno) $errstr</h2>";
}
