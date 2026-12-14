<?php
require_once __DIR__ . '/../../includes/auth.php';
requirePermission('sensores');

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/module_helpers.php';

$tituloPagina = 'Gestión de sensores';
$puedeModificar = ($_SESSION['usuario_rol'] ?? '') === 'administrador';
$edicion = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validarCSRF();
    requireRoles(['administrador']);

    try {
        $accion = $_POST['accion'] ?? '';

        if ($accion === 'guardar') {
            $id = !empty($_POST['id']) ? validarId($_POST['id']) : null;
            $equipoId = validarId($_POST['equipo_id'] ?? null);

            $codigo = trim($_POST['codigo'] ?? '');
            $tipo = $_POST['tipo'] ?? '';
            $unidad = trim($_POST['unidad'] ?? '');
            $umbral = filter_var($_POST['umbral'] ?? null, FILTER_VALIDATE_FLOAT);
            $persistencia = filter_var($_POST['persistencia'] ?? null, FILTER_VALIDATE_INT);

            if (
                $codigo === '' ||
                $unidad === '' ||
                $umbral === false ||
                $persistencia === false ||
                $persistencia < 1
            ) {
                throw new InvalidArgumentException('Verifica los datos del sensor.');
            }

            if (!in_array($tipo, ['temperatura', 'vibracion', 'corriente'], true)) {
                throw new InvalidArgumentException('Tipo de sensor no válido.');
            }

            $stmt = $conexion->prepare("SELECT id FROM equipos WHERE id = ?");
            $stmt->execute([$equipoId]);

            if (!$stmt->fetch()) {
                throw new InvalidArgumentException('El equipo seleccionado no existe.');
            }

            if ($id) {
                $stmt = $conexion->prepare("
                    UPDATE sensores
                    SET equipo_id = ?, codigo = ?, tipo = ?,
                        unidad = ?, umbral = ?, persistencia = ?
                    WHERE id = ?
                ");

                $stmt->execute([
                    $equipoId,
                    $codigo,
                    $tipo,
                    $unidad,
                    $umbral,
                    $persistencia,
                    $id
                ]);

                mensaje('success', 'Sensor actualizado correctamente.');

            } else {
                $stmt = $conexion->prepare("
                    INSERT INTO sensores
                    (equipo_id, codigo, tipo, unidad, umbral, persistencia)
                    VALUES (?, ?, ?, ?, ?, ?)
                ");

                $stmt->execute([
                    $equipoId,
                    $codigo,
                    $tipo,
                    $unidad,
                    $umbral,
                    $persistencia
                ]);

                mensaje('success', 'Sensor registrado correctamente.');
            }

        } elseif ($accion === 'eliminar') {
            $id = validarId($_POST['id'] ?? null);

            $stmt = $conexion->prepare("DELETE FROM sensores WHERE id = ?");
            $stmt->execute([$id]);

            mensaje('success', 'Sensor eliminado correctamente.');
        }

    } catch (PDOException $e) {
        error_log($e->getMessage());
        mensaje(
            'error',
            'No se pudo procesar el sensor. Comprueba si tiene alertas relacionadas o si el código está repetido.'
        );

    } catch (Throwable $e) {
        mensaje('error', $e->getMessage());
    }

    volverA('/modules/sensores/index.php');
}

if (isset($_GET['editar'])) {
    if (!$puedeModificar) {
        http_response_code(403);
        exit('No tienes permiso para editar sensores.');
    }

    $id = validarId($_GET['editar']);

    $stmt = $conexion->prepare("SELECT * FROM sensores WHERE id = ?");
    $stmt->execute([$id]);

    $edicion = $stmt->fetch();

    if (!$edicion) {
        mensaje('error', 'Sensor no encontrado.');
        volverA('/modules/sensores/index.php');
    }
}

$equipos = $conexion->query("
    SELECT id, codigo, nombre
    FROM equipos
    ORDER BY nombre
")->fetchAll();

$sensores = $conexion->query("
    SELECT s.*, e.codigo AS equipo_codigo, e.nombre AS equipo_nombre
    FROM sensores s
    INNER JOIN equipos e ON e.id = s.equipo_id
    ORDER BY s.id DESC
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
            <h1>Gestión de sensores IoT</h1>
            <p>Configuración y asignación de sensores industriales</p>
        </div>
    </div>
</header>

<div class="module-container">

    <?php mostrarMensaje(); ?>

    <?php if ($puedeModificar): ?>

    <section class="module-card">

        <h3><?= $edicion ? 'Editar sensor' : 'Registrar sensor' ?></h3>

        <form method="POST" class="module-form">

            <input type="hidden" name="csrf_token"
                   value="<?= h($_SESSION['csrf_token']) ?>">

            <input type="hidden" name="accion" value="guardar">

            <input type="hidden" name="id"
                   value="<?= h($edicion['id'] ?? '') ?>">

            <div class="form-group">
                <label>Equipo asociado *</label>

                <select name="equipo_id" required>
                    <option value="">Seleccionar equipo</option>

                    <?php foreach ($equipos as $equipo): ?>
                        <option value="<?= (int)$equipo['id'] ?>"
                            <?= (int)($edicion['equipo_id'] ?? 0) === (int)$equipo['id'] ? 'selected' : '' ?>>

                            <?= h($equipo['codigo'] . ' - ' . $equipo['nombre']) ?>

                        </option>
                    <?php endforeach; ?>

                </select>
            </div>

            <div class="form-group">
                <label>Código *</label>

                <input
                    name="codigo"
                    required
                    maxlength="50"
                    value="<?= h($edicion['codigo'] ?? '') ?>"
                    placeholder="Ej. TEMP-003"
                >
            </div>

            <div class="form-group">
                <label>Tipo de sensor *</label>

                <select name="tipo" required>

                    <?php foreach ([
                        'temperatura' => 'Temperatura',
                        'vibracion' => 'Vibración',
                        'corriente' => 'Corriente'
                    ] as $valor => $nombre): ?>

                        <option value="<?= h($valor) ?>"
                            <?= ($edicion['tipo'] ?? '') === $valor ? 'selected' : '' ?>>

                            <?= h($nombre) ?>

                        </option>

                    <?php endforeach; ?>

                </select>
            </div>

            <div class="form-group">
                <label>Unidad de medición *</label>

                <input
                    name="unidad"
                    required
                    value="<?= h($edicion['unidad'] ?? '') ?>"
                    placeholder="Ej. °C, mm/s, A"
                >
            </div>

            <div class="form-group">
                <label>Umbral máximo *</label>

                <input
                    type="number"
                    step="0.01"
                    name="umbral"
                    required
                    value="<?= h($edicion['umbral'] ?? '') ?>"
                >
            </div>

            <div class="form-group">
                <label>Persistencia (lecturas consecutivas) *</label>

                <input
                    type="number"
                    min="1"
                    name="persistencia"
                    required
                    value="<?= h($edicion['persistencia'] ?? 3) ?>"
                >
            </div>

            <div class="form-actions">

                <?php if ($edicion): ?>

                    <a class="btn btn-secondary"
                       href="/modules/sensores/index.php">
                        Cancelar
                    </a>

                <?php endif; ?>

                <button class="btn btn-primary" type="submit">
                    <i class="fa-solid fa-floppy-disk"></i>
                    Guardar sensor
                </button>

            </div>

        </form>

    </section>

    <?php endif; ?>

    <section class="module-card">

        <div class="module-title">

            <div>
                <h2>Sensores registrados</h2>
                <p>Total: <?= count($sensores) ?> sensores</p>
            </div>

            <div style="display:flex;align-items:center;gap:12px;flex-wrap:wrap;">

                <input
                    class="search-box"
                    id="buscarTabla"
                    placeholder="Buscar sensor..."
                >

                <a href="telemetria.php" class="btn btn-primary">
                    <i class="fa-solid fa-chart-line"></i>
                    Monitoreo en tiempo real
                </a>

            </div>

        </div>

        <div class="table-scroll">

            <table class="module-table" id="tablaDatos">

                <thead>
                    <tr>
                        <th>Código</th>
                        <th>Equipo</th>
                        <th>Tipo</th>
                        <th>Umbral</th>
                        <th>Persistencia</th>

                        <?php if ($puedeModificar): ?>
                            <th>Acciones</th>
                        <?php endif; ?>

                    </tr>
                </thead>

                <tbody>

                <?php foreach ($sensores as $sensor): ?>

                    <tr>

                        <td><?= h($sensor['codigo']) ?></td>

                        <td><?= h($sensor['equipo_nombre']) ?></td>

                        <td><?= h(ucfirst($sensor['tipo'])) ?></td>

                        <td>
                            <?= h($sensor['umbral'] . ' ' . $sensor['unidad']) ?>
                        </td>

                        <td>
                            <?= (int)$sensor['persistencia'] ?> lecturas
                        </td>

                        <?php if ($puedeModificar): ?>

                        <td>

                            <div class="action-group">

                                <a
                                    class="btn btn-warning btn-small"
                                    href="?editar=<?= (int)$sensor['id'] ?>"
                                    title="Editar sensor"
                                >
                                    <i class="fa-solid fa-pen"></i>
                                </a>

                                <form
                                    method="POST"
                                    onsubmit="return confirm('¿Eliminar este sensor?');"
                                >

                                    <input
                                        type="hidden"
                                        name="csrf_token"
                                        value="<?= h($_SESSION['csrf_token']) ?>"
                                    >

                                    <input
                                        type="hidden"
                                        name="accion"
                                        value="eliminar"
                                    >

                                    <input
                                        type="hidden"
                                        name="id"
                                        value="<?= (int)$sensor['id'] ?>"
                                    >

                                    <button
                                        class="btn btn-danger btn-small"
                                        type="submit"
                                        title="Eliminar sensor"
                                    >
                                        <i class="fa-solid fa-trash"></i>
                                    </button>

                                </form>

                            </div>

                        </td>

                        <?php endif; ?>

                    </tr>

                <?php endforeach; ?>

                <?php if (!$sensores): ?>

                    <tr>
                        <td colspan="<?= $puedeModificar ? 6 : 5 ?>" class="empty-state">
                            No hay sensores registrados.
                        </td>
                    </tr>

                <?php endif; ?>

                </tbody>

            </table>

        </div>

    </section>

</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
</main>
</div>
</body>
</html>
