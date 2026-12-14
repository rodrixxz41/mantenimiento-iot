<?php
require_once __DIR__ . '/../../includes/auth.php';
requirePermission('equipos');

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/module_helpers.php';

$tituloPagina = 'Gestión de equipos';

$puedeModificar = ($_SESSION['usuario_rol'] ?? '') === 'administrador';
$edicion = null;

// Procesar formularios
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validarCSRF();

    requireRoles(['administrador']);

    try {
        $accion = $_POST['accion'] ?? '';

        if ($accion === 'guardar') {
            $id = !empty($_POST['id']) ? validarId($_POST['id']) : null;

            $codigo = trim($_POST['codigo'] ?? '');
            $nombre = trim($_POST['nombre'] ?? '');
            $ubicacion = trim($_POST['ubicacion'] ?? '');
            $descripcion = trim($_POST['descripcion'] ?? '');
            $estado = $_POST['estado'] ?? '';

            $estadosValidos = [
                'operativo', 'advertencia', 'critico', 'mantenimiento'
            ];

            if ($codigo === '' || $nombre === '' || $ubicacion === '') {
                throw new InvalidArgumentException('Completa los campos obligatorios.');
            }

            if (!in_array($estado, $estadosValidos, true)) {
                throw new InvalidArgumentException('Estado no válido.');
            }

            if ($id) {
                $sql = "UPDATE equipos
                        SET codigo = ?, nombre = ?, ubicacion = ?,
                            descripcion = ?, estado = ?
                        WHERE id = ?";

                $stmt = $conexion->prepare($sql);
                $stmt->execute([
                    $codigo, $nombre, $ubicacion,
                    $descripcion, $estado, $id
                ]);

                mensaje('success', 'Equipo actualizado correctamente.');
            } else {
                $sql = "INSERT INTO equipos
                        (codigo, nombre, ubicacion, descripcion, estado)
                        VALUES (?, ?, ?, ?, ?)";

                $stmt = $conexion->prepare($sql);
                $stmt->execute([
                    $codigo, $nombre, $ubicacion,
                    $descripcion, $estado
                ]);

                mensaje('success', 'Equipo registrado correctamente.');
            }

        } elseif ($accion === 'eliminar') {
            $id = validarId($_POST['id'] ?? null);

            $stmt = $conexion->prepare("DELETE FROM equipos WHERE id = ?");
            $stmt->execute([$id]);

            mensaje('success', 'Equipo eliminado correctamente.');
        }

    } catch (PDOException $e) {
        error_log($e->getMessage());

        if ($e->getCode() === '23000') {
            mensaje('error', 'No se pudo guardar o eliminar. Verifica que el código no esté repetido y que el equipo no tenga registros relacionados.');
        } else {
            mensaje('error', 'Ocurrió un error al procesar el equipo.');
        }

    } catch (Throwable $e) {
        mensaje('error', $e->getMessage());
    }

    volverA('/modules/equipos/index.php');
}

// Consultar equipo para editar
if (isset($_GET['editar'])) {
    $id = validarId($_GET['editar']);

    $stmt = $conexion->prepare("SELECT * FROM equipos WHERE id = ?");
    $stmt->execute([$id]);
    $edicion = $stmt->fetch();

    if (!$edicion) {
        mensaje('error', 'El equipo solicitado no existe.');
        volverA('/modules/equipos/index.php');
    }

    if (!$puedeModificar) {
        http_response_code(403);
        exit('No tienes permiso para editar equipos.');
    }
}

