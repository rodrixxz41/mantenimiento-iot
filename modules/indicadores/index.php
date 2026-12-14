<?php
require_once __DIR__ . '/../../includes/auth.php';
requirePermission('indicadores');

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/module_helpers.php';

$tituloPagina = 'Indicadores de mantenimiento';

// Periodo de análisis: últimos 30 días.
$fechaFin = new DateTime();
$fechaInicio = (clone $fechaFin)->modify('-30 days');

$inicioSql = $fechaInicio->format('Y-m-d H:i:s');
$finSql = $fechaFin->format('Y-m-d H:i:s');


/* ==========================================
   1. EFICACIA PREDICTIVA
========================================== */

$totalFallasReales = (int)$conexion->query("
    SELECT COUNT(*)
    FROM alertas
    WHERE clasificacion = 'falla_real'
      AND estado = 'cerrada'
")->fetchColumn();

$totalFallasPredictivasAtendidas = (int)$conexion->query("
    SELECT COUNT(DISTINCT a.id)
    FROM alertas a
    INNER JOIN mantenimientos m
        ON m.alerta_id = a.id
    WHERE a.clasificacion = 'falla_real'
      AND a.estado = 'cerrada'
      AND m.tipo = 'predictivo'
      AND m.fecha_fin IS NOT NULL
")->fetchColumn();

$eficacia = $totalFallasReales > 0
    ? ($totalFallasPredictivasAtendidas / $totalFallasReales) * 100
    : null;


/* ==========================================
   2. FIABILIDAD
========================================== */

$totalFalsasAlarmas = (int)$conexion->query("
    SELECT COUNT(*)
    FROM alertas
    WHERE clasificacion = 'falsa_alarma'
")->fetchColumn();

$totalClasificadas = (int)$conexion->query("
    SELECT COUNT(*)
    FROM alertas
    WHERE clasificacion IN ('falla_real', 'falsa_alarma')
")->fetchColumn();

$tasaFalsasAlarmas = $totalClasificadas > 0
    ? ($totalFalsasAlarmas / $totalClasificadas) * 100
    : null;

$fiabilidad = $tasaFalsasAlarmas !== null
    ? 100 - $tasaFalsasAlarmas
    : null;


/* ==========================================
   3. DISPONIBILIDAD
========================================== */

$stmt = $conexion->prepare("
    SELECT
        estado,
        SUM(
            TIMESTAMPDIFF(
                SECOND,
                GREATEST(inicio, :inicio_calculo),
                LEAST(COALESCE(fin, :ahora), :fin_calculo)
            )
        ) AS segundos
    FROM disponibilidad
    WHERE inicio < :fin_filtro
      AND COALESCE(fin, :ahora_filtro) > :inicio_filtro
    GROUP BY estado
");

$stmt->execute([
    ':inicio_calculo' => $inicioSql,
    ':ahora' => $finSql,
    ':fin_calculo' => $finSql,
    ':fin_filtro' => $finSql,
    ':ahora_filtro' => $finSql,
    ':inicio_filtro' => $inicioSql
]);

$tiempos = [
    'funcionando' => 0,
    'detenido' => 0
];

foreach ($stmt->fetchAll() as $fila) {
    if (isset($tiempos[$fila['estado']])) {
        $tiempos[$fila['estado']] = max(
            0,
            (int)$fila['segundos']
        );
    }
}

$tiempoRegistrado =
    $tiempos['funcionando'] + $tiempos['detenido'];

$disponibilidad = $tiempoRegistrado > 0
    ? ($tiempos['funcionando'] / $tiempoRegistrado) * 100
    : null;

$horasFuncionando = $tiempos['funcionando'] / 3600;
$horasDetenido = $tiempos['detenido'] / 3600;


/* ==========================================
   4. TIEMPO PROMEDIO DE RESPUESTA
========================================== */

$stmt = $conexion->query("
    SELECT AVG(
        TIMESTAMPDIFF(
            SECOND,
            a.fecha_creacion,
            m.fecha_inicio
        )
    )
    FROM alertas a
    INNER JOIN (
        SELECT
            alerta_id,
            MIN(fecha_inicio) AS fecha_inicio
        FROM mantenimientos
        WHERE alerta_id IS NOT NULL
        GROUP BY alerta_id
    ) m ON m.alerta_id = a.id
    WHERE m.fecha_inicio >= a.fecha_creacion
");

$tiempoRespuestaSegundos = $stmt->fetchColumn();

$tiempoRespuestaMinutos = $tiempoRespuestaSegundos !== null
    ? ((float)$tiempoRespuestaSegundos / 60)
    : null;


/* ==========================================
   5. RESUMEN DE MANTENIMIENTOS
========================================== */

$tiposMantenimiento = [
    'preventivo' => 0,
    'correctivo' => 0,
    'predictivo' => 0
];

$stmt = $conexion->query("
    SELECT tipo, COUNT(*) AS total
    FROM mantenimientos
    GROUP BY tipo
");

foreach ($stmt->fetchAll() as $fila) {
    if (isset($tiposMantenimiento[$fila['tipo']])) {
        $tiposMantenimiento[$fila['tipo']] =
            (int)$fila['total'];
    }
}


/* ==========================================
   6. DATOS COMPLEMENTARIOS
========================================== */

// Mostrar como máximo 100 alertas en el resumen.
// No elimina ni modifica registros de la base de datos.
$totalAlertas = (int)$conexion->query("
    SELECT COUNT(*)
    FROM (
        SELECT id
        FROM alertas
        ORDER BY fecha_creacion DESC, id DESC
        LIMIT 100
    ) AS alertas_publicadas
")->fetchColumn();

$totalMantenimientos = (int)$conexion->query("
    SELECT COUNT(*) FROM mantenimientos
")->fetchColumn();

$totalEquipos = (int)$conexion->query("
    SELECT COUNT(*) FROM equipos
")->fetchColumn();

$totalMantenimientosFinalizados = (int)$conexion->query("
    SELECT COUNT(*)
    FROM mantenimientos
    WHERE fecha_fin IS NOT NULL
")->fetchColumn();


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
                <h1>Indicadores de mantenimiento</h1>
                <p>Evaluación del rendimiento y confiabilidad de los equipos</p>
            </div>

        </div>
    </header>

    <div class="module-container">

        <section class="module-title">
            <div>
                <h2>Indicadores principales</h2>
                <p>
                    Periodo de disponibilidad:
                    <?= h($fechaInicio->format('d/m/Y')) ?>
                    al
                    <?= h($fechaFin->format('d/m/Y')) ?>
                </p>
            </div>
        </section>


        <!-- INDICADORES PRINCIPALES -->

        <section class="stats-grid">

            <article class="stat-card">
                <div class="stat-top">
                    <span class="stat-label">Eficacia predictiva</span>
                    <div class="stat-icon icon-blue">
                        <i class="fa-solid fa-bullseye"></i>
                    </div>
                </div>

                <strong class="stat-value">
                    <?= $eficacia !== null
                        ? number_format($eficacia, 1) . '%'
                        : 'N/D' ?>
                </strong>

                <span class="stat-description">
                    Fallas reales atendidas con mantenimiento predictivo
                </span>
            </article>


            <article class="stat-card">
                <div class="stat-top">
                    <span class="stat-label">Fiabilidad estimada</span>
                    <div class="stat-icon icon-green">
                        <i class="fa-solid fa-shield-halved"></i>
                    </div>
                </div>

                <strong class="stat-value">
                    <?= $fiabilidad !== null
                        ? number_format($fiabilidad, 1) . '%'
                        : 'N/D' ?>
                </strong>

                <span class="stat-description">
                    100% menos la tasa de falsas alarmas
                </span>
            </article>


            <article class="stat-card">
                <div class="stat-top">
                    <span class="stat-label">Disponibilidad</span>
                    <div class="stat-icon icon-orange">
                        <i class="fa-solid fa-power-off"></i>
                    </div>
                </div>

                <strong class="stat-value">
                    <?= $disponibilidad !== null
                        ? number_format($disponibilidad, 1) . '%'
                        : 'N/D' ?>
                </strong>

                <span class="stat-description">
                    Tiempo funcionando sobre tiempo registrado
                </span>
            </article>


            <article class="stat-card">
                <div class="stat-top">
                    <span class="stat-label">Falsas alarmas</span>
                    <div class="stat-icon icon-red">
                        <i class="fa-solid fa-bell-slash"></i>
                    </div>
                </div>

                <strong class="stat-value">
                    <?= $tasaFalsasAlarmas !== null
                        ? number_format($tasaFalsasAlarmas, 1) . '%'
                        : 'N/D' ?>
                </strong>

                <span class="stat-description">
                    Porcentaje sobre alertas clasificadas
                </span>
            </article>


            <article class="stat-card">
                <div class="stat-top">
                    <span class="stat-label">Tiempo de respuesta</span>
                    <div class="stat-icon icon-blue">
                        <i class="fa-solid fa-stopwatch"></i>
                    </div>
                </div>

                <strong class="stat-value">
                    <?= $tiempoRespuestaMinutos !== null
                        ? number_format($tiempoRespuestaMinutos, 1) . ' min'
                        : 'N/D' ?>
                </strong>

                <span class="stat-description">
                    Promedio entre alerta e inicio del mantenimiento asociado
                </span>
            </article>

        </section>


        <!-- GRAFICO Y RESUMEN -->

        <section class="charts-grid">

            <article class="chart-card">

                <div class="card-heading">
                    <div>
                        <h3>Distribución del tiempo registrado</h3>
                        <p>Horas de funcionamiento y detención</p>
                    </div>
                </div>

                <div class="chart-container small">
                    <canvas id="graficoDisponibilidad"></canvas>
                </div>

            </article>


            <article class="chart-card">

                <div class="card-heading">
                    <div>
                        <h3>Resumen de registros</h3>
                        <p>Información acumulada del sistema</p>
                    </div>
                </div>

                <div class="table-wrapper">
                    <table>
                        <tbody>

                            <tr>
                                <td>Equipos registrados</td>
                                <td><strong><?= $totalEquipos ?></strong></td>
                            </tr>

                            <tr>
                                <td>Alertas registradas</td>
                                <td><strong><?= $totalAlertas ?></strong></td>
                            </tr>

                            <tr>
                                <td>Mantenimientos registrados</td>
                                <td><strong><?= $totalMantenimientos ?></strong></td>
                            </tr>

                            <tr>
                                <td>Mantenimientos finalizados</td>
                                <td><strong><?= $totalMantenimientosFinalizados ?></strong></td>
                            </tr>

                            <tr>
                                <td>Alertas clasificadas</td>
                                <td><strong><?= $totalClasificadas ?></strong></td>
                            </tr>

                        </tbody>
                    </table>
                </div>

            </article>

        </section>


        <!-- TIPOS DE MANTENIMIENTO -->

        <section class="module-card">

            <h3>Distribución por tipo de mantenimiento</h3>

            <div class="table-scroll">
                <table class="module-table">

                    <thead>
                        <tr>
                            <th>Tipo</th>
                            <th>Cantidad registrada</th>
                        </tr>
                    </thead>

                    <tbody>

                        <tr>
                            <td>Preventivo</td>
                            <td><?= $tiposMantenimiento['preventivo'] ?></td>
                        </tr>

                        <tr>
                            <td>Correctivo</td>
                            <td><?= $tiposMantenimiento['correctivo'] ?></td>
                        </tr>

                        <tr>
                            <td>Predictivo</td>
                            <td><?= $tiposMantenimiento['predictivo'] ?></td>
                        </tr>

                        <tr>
                            <td><strong>Total</strong></td>
                            <td><strong><?= $totalMantenimientos ?></strong></td>
                        </tr>

                    </tbody>

                </table>
            </div>

        </section>


        <!-- DISPONIBILIDAD -->

        <section class="module-card">

            <h3>Detalle de disponibilidad</h3>

            <div class="table-scroll">
                <table class="module-table">

                    <thead>
                        <tr>
                            <th>Concepto</th>
                            <th>Tiempo registrado</th>
                        </tr>
                    </thead>

                    <tbody>

                        <tr>
                            <td>Funcionamiento</td>
                            <td>
                                <?= number_format($horasFuncionando, 2) ?> horas
                            </td>
                        </tr>

                        <tr>
                            <td>Detención</td>
                            <td>
                                <?= number_format($horasDetenido, 2) ?> horas
                            </td>
                        </tr>

                        <tr>
                            <td>Total registrado</td>
                            <td>
                                <?= number_format(
                                    $tiempoRegistrado / 3600,
                                    2
                                ) ?> horas
                            </td>
                        </tr>

                    </tbody>

                </table>
            </div>

        </section>


        <!-- METODOLOGIA -->

        <section class="module-card">

            <h3>Metodología de cálculo</h3>

            <p style="font-size:12px;line-height:1.8;color:#64748b">

                <strong>Eficacia predictiva:</strong>
                alertas reales cerradas y asociadas a mantenimientos
                predictivos finalizados, divididas entre todas las alertas
                reales cerradas.

                <br><br>

                <strong>Fiabilidad:</strong>
                100% menos el porcentaje de falsas alarmas respecto al total
                de alertas clasificadas.

                <br><br>

                <strong>Disponibilidad:</strong>
                horas registradas en estado funcionando divididas entre las
                horas registradas en estado funcionando o detenido.

                <br><br>

                <strong>Tiempo de respuesta:</strong>
                promedio del tiempo transcurrido entre la creación de una
                alerta y el inicio del primer mantenimiento asociado.

                <br><br>

                Los resultados sin registros suficientes se muestran como
                N/D. La disponibilidad corresponde al tiempo registrado
                en la base de datos, no a una estimación de periodos no medidos.

            </p>

        </section>

    </div>

</main>


<!-- CARGAR CHART.JS ANTES DE CREAR EL GRAFICO -->

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<script>
document.addEventListener('DOMContentLoaded', function () {

    const elemento = document.getElementById('graficoDisponibilidad');

    if (!elemento || typeof Chart === 'undefined') {
        return;
    }

    const horasFuncionando = <?= json_encode(round($horasFuncionando, 2)) ?>;
    const horasDetenido = <?= json_encode(round($horasDetenido, 2)) ?>;

    new Chart(elemento, {
        type: 'doughnut',

        data: {
            labels: [
                'Funcionamiento',
                'Detención'
            ],

            datasets: [{
                data: [
                    horasFuncionando,
                    horasDetenido
                ],

                backgroundColor: [
                    '#3182ce',
                    '#ed8936'
                ],

                borderWidth: 2,
                borderColor: '#ffffff',
                hoverOffset: 8
            }]
        },

        options: {
            responsive: true,
            maintainAspectRatio: false,

            plugins: {
                legend: {
                    position: 'bottom'
                },

                tooltip: {
                    callbacks: {
                        label: function(context) {
                            return context.label + ': ' +
                                context.parsed + ' horas';
                        }
                    }
                }
            }
        }
    });

});
</script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
