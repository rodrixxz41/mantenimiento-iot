
<?php
require_once __DIR__ . '/../../includes/auth.php';
requirePermission('historiales');

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/module_helpers.php';

$tituloPagina = 'Historiales';

$mensaje = '';
$error = '';

/*
|--------------------------------------------------------------------------
| FUNCIONES AUXILIARES
|--------------------------------------------------------------------------
*/

function convertirFechaOperativa($fecha)
{
    if (!is_string($fecha) || $fecha === '') {
        throw new InvalidArgumentException('Ingresa una fecha válida.');
    }

    $fechaObjeto = DateTime::createFromFormat('Y-m-d\TH:i', $fecha);

    if (!$fechaObjeto || $fechaObjeto->format('Y-m-d\TH:i') !== $fecha) {
        throw new InvalidArgumentException('La fecha ingresada no es válida.');
    }

    return $fechaObjeto->format('Y-m-d H:i:s');
}

/*
|--------------------------------------------------------------------------
| PROCESAR FORMULARIOS
|--------------------------------------------------------------------------
*/

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $accion = $_POST['accion'] ?? '';

        /*
         * REGISTRAR UN NUEVO PERIODO OPERATIVO
         */
        if ($accion === 'registrar') {

            $equipoId = filter_var(
                $_POST['equipo_id'] ?? null,
                FILTER_VALIDATE_INT
            );

            $estado = $_POST['estado'] ?? '';
            $inicio = convertirFechaOperativa($_POST['inicio'] ?? '');

            if (!$equipoId || !in_array($estado, ['funcionando', 'detenido'], true)) {
                throw new InvalidArgumentException(
                    'Selecciona un equipo y un estado válido.'
                );
            }

            if (strtotime($inicio) > time()) {
                throw new InvalidArgumentException(
                    'La fecha de inicio no puede ser futura.'
                );
            }

            // Comprobar que el equipo existe.
            $stmt = $conexion->prepare("
                SELECT id
                FROM equipos
                WHERE id = ?
            ");
            $stmt->execute([$equipoId]);

            if (!$stmt->fetch()) {
                throw new InvalidArgumentException(
                    'El equipo seleccionado no existe.'
                );
            }

            // Comprobar si existe un periodo abierto.
            $stmt = $conexion->prepare("
                SELECT id
                FROM disponibilidad
                WHERE equipo_id = ?
                  AND fin IS NULL
                LIMIT 1
            ");
            $stmt->execute([$equipoId]);

            if ($stmt->fetch()) {
                throw new InvalidArgumentException(
                    'Este equipo tiene un periodo operativo en curso. Finalízalo antes de registrar otro.'
                );
            }

            // Obtener el último periodo registrado del equipo.
            $stmt = $conexion->prepare("
                SELECT id, estado, inicio, fin
                FROM disponibilidad
                WHERE equipo_id = ?
                ORDER BY inicio DESC, id DESC
                LIMIT 1
            ");
            $stmt->execute([$equipoId]);

            $ultimoPeriodo = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($ultimoPeriodo) {

                // Comprobar que el nuevo periodo sea cronológicamente correcto.
                if (strtotime($inicio) < strtotime($ultimoPeriodo['inicio'])) {
                    throw new InvalidArgumentException(
                        'El nuevo periodo no puede tener una fecha anterior al último registro.'
                    );
                }

                if (
                    !empty($ultimoPeriodo['fin']) &&
                    strtotime($inicio) < strtotime($ultimoPeriodo['fin'])
                ) {
                    throw new InvalidArgumentException(
                        'El nuevo periodo debe comenzar después de finalizar el periodo anterior.'
                    );
                }

                // Alternar los estados operativos.
                $estadoEsperado = (
                    $ultimoPeriodo['estado'] === 'funcionando'
                ) ? 'detenido' : 'funcionando';

                if ($estado !== $estadoEsperado) {
                    $nombreEsperado = (
                        $estadoEsperado === 'funcionando'
                    ) ? 'Funcionando' : 'Detenido';

                    throw new InvalidArgumentException(
                        'Cambio de estado no permitido. El siguiente estado debe ser: ' . $nombreEsperado . '.'
                    );
                }
            }

            // Guardar el nuevo periodo.
            $stmt = $conexion->prepare("
                INSERT INTO disponibilidad (
                    equipo_id,
                    estado,
                    inicio,
                    fin
                ) VALUES (?, ?, ?, NULL)
            ");

            $stmt->execute([
                $equipoId,
                $estado,
                $inicio
            ]);

            $mensaje = 'Registro operativo guardado correctamente.';
        }

        /*
         * FINALIZAR UN PERIODO OPERATIVO
         */
        elseif ($accion === 'finalizar') {

            $registroId = filter_var(
                $_POST['registro_id'] ?? null,
                FILTER_VALIDATE_INT
            );

            $fin = convertirFechaOperativa($_POST['fin'] ?? '');

            if (!$registroId) {
                throw new InvalidArgumentException(
                    'El registro seleccionado no es válido.'
                );
            }

            // Comprobar que el periodo existe y sigue abierto.
            $stmt = $conexion->prepare("
                SELECT id, equipo_id, estado, inicio
                FROM disponibilidad
                WHERE id = ?
                  AND fin IS NULL
            ");
            $stmt->execute([$registroId]);

            $registro = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$registro) {
                throw new InvalidArgumentException(
                    'El periodo ya fue finalizado o no existe.'
                );
            }

            if (strtotime($fin) <= strtotime($registro['inicio'])) {
                throw new InvalidArgumentException(
                    'La fecha de finalización debe ser posterior al inicio.'
                );
            }

            if (strtotime($fin) > time()) {
                throw new InvalidArgumentException(
                    'La fecha de finalización no puede ser futura.'
                );
            }

            // Actualizar solamente si todavía está abierto.
            $stmt = $conexion->prepare("
                UPDATE disponibilidad
                SET fin = ?
                WHERE id = ?
                  AND equipo_id = ?
                  AND fin IS NULL
            ");

            $stmt->execute([
                $fin,
                $registroId,
                $registro['equipo_id']
            ]);

            if ($stmt->rowCount() !== 1) {
                throw new InvalidArgumentException(
                    'No se pudo finalizar el periodo. Actualiza la página e inténtalo nuevamente.'
                );
            }

            $mensaje = 'Periodo operativo finalizado correctamente.';
        }

        else {
            throw new InvalidArgumentException('Acción no válida.');
        }

    } catch (InvalidArgumentException $e) {
        $error = $e->getMessage();

    } catch (PDOException $e) {
        $error = 'No se pudo guardar el registro. Verifica los datos e inténtalo nuevamente.';
    }
}

/*
|--------------------------------------------------------------------------
| LISTA DE EQUIPOS
|--------------------------------------------------------------------------
*/

$equipos = $conexion->query("
    SELECT id, codigo, nombre
    FROM equipos
    ORDER BY codigo ASC
")->fetchAll(PDO::FETCH_ASSOC);

/*
|--------------------------------------------------------------------------
| HISTORIAL DE ALERTAS
|--------------------------------------------------------------------------
*/

$historialAlertas = $conexion->query("
    SELECT
        a.id,
        a.nivel,
        a.estado,
        a.clasificacion,
        a.valor_detectado,
        a.descripcion,
        a.fecha_creacion,
        a.fecha_cierre,
        e.codigo AS equipo_codigo,
        e.nombre AS equipo_nombre,
        s.codigo AS sensor_codigo,
        s.unidad
    FROM alertas a
    INNER JOIN equipos e ON e.id = a.equipo_id
    INNER JOIN sensores s ON s.id = a.sensor_id
    ORDER BY a.fecha_creacion DESC
    LIMIT 100
")->fetchAll(PDO::FETCH_ASSOC);

/*
|--------------------------------------------------------------------------
| HISTORIAL DE MANTENIMIENTOS
|--------------------------------------------------------------------------
*/

$historialMantenimientos = $conexion->query("
    SELECT
        m.*,
        e.codigo AS equipo_codigo,
        e.nombre AS equipo_nombre,
        u.nombre AS tecnico_nombre
    FROM mantenimientos m
    INNER JOIN equipos e ON e.id = m.equipo_id
    LEFT JOIN usuarios u ON u.id = m.tecnico_id
    ORDER BY m.fecha_inicio DESC
    LIMIT 100
")->fetchAll(PDO::FETCH_ASSOC);

/*
|--------------------------------------------------------------------------
| HISTORIAL DE DISPONIBILIDAD
|--------------------------------------------------------------------------
*/

$historialDisponibilidad = $conexion->query("
    SELECT
        d.*,
        e.codigo AS equipo_codigo,
        e.nombre AS equipo_nombre
    FROM disponibilidad d
    INNER JOIN equipos e ON e.id = d.equipo_id
    ORDER BY d.inicio DESC, d.id DESC
    LIMIT 100
")->fetchAll(PDO::FETCH_ASSOC);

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
            <h1>Historiales del sistema</h1>
            <p>Consulta de eventos e intervenciones anteriores</p>
        </div>
    </div>
</header>

<div class="module-container">

    <?php if ($mensaje): ?>
        <div class="alert alert-success" role="alert">
            <?= h($mensaje) ?>
        </div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="alert alert-danger" role="alert">
            <?= h($error) ?>
        </div>
    <?php endif; ?>

    <!-- REGISTRO OPERATIVO -->

    <section class="module-card">

        <div class="module-title">
            <div>
                <h2>Registro operativo</h2>
                <p>Registra los periodos de funcionamiento y detención de los equipos</p>
            </div>
        </div>

        <form method="POST" class="module-form">

            <input type="hidden" name="accion" value="registrar">

            <div class="form-grid">

                <div class="form-group">
                    <label for="equipo_id">Equipo</label>

                    <select
                        name="equipo_id"
                        id="equipo_id"
                        class="form-control"
                        required
                    >
                        <option value="">Seleccionar equipo</option>

                        <?php foreach ($equipos as $equipo): ?>
                            <option value="<?= h($equipo['id']) ?>">
                                <?= h($equipo['codigo'] . ' - ' . $equipo['nombre']) ?>
                            </option>
                        <?php endforeach; ?>

                    </select>
                </div>

                <div class="form-group">
                    <label for="estado">Estado operativo</label>

                    <select
                        name="estado"
                        id="estado"
                        class="form-control"
                        required
                    >
                        <option value="">Seleccionar estado</option>
                        <option value="funcionando">Funcionando</option>
                        <option value="detenido">Detenido</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="inicio">Fecha y hora de inicio</label>

                    <input
                        type="datetime-local"
                        name="inicio"
                        id="inicio"
                        class="form-control"
                        max="<?= date('Y-m-d\TH:i') ?>"
                        value="<?= date('Y-m-d\TH:i') ?>"
                        required
                    >
                </div>

            </div>

            <button type="submit" class="btn btn-primary">
                <i class="fa-solid fa-plus"></i>
                Registrar periodo
            </button>

        </form>

        <hr>

        <h3>Periodos operativos en curso</h3>
        <p>Desde aquí puedes finalizar los periodos que todavía no tienen fecha de fin.</p>

        <?php
        $periodosAbiertos = array_filter(
            $historialDisponibilidad,
            function ($registro) {
                return empty($registro['fin']);
            }
        );
        ?>

        <div class="table-scroll">
            <table class="module-table">
                <thead>
                    <tr>
                        <th>Equipo</th>
                        <th>Estado</th>
                        <th>Inicio</th>
                        <th>Finalizar periodo</th>
                    </tr>
                </thead>

                <tbody>

                <?php foreach ($periodosAbiertos as $periodo): ?>

                    <tr>
                        <td>
                            <?= h($periodo['equipo_codigo'] . ' - ' . $periodo['equipo_nombre']) ?>
                        </td>

                        <td>
                            <?= h(ucfirst($periodo['estado'])) ?>
                        </td>

                        <td>
                            <?= h(date('d/m/Y H:i', strtotime($periodo['inicio']))) ?>
                        </td>

                        <td>
                            <form method="POST" class="form-finalizar">

                                <input type="hidden" name="accion" value="finalizar">

                                <input
                                    type="hidden"
                                    name="registro_id"
                                    value="<?= h($periodo['id']) ?>"
                                >

                                <input
                                    type="datetime-local"
                                    name="fin"
                                    class="form-control"
                                    min="<?= h(date('Y-m-d\TH:i', strtotime($periodo['inicio']) + 60)) ?>"
                                    max="<?= date('Y-m-d\TH:i') ?>"
                                    value="<?= date('Y-m-d\TH:i') ?>"
                                    required
                                >

                                <button type="submit" class="btn btn-primary">
                                    Finalizar
                                </button>

                            </form>
                        </td>
                    </tr>

                <?php endforeach; ?>

                <?php if (!$periodosAbiertos): ?>
                    <tr>
                        <td colspan="4" class="empty-state">
                            No hay periodos operativos en curso.
                        </td>
                    </tr>
                <?php endif; ?>

                </tbody>
            </table>
        </div>

    </section>

    <!-- HISTORIAL DE ALERTAS -->

    <section class="module-card">
        <div class="module-title">
            <div>
                <h2>Historial de alertas</h2>
                <p>Últimos <?= count($historialAlertas) ?> registros</p>
            </div>

            <input
                class="search-box"
                id="buscarAlertas"
                placeholder="Buscar alerta..."
            >
        </div>

        <div class="table-scroll">
            <table class="module-table" id="tablaAlertas">

                <thead>
                    <tr>
                        <th>Equipo</th>
                        <th>Sensor</th>
                        <th>Valor</th>
                        <th>Nivel</th>
                        <th>Estado</th>
                        <th>Clasificación</th>
                        <th>Fecha</th>
                    </tr>
                </thead>

                <tbody>

                <?php foreach ($historialAlertas as $a): ?>

                    <tr>
                        <td>
                            <?= h($a['equipo_codigo'] . ' - ' . $a['equipo_nombre']) ?>
                        </td>

                        <td><?= h($a['sensor_codigo']) ?></td>

                        <td>
                            <?= h($a['valor_detectado'] . ' ' . $a['unidad']) ?>
                        </td>

                        <td><?= h(ucfirst($a['nivel'])) ?></td>

                        <td><?= h(ucfirst($a['estado'])) ?></td>

                        <td>
                            <?php
                            $clasificacion = [
                                'falla_real' => 'Falla real',
                                'falsa_alarma' => 'Falsa alarma'
                            ];

                            echo h(
                                $clasificacion[$a['clasificacion'] ?? '']
                                ?? 'Sin clasificar'
                            );
                            ?>
                        </td>

                        <td>
                            <?= h(date('d/m/Y H:i', strtotime($a['fecha_creacion']))) ?>
                        </td>
                    </tr>

                    <tr>
                        <td colspan="7" style="padding-top:0;color:#718096">
                            <?= h($a['descripcion']) ?>
                        </td>
                    </tr>

                <?php endforeach; ?>

                <?php if (!$historialAlertas): ?>
                    <tr>
                        <td colspan="7" class="empty-state">
                            No hay alertas históricas.
                        </td>
                    </tr>
                <?php endif; ?>

                </tbody>
            </table>
        </div>
    </section>

    <!-- HISTORIAL DE MANTENIMIENTOS -->

    <section class="module-card">

        <div class="module-title">
            <div>
                <h2>Historial de mantenimientos</h2>
                <p>Últimos <?= count($historialMantenimientos) ?> registros</p>
            </div>

            <input
                class="search-box"
                id="buscarMantenimientos"
                placeholder="Buscar mantenimiento..."
            >
        </div>

        <div class="table-scroll">
            <table class="module-table" id="tablaMantenimientos">

                <thead>
                    <tr>
                        <th>Equipo</th>
                        <th>Tipo</th>
                        <th>Técnico</th>
                        <th>Inicio</th>
                        <th>Finalización</th>
                        <th>Solución</th>
                    </tr>
                </thead>

                <tbody>

                <?php foreach ($historialMantenimientos as $m): ?>

                    <tr>
                        <td>
                            <?= h($m['equipo_codigo'] . ' - ' . $m['equipo_nombre']) ?>
                        </td>

                        <td><?= h(ucfirst($m['tipo'])) ?></td>

                        <td>
                            <?= h($m['tecnico_nombre'] ?? 'Sin asignar') ?>
                        </td>

                        <td>
                            <?= h(date('d/m/Y H:i', strtotime($m['fecha_inicio']))) ?>
                        </td>

                        <td>
                            <?= $m['fecha_fin']
                                ? h(date('d/m/Y H:i', strtotime($m['fecha_fin'])))
                                : 'Pendiente' ?>
                        </td>

                        <td>
                            <?= h($m['solucion'] ?? 'Sin solución registrada') ?>
                        </td>
                    </tr>

                    <tr>
                        <td colspan="6" style="padding-top:0;color:#718096">
                            <?= h($m['descripcion']) ?>
                        </td>
                    </tr>

                <?php endforeach; ?>

                <?php if (!$historialMantenimientos): ?>
                    <tr>
                        <td colspan="6" class="empty-state">
                            No hay mantenimientos históricos.
                        </td>
                    </tr>
                <?php endif; ?>

                </tbody>
            </table>
        </div>
    </section>

    <!-- HISTORIAL DE DISPONIBILIDAD -->

    <section class="module-card">

        <div class="module-title">
            <div>
                <h2>Historial de disponibilidad</h2>
                <p>Registros de funcionamiento y detención</p>
            </div>

            <input
                class="search-box"
                id="buscarDisponibilidad"
                placeholder="Buscar registro..."
            >
        </div>

        <div class="table-scroll">
            <table class="module-table" id="tablaDisponibilidad">

                <thead>
                    <tr>
                        <th>Equipo</th>
                        <th>Estado</th>
                        <th>Inicio</th>
                        <th>Fin</th>
                    </tr>
                </thead>

                <tbody>

                <?php foreach ($historialDisponibilidad as $d): ?>

                    <tr>
                        <td>
                            <?= h($d['equipo_codigo'] . ' - ' . $d['equipo_nombre']) ?>
                        </td>

                        <td><?= h(ucfirst($d['estado'])) ?></td>

                        <td>
                            <?= h(date('d/m/Y H:i', strtotime($d['inicio']))) ?>
                        </td>

                        <td>
                            <?= $d['fin']
                                ? h(date('d/m/Y H:i', strtotime($d['fin'])))
                                : 'En curso' ?>
                        </td>
                    </tr>

                <?php endforeach; ?>

                <?php if (!$historialDisponibilidad): ?>
                    <tr>
                        <td colspan="4" class="empty-state">
                            No hay registros de disponibilidad.
                        </td>
                    </tr>
                <?php endif; ?>

                </tbody>
            </table>
        </div>
    </section>

</div>

<script>
document.addEventListener('DOMContentLoaded', function () {

    const filtros = [
        ['buscarAlertas', 'tablaAlertas'],
        ['buscarMantenimientos', 'tablaMantenimientos'],
        ['buscarDisponibilidad', 'tablaDisponibilidad']
    ];

    filtros.forEach(function ([inputId, tableId]) {

        const input = document.getElementById(inputId);
        const tabla = document.getElementById(tableId);

        if (!input || !tabla) return;

        input.addEventListener('input', function () {

            const texto = input.value.toLowerCase();

            tabla.querySelectorAll('tbody tr').forEach(function (fila) {

                fila.style.display =
                    fila.textContent.toLowerCase().includes(texto)
                    ? ''
                    : 'none';

            });

        });

    });

});
</script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
</main>