// Listar equipos
$equipos = $conexion->query("
    SELECT * FROM equipos
    ORDER BY id DESC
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
            <h1>Gestión de equipos</h1>
            <p>Registro y control de máquinas industriales</p>
        </div>
    </div>
</header>

<div class="module-container">

    <?php mostrarMensaje(); ?>

    <?php if ($puedeModificar): ?>
    <section class="module-card">
        <h3>
            <?= $edicion ? 'Editar equipo' : 'Registrar nuevo equipo' ?>
        </h3>

        <form method="POST" class="module-form">
            <input type="hidden" name="csrf_token"
                   value="<?= h($_SESSION['csrf_token']) ?>">
            <input type="hidden" name="accion" value="guardar">
            <input type="hidden" name="id"
                   value="<?= h($edicion['id'] ?? '') ?>">

            <div class="form-group">
                <label>Código *</label>
                <input name="codigo" required maxlength="50"
                       value="<?= h($edicion['codigo'] ?? '') ?>"
                       placeholder="Ej. EQ-004">
            </div>

            <div class="form-group">
                <label>Nombre del equipo *</label>
                <input name="nombre" required maxlength="150"
                       value="<?= h($edicion['nombre'] ?? '') ?>"
                       placeholder="Nombre de la máquina">
            </div>

            <div class="form-group">
                <label>Ubicación *</label>
                <input name="ubicacion" required maxlength="150"
                       value="<?= h($edicion['ubicacion'] ?? '') ?>"
                       placeholder="Ej. Planta A">
            </div>

            <div class="form-group">
                <label>Estado</label>
                <select name="estado" required>
                    <?php
                    $estados = [
                        'operativo' => 'Operativo',
                        'advertencia' => 'Advertencia',
                        'critico' => 'Crítico',
                        'mantenimiento' => 'Mantenimiento'
                    ];
                    $estadoActual = $edicion['estado'] ?? 'operativo';
                    foreach ($estados as $valor => $texto):
                    ?>
                        <option value="<?= h($valor) ?>"
                            <?= $estadoActual === $valor ? 'selected' : '' ?>>
                            <?= h($texto) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group full">
                <label>Descripción</label>
                <textarea name="descripcion"
                          placeholder="Características del equipo"><?= h($edicion['descripcion'] ?? '') ?></textarea>
            </div>

            <div class="form-actions">
                <?php if ($edicion): ?>
                    <a class="btn btn-secondary"
                       href="/modules/equipos/index.php">
                        Cancelar
                    </a>
                <?php endif; ?>

                <button class="btn btn-primary" type="submit">
                    <i class="fa-solid fa-floppy-disk"></i>
                    <?= $edicion ? 'Actualizar equipo' : 'Guardar equipo' ?>
                </button>
            </div>
        </form>
    </section>
    <?php endif; ?>

    <section class="module-card">
        <div class="module-title">
            <div>
                <h2>Equipos registrados</h2>
                <p>Total: <?= count($equipos) ?> equipos</p>
            </div>
            <input class="search-box" id="buscarTabla"
                   placeholder="Buscar equipo...">
        </div>

        <div class="table-scroll">
            <table class="module-table" id="tablaDatos">
                <thead>
                    <tr>
                        <th>Código</th>
                        <th>Nombre</th>
                        <th>Ubicación</th>
                        <th>Estado</th>
                        <?php if ($puedeModificar): ?><th>Acciones</th><?php endif; ?>
                    </tr>
                </thead>

                <tbody>
                <?php foreach ($equipos as $equipo): ?>
                    <tr>
                        <td><?= h($equipo['codigo']) ?></td>
                        <td><?= h($equipo['nombre']) ?></td>
                        <td><?= h($equipo['ubicacion']) ?></td>
                        <td>
                            <span class="status-badge status-<?= h($equipo['estado']) ?>">
                                <?= h(ucfirst($equipo['estado'])) ?>
                            </span>
                        </td>

                        <?php if ($puedeModificar): ?>
                        <td>
                            <div class="action-group">
                                <a class="btn btn-warning btn-small"
                                   href="?editar=<?= (int)$equipo['id'] ?>">
                                    <i class="fa-solid fa-pen"></i>
                                </a>

                                <form method="POST"
                                      onsubmit="return confirm('¿Deseas eliminar este equipo?');">
                                    <input type="hidden" name="csrf_token"
                                           value="<?= h($_SESSION['csrf_token']) ?>">
                                    <input type="hidden" name="accion"
                                           value="eliminar">
                                    <input type="hidden" name="id"
                                           value="<?= (int)$equipo['id'] ?>">

                                    <button class="btn btn-danger btn-small"
                                            type="submit">
                                        <i class="fa-solid fa-trash"></i>
                                    </button>
                                </form>
                            </div>
                        </td>
                        <?php endif; ?>
                    </tr>
                <?php endforeach; ?>

                <?php if (!$equipos): ?>
                    <tr>
                        <td colspan="<?= $puedeModificar ? 5 : 4 ?>"
                            class="empty-state">
                            No hay equipos registrados.
                        </td>
                    </tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>

</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>