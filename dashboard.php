<?php
require_once __DIR__ . '/includes/auth.php';
requirePermission('dashboard');

require_once __DIR__ . '/config/database.php';

$tituloPagina = 'Panel de control';

/* =====================================
   1. CONSULTAR INDICADORES PRINCIPALES
===================================== */

// Total de equipos
$totalEquipos = (int) $conexion
    ->query("SELECT COUNT(*) FROM equipos")
    ->fetchColumn();

// Equipos operativos
$equiposOperativos = (int) $conexion
    ->query("SELECT COUNT(*) FROM equipos WHERE estado = 'operativo'")
    ->fetchColumn();

// Alertas abiertas
$alertasAbiertas = (int) $conexion
    ->query("SELECT COUNT(*) FROM alertas WHERE estado = 'abierta'")
    ->fetchColumn();

// Mantenimientos del mes actual
$stmt = $conexion->prepare("
    SELECT COUNT(*)
    FROM mantenimientos
    WHERE fecha_inicio >= :inicio
      AND fecha_inicio < :fin
");

$inicioMes = date('Y-m-01 00:00:00');
$inicioMesSiguiente = date('Y-m-01 00:00:00', strtotime('first day of next month'));

$stmt->execute([
    ':inicio' => $inicioMes,
    ':fin' => $inicioMesSiguiente
]);

$mantenimientosMes = (int) $stmt->fetchColumn();


/* =====================================
   2. ESTADOS DE LOS EQUIPOS
===================================== */

$estadosEquipos = [
    'operativo' => 0,
    'advertencia' => 0,
    'critico' => 0,
    'mantenimiento' => 0
];

$resultadoEstados = $conexion->query("
    SELECT estado, COUNT(*) AS cantidad
    FROM equipos
    GROUP BY estado
")->fetchAll();

foreach ($resultadoEstados as $fila) {
    if (isset($estadosEquipos[$fila['estado']])) {
        $estadosEquipos[$fila['estado']] = (int) $fila['cantidad'];
    }
}


/* =====================================
   3. ALERTAS DE LOS ÚLTIMOS 7 DÍAS
===================================== */

$fechas = [];

for ($i = 6; $i >= 0; $i--) {
    $fecha = date('Y-m-d', strtotime("-$i days"));
    $fechas[$fecha] = 0;
}

$fechaInicio = array_key_first($fechas);

$stmt = $conexion->prepare("
    SELECT DATE(fecha_creacion) AS fecha, COUNT(*) AS cantidad
    FROM alertas
    WHERE fecha_creacion >= :fecha_inicio
    GROUP BY DATE(fecha_creacion)
    ORDER BY fecha ASC
");

$stmt->execute([
    ':fecha_inicio' => $fechaInicio
]);

foreach ($stmt->fetchAll() as $fila) {
    if (isset($fechas[$fila['fecha']])) {
        $fechas[$fila['fecha']] = (int) $fila['cantidad'];
    }
}

$etiquetasAlertas = array_map(
    fn($fecha) => date('d/m', strtotime($fecha)),
    array_keys($fechas)
);

$datosAlertas = array_values($fechas);


/* =====================================
   4. MANTENIMIENTOS POR TIPO
===================================== */

$tiposMantenimiento = [
    'preventivo' => 0,
    'correctivo' => 0,
    'predictivo' => 0
];

$stmt = $conexion->prepare("
    SELECT tipo, COUNT(*) AS cantidad
    FROM mantenimientos
    WHERE fecha_inicio >= :inicio
      AND fecha_inicio < :fin
    GROUP BY tipo
");

$stmt->execute([
    ':inicio' => $inicioMes,
    ':fin' => $inicioMesSiguiente
]);

foreach ($stmt->fetchAll() as $fila) {
    if (isset($tiposMantenimiento[$fila['tipo']])) {
        $tiposMantenimiento[$fila['tipo']] = (int) $fila['cantidad'];
    }
}


/* =====================================
   5. ÚLTIMOS EQUIPOS REGISTRADOS
===================================== */

$ultimosEquipos = $conexion->query("
    SELECT codigo, nombre, ubicacion, estado
    FROM equipos
    ORDER BY id DESC
    LIMIT 5
")->fetchAll();


/* =====================================
   6. ÚLTIMAS ALERTAS REGISTRADAS
===================================== */

$ultimasAlertas = $conexion->query("
    SELECT
        a.id,
        a.nivel,
        a.descripcion,
        a.estado,
        a.fecha_creacion,
        e.nombre AS equipo_nombre,
        e.codigo AS equipo_codigo
    FROM alertas a
    INNER JOIN equipos e ON a.equipo_id = e.id
    ORDER BY a.fecha_creacion DESC
    LIMIT 5
")->fetchAll();


/* =====================================
   7. PREPARAR DATOS PARA JAVASCRIPT
===================================== */

$datosGraficos = [
    'estados' => [
        'labels' => ['Operativo', 'Advertencia', 'Crítico', 'Mantenimiento'],
        'values' => array_values($estadosEquipos)
    ],

    'alertas' => [
        'labels' => $etiquetasAlertas,
        'values' => $datosAlertas
    ],

    'mantenimientos' => [
        'labels' => ['Preventivo', 'Correctivo', 'Predictivo'],
        'values' => array_values($tiposMantenimiento)
    ]
];

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/sidebar.php';
?>

<main class="main-content">

    <header class="topbar">

        <div class="topbar-left">
            <button class="menu-toggle" id="menuToggle"
                    type="button" aria-label="Abrir menú">
                <i class="fa-solid fa-bars"></i>
            </button>

            <div>
                <h1><?= htmlspecialchars($tituloPagina) ?></h1>
                <p>Sistema de mantenimiento industrial IoT</p>
            </div>
        </div>

        <div class="topbar-right">

            <div class="topbar-date">
                <i class="fa-regular fa-calendar"></i>
                <?= date('d/m/Y') ?>
            </div>

            <div class="topbar-profile">
                <div class="profile-avatar">
                    <?= strtoupper(substr($_SESSION['usuario_nombre'] ?? 'U', 0, 1)) ?>
                </div>

                <span>
                    <?= htmlspecialchars($_SESSION['usuario_nombre'] ?? 'Usuario') ?>
                </span>
            </div>

            <form action="/mantenimiento_iot_publicacion/logout.php" method="POST">
                <input type="hidden" name="csrf_token"
                       value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '') ?>">

                <button type="submit" class="logout-button"
                        title="Cerrar sesión">
                    <i class="fa-solid fa-right-from-bracket"></i>
                </button>
            </form>

        </div>
    </header>

    <!-- BIENVENIDA -->
    <section class="page-heading">
        <div>
            <h2>Resumen general</h2>
            <p>
                Supervisa el funcionamiento de los equipos
                y las actividades de mantenimiento.
            </p>
        </div>

        <span class="update-label">
            <i class="fa-solid fa-circle-check"></i>
            Información de la base de datos
        </span>
    </section>


    <!-- TARJETAS DE INDICADORES -->
    <section class="stats-grid">

        <article class="stat-card">
            <div class="stat-top">
                <span class="stat-label">Total de equipos</span>
                <div class="stat-icon icon-blue">
                    <i class="fa-solid fa-industry"></i>
                </div>
            </div>

            <strong class="stat-value"><?= $totalEquipos ?></strong>

            <span class="stat-description">
                Equipos registrados en el sistema
            </span>
        </article>


        <article class="stat-card">
            <div class="stat-top">
                <span class="stat-label">Equipos operativos</span>
                <div class="stat-icon icon-green">
                    <i class="fa-solid fa-circle-check"></i>
                </div>
            </div>

            <strong class="stat-value"><?= $equiposOperativos ?></strong>

            <span class="stat-description">
                Equipos con estado operativo
            </span>
        </article>


        <article class="stat-card">
            <div class="stat-top">
                <span class="stat-label">Alertas abiertas</span>
                <div class="stat-icon icon-red">
                    <i class="fa-solid fa-triangle-exclamation"></i>
                </div>
            </div>

            <strong class="stat-value"><?= $alertasAbiertas ?></strong>

            <span class="stat-description">
                Alertas pendientes de atención
            </span>
        </article>


        <article class="stat-card">
            <div class="stat-top">
                <span class="stat-label">Mantenimientos del mes</span>
                <div class="stat-icon icon-orange">
                    <i class="fa-solid fa-screwdriver-wrench"></i>
                </div>
            </div>

            <strong class="stat-value"><?= $mantenimientosMes ?></strong>

            <span class="stat-description">
                Registros del mes actual
            </span>
        </article>

    </section>


    <!-- GRÁFICOS -->
    <section class="charts-grid">

        <article class="chart-card">
            <div class="card-heading">
                <div>
                    <h3>Alertas registradas</h3>
                    <p>Comportamiento de los últimos 7 días</p>
                </div>
                <i class="fa-solid fa-chart-column"></i>
            </div>

            <div class="chart-container">
                <canvas id="graficoAlertas"></canvas>
            </div>
        </article>


        <article class="chart-card">
            <div class="card-heading">
                <div>
                    <h3>Estado de los equipos</h3>
                    <p>Distribución según su condición actual</p>
                </div>
                <i class="fa-solid fa-chart-pie"></i>
            </div>

            <div class="chart-container small">
                <canvas id="graficoEstados"></canvas>
            </div>
        </article>

    </section>


    <section class="charts-grid">

        <article class="chart-card">
            <div class="card-heading">
                <div>
                    <h3>Mantenimientos por tipo</h3>
                    <p>Registros correspondientes al mes actual</p>
                </div>
                <i class="fa-solid fa-chart-doughnut"></i>
            </div>

            <div class="chart-container small">
                <canvas id="graficoMantenimientos"></canvas>
            </div>
        </article>


        <article class="chart-card">
            <div class="card-heading">
                <div>
                    <h3>Resumen operativo</h3>
                    <p>Distribución actual de los equipos</p>
                </div>
            </div>

            <div class="table-wrapper">
                <table>
                    <tbody>
                        <tr>
                            <td>Operativos</td>
                            <td><strong><?= $estadosEquipos['operativo'] ?></strong></td>
                        </tr>

                        <tr>
                            <td>En advertencia</td>
                            <td><strong><?= $estadosEquipos['advertencia'] ?></strong></td>
                        </tr>

                        <tr>
                            <td>En estado crítico</td>
                            <td><strong><?= $estadosEquipos['critico'] ?></strong></td>
                        </tr>

                        <tr>
                            <td>En mantenimiento</td>
                            <td><strong><?= $estadosEquipos['mantenimiento'] ?></strong></td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </article>

    </section>


    <!-- TABLAS -->
    <section class="tables-grid">

        <article class="table-card">
            <div class="card-heading">
                <div>
                    <h3>Equipos registrados</h3>
                    <p>Últimos equipos incorporados</p>
                </div>
            </div>

            <div class="table-wrapper">
                <table>
                    <thead>
                        <tr>
                            <th>Equipo</th>
                            <th>Ubicación</th>
                            <th>Estado</th>
                        </tr>
                    </thead>

                    <tbody>
                    <?php if (count($ultimosEquipos) > 0): ?>

                        <?php foreach ($ultimosEquipos as $equipo): ?>
                            <tr>
                                <td class="equipment-name">
                                    <strong><?= htmlspecialchars($equipo['nombre']) ?></strong>
                                    <small><?= htmlspecialchars($equipo['codigo']) ?></small>
                                </td>

                                <td><?= htmlspecialchars($equipo['ubicacion']) ?></td>

                                <td>
                                    <span class="status-badge status-<?= htmlspecialchars($equipo['estado']) ?>">
                                        <?= ucfirst(htmlspecialchars($equipo['estado'])) ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endforeach; ?>

                    <?php else: ?>
                        <tr>
                            <td colspan="3" class="empty-state">
                                No hay equipos registrados.
                            </td>
                        </tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </article>


        <article class="table-card">
            <div class="card-heading">
                <div>
                    <h3>Alertas recientes</h3>
                    <p>Últimas alertas generadas</p>
                </div>
            </div>

            <div class="table-wrapper">
                <table>
                    <thead>
                        <tr>
                            <th>Equipo</th>
                            <th>Nivel</th>
                            <th>Fecha</th>
                        </tr>
                    </thead>

                    <tbody>
                    <?php if (count($ultimasAlertas) > 0): ?>

                        <?php foreach ($ultimasAlertas as $alerta): ?>
                            <tr>
                                <td class="equipment-name">
                                    <strong><?= htmlspecialchars($alerta['equipo_nombre']) ?></strong>
                                    <small><?= htmlspecialchars($alerta['equipo_codigo']) ?></small>
                                </td>

                                <td>
                                    <span class="alert-level <?= htmlspecialchars($alerta['nivel']) ?>">
                                        <?= ucfirst(htmlspecialchars($alerta['nivel'])) ?>
                                    </span>
                                </td>

                                <td>
                                    <?= date('d/m/Y H:i', strtotime($alerta['fecha_creacion'])) ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>

                    <?php else: ?>
                        <tr>
                            <td colspan="3" class="empty-state">
                                No hay alertas registradas.
                            </td>
                        </tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </article>

    </section>

    <!-- DATOS PARA LOS GRÁFICOS -->
    <script>
        const datosDashboard = <?= json_encode(
            $datosGraficos,
            JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP
        ) ?>;
    </script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>