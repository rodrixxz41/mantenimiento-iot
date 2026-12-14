<?php
require_once __DIR__ . '/../../includes/auth.php';
requirePermission('sensores');

require_once __DIR__ . '/../../config/database.php';

$tituloPagina = 'Monitoreo de telemetría';

// La telemetría en tiempo real no está disponible en el hosting gratuito.
$errorInflux = true;
$resultado = [
    'error' => 'La telemetría en tiempo real estará disponible en la instalación local.'
];

$registros = [];
$ultimo = null;
$datosGrafica = [];

// Consultar los umbrales reales registrados en MySQL
$errorSensores = false;
$umbrales = [];

try {
    $consultaSensores = $conexion->prepare(
        "SELECT codigo, tipo, unidad, umbral
         FROM sensores
         WHERE equipo_id = :equipo_id"
    );

    $consultaSensores->execute(['equipo_id' => 1]);

    foreach ($consultaSensores->fetchAll(PDO::FETCH_ASSOC) as $sensor) {
        $umbrales[$sensor['codigo']] = $sensor;
    }
} catch (PDOException $e) {
    error_log($e->getMessage());
    $errorSensores = true;
}

// Preparar los datos de las gráficas
$tiempos = [];
$temperaturas = [];
$vibraciones = [];
$corrientes = [];

foreach ($datosGrafica as $fila) {
    $tiempos[] = date('H:i:s', strtotime($fila['time']));
    $temperaturas[] = (float) $fila['temperatura'];
    $vibraciones[] = (float) $fila['vibracion'];
    $corrientes[] = (float) $fila['corriente'];
}

// Definir sensores y relacionarlos con sus lecturas
$sensoresVisuales = [
    [
        'codigo' => 'TEMP-001',
        'nombre' => 'Temperatura',
        'campo' => 'temperatura',
        'color' => '#e67e22'
    ],
    [
        'codigo' => 'VIB-001',
        'nombre' => 'Vibración',
        'campo' => 'vibracion',
        'color' => '#3498db'
    ],
    [
        'codigo' => 'COR-001',
        'nombre' => 'Corriente eléctrica',
        'campo' => 'corriente',
        'color' => '#16a085'
    ]
];

require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/sidebar.php';
?>

