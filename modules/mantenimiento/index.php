
<?php
require_once __DIR__ . '/../../includes/auth.php';
requirePermission('mantenimiento');

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/module_helpers.php';

$tituloPagina = 'Gestión de mantenimientos';

$rolUsuario = $_SESSION['usuario_rol'] ?? '';
$usuarioId = (int)($_SESSION['usuario_id'] ?? 0);

$puedeRegistrar = in_array(
    $rolUsuario,
    ['administrador', 'tecnico'],
    true
);

$esAdministrador = $rolUsuario === 'administrador';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validarCSRF();
    requireRoles(['administrador', 'tecnico']);

    try {
        $accion = $_POST['accion'] ?? '';

        if ($accion === 'registrar') {
            $equipoId = validarId($_POST['equipo_id'] ?? null);

            $alertaId = !empty($_POST['alerta_id'])
                ? validarId($_POST['alerta_id'])
                : null;

            $tipo = $_POST['tipo'] ?? '';
            $descripcion = trim($_POST['descripcion'] ?? '');

            // El administrador selecciona al técnico.
            // El técnico queda asignado automáticamente a sí mismo.
            if ($esAdministrador) {
                $tecnicoId = validarId($_POST['tecnico_id'] ?? null);

                $stmt = $conexion->prepare("
                    SELECT id
                    FROM usuarios
                    WHERE id = ? AND rol = 'tecnico'
                ");
                $stmt->execute([$tecnicoId]);

                if (!$stmt->fetch()) {
                    throw new InvalidArgumentException(
                        'Selecciona un técnico válido.'
                    );
                }
            } else {
                $tecnicoId = $usuarioId;
            }

            if (!in_array(
                $tipo,
                ['preventivo', 'correctivo', 'predictivo'],
                true
            )) {
                throw new InvalidArgumentException(
                    'Tipo de mantenimiento no válido.'
                );
            }

            if ($descripcion === '') {
                throw new InvalidArgumentException(
                    'La descripción es obligatoria.'
                );
            }

            $stmt = $conexion->prepare("
                SELECT id FROM equipos WHERE id = ?
            ");
            $stmt->execute([$equipoId]);

            if (!$stmt->fetch()) {
                throw new InvalidArgumentException(
                    'El equipo no existe.'
                );
            }

            if ($alertaId !== null) {
                $stmt = $conexion->prepare("
                    SELECT id
                    FROM alertas
                    WHERE id = ? AND equipo_id = ?
                ");
                $stmt->execute([$alertaId, $equipoId]);

                if (!$stmt->fetch()) {
                    throw new InvalidArgumentException(
                        'La alerta no pertenece al equipo seleccionado.'
                    );
                }
            }

            $stmt = $conexion->prepare("
                INSERT INTO mantenimientos
                (
                    equipo_id,
                    alerta_id,
                    tecnico_id,
                    tipo,
                    descripcion,
                    fecha_inicio
                )
                VALUES (?, ?, ?, ?, ?, NOW())
            ");

            $stmt->execute([
                $equipoId,
                $alertaId,
                $tecnicoId,
                $tipo,
                $descripcion
            ]);

            mensaje(
                'success',
                'Mantenimiento registrado correctamente.'
            );

        } elseif ($accion === 'finalizar') {
            $id = validarId($_POST['id'] ?? null);
            $solucion = trim($_POST['solucion'] ?? '');

            if ($solucion === '') {
                throw new InvalidArgumentException(
                    'Describe la solución aplicada.'
                );
            }

            // El técnico solo puede finalizar sus propios mantenimientos.
            if ($esAdministrador) {
                $stmt = $conexion->prepare("
                    UPDATE mantenimientos
                    SET solucion = ?, fecha_fin = NOW()
                    WHERE id = ? AND fecha_fin IS NULL
                ");
                $stmt->execute([$solucion, $id]);
            } else {
                $stmt = $conexion->prepare("
                    UPDATE mantenimientos
                    SET solucion = ?, fecha_fin = NOW()
                    WHERE id = ?
                    AND tecnico_id = ?
                    AND fecha_fin IS NULL
                ");
                $stmt->execute([$solucion, $id, $usuarioId]);
            }

            if ($stmt->rowCount() === 0) {
                throw new InvalidArgumentException(
                    'El mantenimiento no existe, no te corresponde o ya fue finalizado.'
                );
            }

            mensaje(
                'success',
                'Mantenimiento finalizado correctamente.'
            );

        } else {
            throw new InvalidArgumentException(
                'Acción de mantenimiento no válida.'
            );
        }

    } catch (Throwable $e) {
        error_log($e->getMessage());

        mensaje(
            'error',
            $e instanceof InvalidArgumentException
                ? $e->getMessage()
                : 'No se pudo procesar el mantenimiento.'
        );
    }

    volverA('/modules/mantenimiento/index.php');
}

// Equipos disponibles.
$equipos = $conexion->query("
    SELECT id, codigo, nombre
    FROM equipos
    ORDER BY nombre
")->fetchAll();

// Técnicos disponibles para asignación.
$tecnicos = $conexion->query("
    SELECT id, nombre
    FROM usuarios
    WHERE rol = 'tecnico'
    ORDER BY nombre
")->fetchAll();

// Alertas abiertas relacionadas con equipos.
$alertas = $conexion->query("
    SELECT
        a.id,
        a.equipo_id,
        a.descripcion,
        e.codigo
    FROM alertas a
    INNER JOIN equipos e ON e.id = a.equipo_id
    WHERE a.estado <> 'cerrada'
    ORDER BY a.fecha_creacion DESC
")->fetchAll();

// Historial de mantenimientos.
$mantenimientos = $conexion->query("
    SELECT
        m.*,
        e.nombre AS equipo_nombre,
        e.codigo AS equipo_codigo,
        u.nombre AS tecnico_nombre
    FROM mantenimientos m
    INNER JOIN equipos e ON e.id = m.equipo_id
    LEFT JOIN usuarios u ON u.id = m.tecnico_id
    ORDER BY m.fecha_inicio DESC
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
            <h1>Gestión de mantenimientos</h1>
            <p>Registro y seguimiento de intervenciones técnicas</p>
        </div>
    </div>
</header>

<div class="module-container">

    <?php mostrarMensaje(); ?>

    <?php if ($puedeRegistrar): ?>
    <section class="module-card">

        <h3>Registrar mantenimiento</h3>

        <form method="POST" class="module-form">

            <input
                type="hidden"
                name="csrf_token"
                value="<?= h($_SESSION['csrf_token']) ?>"
            >

            <input type="hidden" name="accion" value="registrar">

            <div class="form-group">
                <label>Equipo *</label>

                <select name="equipo_id" required>
                    <option value="">Seleccionar equipo</option>

                    <?php foreach ($equipos as $equipo): ?>
                        <option value="<?= (int)$equipo['id'] ?>">
                            <?= h(
                                $equipo['codigo'] . ' - ' . $equipo['nombre']
                            ) ?>
                        </option>
                    <?php endforeach; ?>

                </select>
            </div>

            <?php if ($esAdministrador): ?>
            <div class="form-group">
                <label>Técnico responsable *</label>

                <select name="tecnico_id" required>
                    <option value="">Seleccionar técnico</option>

                    <?php foreach ($tecnicos as $tecnico): ?>
                        <option value="<?= (int)$tecnico['id'] ?>">
                            <?= h($tecnico['nombre']) ?>
                        </option>
                    <?php endforeach; ?>

                </select>

                <?php if (!$tecnicos): ?>
                    <small>No hay técnicos registrados en el sistema.</small>
                <?php endif; ?>
            </div>
            <?php else: ?>
            <div class="form-group">
                <label>Técnico responsable</label>
                <input
                    type="text"
                    value="<?= h($_SESSION['usuario_nombre'] ?? 'Usuario actual') ?>"
                    disabled
                >
                <small>El mantenimiento quedará asignado a tu usuario.</small>
            </div>
            <?php endif; ?>

            <div class="form-group">
                <label>Alerta relacionada (opcional)</label>

                <select name="alerta_id">
                    <option value="">Sin alerta relacionada</option>

                    <?php foreach ($alertas as $alerta): ?>
                        <option
                            value="<?= (int)$alerta['id'] ?>"
                            data-equipo="<?= (int)$alerta['equipo_id'] ?>"
                        >
                            <?= h(
                                $alerta['codigo'] .
                                ' - Alerta #' . $alerta['id']
                            ) ?>
                        </option>
                    <?php endforeach; ?>

                </select>
            </div>

            <div class="form-group">
                <label>Tipo de mantenimiento *</label>

                <select name="tipo" required>
                    <option value="preventivo">Preventivo</option>
                    <option value="correctivo">Correctivo</option>
                    <option value="predictivo">Predictivo</option>
                </select>
            </div>

            <div class="form-group full">
                <label>Descripción del trabajo *</label>

                <textarea
                    name="descripcion"
                    required
                    placeholder="Describe la inspección o intervención que se realizará..."
                ></textarea>
            </div>

            <div class="form-actions">
                <button
                    class="btn btn-primary"
                    type="submit"
                    <?= $esAdministrador && !$tecnicos ? 'disabled' : '' ?>
                >
                    <i class="fa-solid fa-plus"></i>
                    Registrar mantenimiento
                </button>
            </div>

        </form>
    </section>
    <?php endif; ?>

    <section class="module-card">

        <div class="module-title">
            <div>
                <h2>Historial de mantenimientos</h2>
                <p>Total: <?= count($mantenimientos) ?> registros</p>
            </div>

            <input
                class="search-box"
                id="buscarTabla"
                placeholder="Buscar mantenimiento..."
            >
        </div>

        <div class="table-scroll">

            <table class="module-table" id="tablaDatos">

                <thead>
                    <tr>
                        <th>Equipo</th>
                        <th>Tipo</th>
                        <th>Técnico responsable</th>
                        <th>Fecha inicio</th>
                        <th>Fecha fin</th>
                        <th>Estado</th>

                        <?php if ($puedeRegistrar): ?>
                            <th>Acción</th>
                        <?php endif; ?>
                    </tr>
                </thead>

                <tbody>

                <?php foreach ($mantenimientos as $m): ?>

                    <tr>
                        <td>
                            <?= h($m['equipo_nombre']) ?><br>
                            <small><?= h($m['equipo_codigo']) ?></small>
                        </td>

                        <td><?= h(ucfirst($m['tipo'])) ?></td>

                        <td>
                            <?= h($m['tecnico_nombre'] ?? 'Sin asignar') ?>
                        </td>

                        <td>
                            <?= h(
                                date(
                                    'd/m/Y H:i',
                                    strtotime($m['fecha_inicio'])
                                )
                            ) ?>
                        </td>

                        <td>
                            <?= $m['fecha_fin']
                                ? h(date(
                                    'd/m/Y H:i',
                                    strtotime($m['fecha_fin'])
                                ))
                                : '—' ?>
                        </td>

                        <td>
                            <span class="status-badge <?= $m['fecha_fin']
                                ? 'status-operativo'
                                : 'status-advertencia' ?>">
                                <?= $m['fecha_fin']
                                    ? 'Finalizado'
                                    : 'Pendiente' ?>
                            </span>
                        </td>

                        <?php if ($puedeRegistrar): ?>
                        <td>

                            <?php
                            $puedeFinalizar = !$m['fecha_fin'] &&
                                (
                                    $esAdministrador ||
                                    (int)$m['tecnico_id'] === $usuarioId
                                );
                            ?>

                            <?php if ($puedeFinalizar): ?>

                                <details>
                                    <summary class="btn btn-primary btn-small">
                                        Finalizar
                                    </summary>

                                    <form
                                        method="POST"
                                        style="margin-top:10px;min-width:220px"
                                    >
                                        <input
                                            type="hidden"
                                            name="csrf_token"
                                            value="<?= h($_SESSION['csrf_token']) ?>"
                                        >

                                        <input
                                            type="hidden"
                                            name="accion"
                                            value="finalizar"
                                        >

                                        <input
                                            type="hidden"
                                            name="id"
                                            value="<?= (int)$m['id'] ?>"
                                        >

                                        <textarea
                                            name="solucion"
                                            required
                                            placeholder="Solución aplicada"
                                            style="width:100%;padding:8px;margin-bottom:6px"
                                        ></textarea>

                                        <button
                                            class="btn btn-primary btn-small"
                                            type="submit"
                                        >
                                            Guardar solución
                                        </button>
                                    </form>
                                </details>

                            <?php elseif ($m['fecha_fin']): ?>

                                <small>
                                    <?= h($m['solucion'] ?? 'Sin detalle') ?>
                                </small>

                            <?php else: ?>

                                <small>Asignado a otro técnico</small>

                            <?php endif; ?>

                        </td>
                        <?php endif; ?>

                    </tr>

                    <tr>
                        <td
                            colspan="<?= $puedeRegistrar ? 7 : 6 ?>"
                            style="padding-top:0;color:#718096"
                        >
                            <?= h($m['descripcion']) ?>
                        </td>
                    </tr>

                <?php endforeach; ?>

                <?php if (!$mantenimientos): ?>
                    <tr>
                        <td
                            colspan="<?= $puedeRegistrar ? 7 : 6 ?>"
                            class="empty-state"
                        >
                            No hay mantenimientos registrados.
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

    const equipo = document.querySelector('[name="equipo_id"]');
    const alerta = document.querySelector('[name="alerta_id"]');
    const busqueda = document.getElementById('buscarTabla');
    const tabla = document.getElementById('tablaDatos');

    if (equipo && alerta) {

        function filtrarAlertas() {
            const equipoId = equipo.value;

            Array.from(alerta.options).forEach(function (opcion) {

                if (!opcion.value) return;

                opcion.hidden = equipoId !== '' &&
                    opcion.dataset.equipo !== equipoId;

                if (opcion.hidden && opcion.selected) {
                    alerta.value = '';
                }
            });
        }

        equipo.addEventListener('change', filtrarAlertas);
        filtrarAlertas();
    }

    if (busqueda && tabla) {
        busqueda.addEventListener('input', function () {

            const texto = this.value.toLowerCase();
            const filas = tabla.querySelectorAll('tbody tr');

            filas.forEach(function (fila) {
                fila.hidden = !fila.textContent
                    .toLowerCase()
                    .includes(texto);
            });
        });
    }

});
</script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
</main>
