
<?php
require_once __DIR__ . '/../../includes/auth.php';
requirePermission('alertas');

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/module_helpers.php';

$tituloPagina = 'Gestión de alertas';

$puedeAtender = in_array(
    $_SESSION['usuario_rol'] ?? '',
    ['administrador', 'tecnico'],
    true
);

$esAdministrador = ($_SESSION['usuario_rol'] ?? '') === 'administrador';

// Procesar actualización de alertas
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    requireRoles(['administrador', 'tecnico']);

    try {
        validarCSRF();

        $id = validarId($_POST['id'] ?? null);
        $estado = $_POST['estado'] ?? '';
        $clasificacion = $_POST['clasificacion'] ?? '';

        if (!in_array($estado, ['abierta', 'atendida', 'cerrada'], true)) {
            throw new InvalidArgumentException('Estado de alerta no válido.');
        }

        $clasificacionesValidas = [
            '',
            'falla_real',
            'falsa_alarma'
        ];

        if (!in_array($clasificacion, $clasificacionesValidas, true)) {
            throw new InvalidArgumentException('Clasificación no válida.');
        }

        // Verificar que la alerta exista
        $consulta = $conexion->prepare(
            "SELECT id, estado FROM alertas WHERE id = ?"
        );

        $consulta->execute([$id]);
        $alertaExistente = $consulta->fetch();

        if (!$alertaExistente) {
            throw new InvalidArgumentException('La alerta no existe.');
        }

        // No permitir cerrar sin clasificar
        if ($estado === 'cerrada' && $clasificacion === '') {
            throw new InvalidArgumentException(
                'Selecciona si fue una falla real o una falsa alarma antes de cerrar.'
            );
        }

        // Actualizar alerta
        $stmt = $conexion->prepare("
            UPDATE alertas
            SET estado = ?,
                clasificacion = ?,
                fecha_cierre = CASE
                    WHEN ? = 'cerrada' THEN COALESCE(fecha_cierre, NOW())
                    ELSE NULL
                END
            WHERE id = ?
        ");

        $stmt->execute([
            $estado,
            $clasificacion !== '' ? $clasificacion : null,
            $estado,
            $id
        ]);

        mensaje('success', 'Alerta actualizada correctamente.');

    } catch (Throwable $e) {

        error_log($e->getMessage());

        mensaje(
            'error',
            $e instanceof InvalidArgumentException ||
            $e instanceof RuntimeException
                ? $e->getMessage()
                : 'No se pudo actualizar la alerta.'
        );
    }

    volverA('/modules/alertas/index.php');
}