<main class="main-content">

    <header class="topbar">
        <div class="topbar-left">
            <button class="menu-toggle" id="menuToggle" type="button">
                <i class="fa-solid fa-bars"></i>
            </button>
            <div>
                <h1>Monitoreo de telemetría IoT</h1>
                <p>Visualización de variables industriales en tiempo real</p>
            </div>
        </div>
    </header>

    <div class="module-container">

        <div
            style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;margin-bottom:20px;">
            <div>
                <h2 style="margin:0;">Equipo EQ-001</h2>
                <p style="margin:5px 0;color:#718096;">
                    Motor Industrial 01
                </p>
            </div>

            <a href="index.php" class="btn btn-secondary">
                <i class="fa-solid fa-arrow-left"></i>
                Volver a sensores
            </a>
        </div>

        <?php if ($errorInflux): ?>

            <div class="module-card" style="margin-bottom:22px;">
                <div style="display:flex;align-items:center;gap:12px;margin-bottom:12px;">
                    <i class="fa-solid fa-circle-info" style="font-size:25px;color:#3182ce;"></i>
                    <h3 style="margin:0;">Monitoreo IoT local</h3>
                </div>

                <p style="color:#4a5568;line-height:1.6;">
                    La visualización de telemetría en tiempo real está disponible
                    en la instalación local del sistema. En esta versión pública
                    puedes consultar los equipos, sensores y umbrales registrados.
                </p>

                <span
                    style="display:inline-block;padding:7px 12px;border-radius:6px;background:#ebf8ff;color:#2b6cb0;font-size:12px;font-weight:bold;">
                    TELEMETRÍA LOCAL NO DISPONIBLE EN HOSTING
                </span>
            </div>

        <?php elseif (!$ultimo): ?>

            <div class="module-card">
                <h3>Sin mediciones disponibles</h3>
                <p>Esperando datos del equipo EQ-001.</p>
            </div>

        <?php else: ?>

            <?php if ($errorSensores): ?>
                <div class="module-card" style="margin-bottom:20px;">
                    <p style="color:#c0392b;">
                        <i class="fa-solid fa-triangle-exclamation"></i>
                        No se pudieron consultar los umbrales de MySQL.
                        Las mediciones están disponibles, pero no se puede
                        determinar el estado de los sensores.
                    </p>
                </div>
            <?php endif; ?>

            <div style="margin-bottom:18px;">
                <h3 style="margin-bottom:5px;">Estado de los sensores</h3>
                <p style="color:#718096;margin-top:0;">
                    Comparación automática con los umbrales configurados en MySQL.
                </p>
            </div>

            <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:18px;margin-bottom:25px;">

                <?php foreach ($sensoresVisuales as $sensor): ?>

                    <?php
                    $codigo = $sensor['codigo'];
                    $lectura = (float) $ultimo[$sensor['campo']];

                    $configurado = isset($umbrales[$codigo]);
                    $umbral = $configurado
                        ? (float) $umbrales[$codigo]['umbral']
                        : null;

                    $unidad = $configurado
                        ? $umbrales[$codigo]['unidad']
                        : '';

                    $superado = $configurado && !$errorSensores
                        ? $lectura > $umbral
                        : false;
                    ?>

                    <div class="module-card" style="border-top:4px solid <?= $sensor['color'] ?>;">

                        <p style="color:#718096;margin-bottom:5px;">
                            <?= htmlspecialchars($sensor['nombre']) ?>
                        </p>

                        <h2 style="font-size:29px;margin:8px 0;color:<?= $sensor['color'] ?>;">
                            <?= number_format($lectura, 2) ?>
                            <?= htmlspecialchars($unidad) ?>
                        </h2>

                        <small style="color:#718096;">
                            <?= htmlspecialchars($codigo) ?>
                        </small>

                        <hr style="border:0;border-top:1px solid #e2e8f0;margin:15px 0;">

                        <p style="margin:5px 0;">
                            Umbral permitido:
                            <strong>
                                <?= $configurado
                                    ? number_format($umbral, 2) . ' ' . htmlspecialchars($unidad)
                                    : 'No configurado' ?>
                            </strong>
                        </p>

                        <?php if (!$configurado || $errorSensores): ?>

                            <span
                                style="display:inline-block;margin-top:8px;padding:7px 10px;border-radius:6px;background:#edf2f7;color:#4a5568;font-size:12px;font-weight:bold;">
                                SIN VERIFICAR
                            </span>

                        <?php elseif ($superado): ?>

                            <span
                                style="display:inline-block;margin-top:8px;padding:7px 10px;border-radius:6px;background:#fff0e6;color:#c05621;font-size:12px;font-weight:bold;">
                                <i class="fa-solid fa-triangle-exclamation"></i>
                                UMBRAL SUPERADO
                            </span>

                        <?php else: ?>

                            <span
                                style="display:inline-block;margin-top:8px;padding:7px 10px;border-radius:6px;background:#e6fffa;color:#087f5b;font-size:12px;font-weight:bold;">
                                <i class="fa-solid fa-circle-check"></i>
                                DENTRO DEL UMBRAL
                            </span>

                        <?php endif; ?>

                    </div>

                <?php endforeach; ?>

            </div>

            <div class="module-card" style="margin-bottom:22px;">
                <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;">
                    <h3>Historial de temperatura</h3>
                    <span style="color:#718096;">Últimas 30 mediciones</span>
                </div>
                <div style="height:280px;">
                    <canvas id="graficaTemperatura"></canvas>
                </div>
            </div>

            <div class="module-card" style="margin-bottom:22px;">
                <h3>Historial de vibración</h3>
                <div style="height:280px;">
                    <canvas id="graficaVibracion"></canvas>
                </div>
            </div>

            <div class="module-card" style="margin-bottom:22px;">
                <h3>Historial de corriente eléctrica</h3>
                <div style="height:280px;">
                    <canvas id="graficaCorriente"></canvas>
                </div>
            </div>

            <div class="module-card">
                <h3>Información del monitoreo</h3>

                <p>
                    Última medición:
                    <strong><?= htmlspecialchars($ultimo['time']) ?></strong>
                </p>

                <p>
                    Registros visualizados:
                    <strong><?= count($registros) ?></strong>
                </p>

                <p style="color:#16a085;">
                    <i class="fa-solid fa-circle-check"></i>
                    Conectado a InfluxDB
                </p>

                <p style="color:#16a085;">
                    <i class="fa-solid fa-database"></i>
                    <?= $errorSensores
                        ? 'Consulta de umbrales no disponible'
                        : 'Umbrales consultados desde MySQL' ?>
                </p>
            </div>

            <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

            <script>
                const etiquetas = <?= json_encode($tiempos) ?>;
                const temperaturas = <?= json_encode($temperaturas) ?>;
                const vibraciones = <?= json_encode($vibraciones) ?>;
                const corrientes = <?= json_encode($corrientes) ?>;

                function crearGrafica(id, etiqueta, valores, color, unidad) {
                    new Chart(document.getElementById(id), {
                        type: 'line',
                        data: {
                            labels: etiquetas,
                            datasets: [{
                                label: etiqueta,
                                data: valores,
                                borderColor: color,
                                backgroundColor: color + '22',
                                borderWidth: 2,
                                fill: true,
                                tension: 0.3,
                                pointRadius: 2
                            }]
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            interaction: {
                                intersect: false,
                                mode: 'index'
                            },
                            plugins: {
                                legend: {
                                    display: true
                                }
                            },
                            scales: {
                                y: {
                                    title: {
                                        display: true,
                                        text: unidad
                                    }
                                }
                            }
                        }
                    });
                }

                crearGrafica(
                    'graficaTemperatura',
                    'Temperatura',
                    temperaturas,
                    '#e67e22',
                    '°C'
                );

                crearGrafica(
                    'graficaVibracion',
                    'Vibración',
                    vibraciones,
                    '#3498db',
                    'mm/s'
                );

                crearGrafica(
                    'graficaCorriente',
                    'Corriente',
                    corrientes,
                    '#16a085',
                    'Amperios'
                );

                setTimeout(() => location.reload(), 5000);
            </script>

        <?php endif; ?>

    </div>

    <?php require_once __DIR__ . '/../../includes/footer.php'; ?>
</main>
</div>
</body>

</html>