// Consultar únicamente las 100 alertas más recientes
$alertas = $conexion->query("
    SELECT
        a.*,
        e.codigo AS equipo_codigo,
        e.nombre AS equipo_nombre,
        s.codigo AS sensor_codigo,
        s.tipo AS sensor_tipo,
        s.unidad AS sensor_unidad
    FROM alertas a
    INNER JOIN equipos e ON e.id = a.equipo_id
    INNER JOIN sensores s ON s.id = a.sensor_id
    ORDER BY
        CASE a.estado
            WHEN 'abierta' THEN 1
            WHEN 'atendida' THEN 2
            ELSE 3
        END,
        a.fecha_creacion DESC
    LIMIT 100
")->fetchAll();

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
                <h1>Gestión de alertas</h1>
                <p>Supervisión de eventos detectados por sensores IoT</p>
            </div>

        </div>
    </header>

    <div class="module-container">

        <?php mostrarMensaje(); ?>

        <section class="module-card">

            <div class="module-title">

                <div>
                    <h2>Alertas registradas</h2>
                    <p>Total: <?= count($alertas) ?> alertas</p>
                </div>

                <div style="display:flex;gap:10px;align-items:center;flex-wrap:wrap;">

                    <input
                        class="search-box"
                        id="buscarTabla"
                        type="search"
                        placeholder="Buscar alerta..."
                    >

                    <?php if ($esAdministrador): ?>

                        <a href="generar.php" class="btn btn-primary">
                            <i class="fa-solid fa-plus"></i>
                            Generar alerta de prueba
                        </a>

                    <?php endif; ?>

                </div>

            </div>

            <div class="table-scroll">

                <table class="module-table" id="tablaDatos">

                    <thead>
                        <tr>
                            <th>Equipo</th>
                            <th>Sensor</th>
                            <th>Valor detectado</th>
                            <th>Nivel</th>
                            <th>Estado</th>
                            <th>Fecha</th>

                            <?php if ($puedeAtender): ?>
                                <th>Atención</th>
                            <?php endif; ?>
                        </tr>
                    </thead>

                    <tbody>

                    <?php foreach ($alertas as $alerta): ?>

                        <tr>

                            <td>
                                <strong>
                                    <?= h($alerta['equipo_nombre']) ?>
                                </strong>
                                <br>
                                <small>
                                    <?= h($alerta['equipo_codigo']) ?>
                                </small>
                            </td>

                            <td>
                                <?= h($alerta['sensor_codigo']) ?>
                                <br>
                                <small>
                                    <?= h(ucfirst($alerta['sensor_tipo'])) ?>
                                </small>
                            </td>

                            <td>
                                <?= h($alerta['valor_detectado']) ?>
                                <?= h($alerta['sensor_unidad']) ?>
                            </td>

                            <td>
                                <span class="alert-level <?= h($alerta['nivel']) ?>">
                                    <?= h(ucfirst($alerta['nivel'])) ?>
                                </span>
                            </td>

                            <td>
                                <?= h(ucfirst($alerta['estado'])) ?>
                            </td>

                            <td>
                                <?= h(
                                    date(
                                        'd/m/Y H:i',
                                        strtotime($alerta['fecha_creacion'])
                                    )
                                ) ?>
                            </td>

                            <?php if ($puedeAtender): ?>

                                <td>

                                    <form method="POST" class="action-form">

                                        <input
                                            type="hidden"
                                            name="csrf_token"
                                            value="<?= h($_SESSION['csrf_token']) ?>"
                                        >

                                        <input
                                            type="hidden"
                                            name="id"
                                            value="<?= (int)$alerta['id'] ?>"
                                        >

                                        <select
                                            name="estado"
                                            class="search-box"
                                            style="min-width:115px"
                                            required
                                        >

                                            <?php foreach ([
                                                'abierta' => 'Abierta',
                                                'atendida' => 'Atendida',
                                                'cerrada' => 'Cerrada'
                                            ] as $valor => $nombre): ?>

                                                <option
                                                    value="<?= h($valor) ?>"
                                                    <?= $alerta['estado'] === $valor ? 'selected' : '' ?>
                                                >
                                                    <?= h($nombre) ?>
                                                </option>

                                            <?php endforeach; ?>

                                        </select>

                                        <select
                                            name="clasificacion"
                                            class="search-box"
                                            style="min-width:130px"
                                        >

                                            <option value="">Sin clasificar</option>

                                            <option
                                                value="falla_real"
                                                <?= $alerta['clasificacion'] === 'falla_real' ? 'selected' : '' ?>
                                            >
                                                Falla real
                                            </option>

                                            <option
                                                value="falsa_alarma"
                                                <?= $alerta['clasificacion'] === 'falsa_alarma' ? 'selected' : '' ?>
                                            >
                                                Falsa alarma
                                            </option>

                                        </select>

                                        <button
                                            class="btn btn-primary btn-small"
                                            type="submit"
                                        >
                                            Guardar
                                        </button>

                                    </form>

                                </td>

                            <?php endif; ?>

                        </tr>

                        <tr>

                            <td
                                colspan="<?= $puedeAtender ? 7 : 6 ?>"
                                style="padding-top:0;color:#718096"
                            >

                                <?= h($alerta['descripcion']) ?>

                                <?php if ($alerta['clasificacion']): ?>

                                    · Clasificación:

                                    <?= h(
                                        $alerta['clasificacion'] === 'falla_real'
                                            ? 'Falla real'
                                            : 'Falsa alarma'
                                    ) ?>

                                <?php endif; ?>

                            </td>

                        </tr>

                    <?php endforeach; ?>

                    <?php if (!$alertas): ?>

                        <tr>
                            <td
                                colspan="<?= $puedeAtender ? 7 : 6 ?>"
                                class="empty-state"
                            >
                                No existen alertas registradas.
                            </td>
                        </tr>

                    <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </section>

    </div>

</main>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
