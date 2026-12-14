<?php
require_once __DIR__ . '/../../includes/auth.php';
requirePermission('alertas');

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/module_helpers.php';

// Solo el administrador puede generar alertas de prueba
requireRoles(['administrador']);

$tituloPagina = 'Generar alerta de prueba';
$error = '';

// Consultar equipos
$stmtEquipos = $conexion->query("
    SELECT id, codigo, nombre
    FROM equipos
    ORDER BY nombre
");

$equipos = $stmtEquipos->fetchAll();

// Consultar sensores activos
$stmtSensores = $conexion->query("
    SELECT
        id,
        equipo_id,
        codigo,
        tipo,
        unidad,
        umbral
    FROM sensores
    WHERE estado = 1
    ORDER BY codigo
");

$sensores = $stmtSensores->fetchAll();

// Procesar formulario
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    try {

        validarCSRF();

        $equipoId = filter_input(
            INPUT_POST,
            'equipo_id',
            FILTER_VALIDATE_INT
        );

        $sensorId = filter_input(
            INPUT_POST,
            'sensor_id',
            FILTER_VALIDATE_INT
        );

        $valor = filter_input(
            INPUT_POST,
            'valor_detectado',
            FILTER_VALIDATE_FLOAT
        );

        $nivel = $_POST['nivel'] ?? '';

        if (!$equipoId || !$sensorId || $valor === false || $valor === null) {
            throw new InvalidArgumentException(
                'Completa correctamente todos los campos.'
            );
        }

        if (!is_finite((float)$valor) || $valor < 0) {
            throw new InvalidArgumentException(
                'El valor detectado debe ser un número válido y positivo.'
            );
        }

        if (!in_array($nivel, ['advertencia', 'critico'], true)) {
            throw new InvalidArgumentException(
                'Selecciona un nivel de alerta válido.'
            );
        }

        // Verificar equipo y sensor
        $stmt = $conexion->prepare("
            SELECT
                s.id,
                s.equipo_id,
                s.codigo,
                s.tipo,
                s.unidad,
                s.umbral,
                e.nombre AS equipo_nombre
            FROM sensores s
            INNER JOIN equipos e ON e.id = s.equipo_id
            WHERE s.id = ?
              AND s.equipo_id = ?
              AND s.estado = 1
        ");

        $stmt->execute([$sensorId, $equipoId]);

        $sensor = $stmt->fetch();

        if (!$sensor) {
            throw new InvalidArgumentException(
                'El sensor no pertenece al equipo seleccionado o está inactivo.'
            );
        }

        // El valor de prueba debe superar el umbral
        if ((float)$valor <= (float)$sensor['umbral']) {
            throw new InvalidArgumentException(
                'El valor detectado debe superar el umbral del sensor (' .
                $sensor['umbral'] . ' ' . $sensor['unidad'] . ').'
            );
        }

        $descripcion =
            'Alerta de prueba generada por el administrador. ' .
            'Equipo: ' . $sensor['equipo_nombre'] . '. ' .
            'Sensor: ' . $sensor['codigo'] . '. ' .
            'Valor registrado: ' . $valor . ' ' . $sensor['unidad'] . '.';

        // Registrar alerta
        $stmt = $conexion->prepare("
            INSERT INTO alertas (
                equipo_id,
                sensor_id,
                valor_detectado,
                umbral,
                nivel,
                descripcion,
                estado,
                fecha_creacion
            )
            VALUES (?, ?, ?, ?, ?, ?, 'abierta', NOW())
        ");

        $stmt->execute([
            $equipoId,
            $sensorId,
            $valor,
            $sensor['umbral'],
            $nivel,
            $descripcion
        ]);

        mensaje(
            'success',
            'La alerta de prueba se generó correctamente.'
        );

        header('Location: index.php');
        exit;

    } catch (Throwable $e) {

        error_log($e->getMessage());

        $error = (
            $e instanceof InvalidArgumentException ||
            $e instanceof RuntimeException
        )
            ? $e->getMessage()
            : 'Ocurrió un error al generar la alerta.';
    }
}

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
                <h1>Generar alerta de prueba</h1>
                <p>Simulación de eventos anormales detectados por sensores IoT</p>
            </div>

        </div>

    </header>

    <div class="module-container">

        <section class="module-card">

            <div class="module-title">
                <div>
                    <h2>Datos de la alerta</h2>
                    <p>Ingresa los datos para registrar una alerta simulada.</p>
                </div>
            </div>

            <div style="padding:20px;">

                <?php if ($error): ?>

                    <div class="alert alert-danger">
                        <?= h($error) ?>
                    </div>

                <?php endif; ?>

                <form method="POST">

                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?= h($_SESSION['csrf_token']) ?>"
                    >

                    <div class="form-group">

                        <label for="equipo_id">Equipo</label>

                        <select
                            name="equipo_id"
                            id="equipo_id"
                            class="search-box"
                            required
                        >

                            <option value="">Seleccionar equipo</option>

                            <?php foreach ($equipos as $equipo): ?>

                                <option
                                    value="<?= (int)$equipo['id'] ?>"
                                    <?= (string)($_POST['equipo_id'] ?? '') === (string)$equipo['id'] ? 'selected' : '' ?>
                                >
                                    <?= h(
                                        $equipo['codigo'] . ' - ' .
                                        $equipo['nombre']
                                    ) ?>
                                </option>

                            <?php endforeach; ?>

                        </select>

                    </div>

                    <div class="form-group">

                        <label for="sensor_id">Sensor</label>

                        <select
                            name="sensor_id"
                            id="sensor_id"
                            class="search-box"
                            required
                        >

                            <option value="">Seleccionar sensor</option>

                            <?php foreach ($sensores as $sensor): ?>

                                <option
                                    value="<?= (int)$sensor['id'] ?>"
                                    data-equipo="<?= (int)$sensor['equipo_id'] ?>"
                                    data-umbral="<?= h($sensor['umbral']) ?>"
                                    data-unidad="<?= h($sensor['unidad']) ?>"
                                    <?= (string)($_POST['sensor_id'] ?? '') === (string)$sensor['id'] ? 'selected' : '' ?>
                                >

                                    <?= h(
                                        $sensor['codigo'] . ' - ' .
                                        ucfirst($sensor['tipo']) . ' (' .
                                        $sensor['umbral'] . ' ' .
                                        $sensor['unidad'] . ')'
                                    ) ?>

                                </option>

                            <?php endforeach; ?>

                        </select>

                    </div>

                    <div class="form-group">

                        <label for="valor_detectado">
                            Valor detectado de prueba
                        </label>

                        <input
                            type="number"
                            name="valor_detectado"
                            id="valor_detectado"
                            class="search-box"
                            step="0.01"
                            min="0"
                            value="<?= h($_POST['valor_detectado'] ?? '') ?>"
                            placeholder="Ejemplo: 95"
                            required
                        >

                        <small id="ayuda_umbral">
                            Selecciona un sensor para consultar su umbral.
                        </small>

                    </div>

                    <div class="form-group">

                        <label for="nivel">Nivel de alerta</label>

                        <select
                            name="nivel"
                            id="nivel"
                            class="search-box"
                            required
                        >

                            <option value="">Seleccionar nivel</option>

                            <option
                                value="advertencia"
                                <?= ($_POST['nivel'] ?? '') === 'advertencia' ? 'selected' : '' ?>
                            >
                                Advertencia
                            </option>

                            <option
                                value="critico"
                                <?= ($_POST['nivel'] ?? '') === 'critico' ? 'selected' : '' ?>
                            >
                                Crítico
                            </option>

                        </select>

                    </div>

                    <div style="display:flex;gap:10px;margin-top:20px;flex-wrap:wrap;">

                        <button type="submit" class="btn btn-primary">
                            <i class="fa-solid fa-bell"></i>
                            Generar alerta
                        </button>

                        <a href="index.php" class="btn btn-secondary">
                            Cancelar
                        </a>

                    </div>

                </form>

            </div>

        </section>

    </div>

</main>

<script>
const equipoSelect = document.getElementById('equipo_id');
const sensorSelect = document.getElementById('sensor_id');
const valorInput = document.getElementById('valor_detectado');
const ayudaUmbral = document.getElementById('ayuda_umbral');

function filtrarSensores() {

    const equipoSeleccionado = equipoSelect.value;

    Array.from(sensorSelect.options).forEach(option => {

        if (option.value === '') {
            option.hidden = false;
            return;
        }

        option.hidden =
            option.dataset.equipo !== equipoSeleccionado;

    });

    const sensorSeleccionado = sensorSelect.selectedOptions[0];

    if (
        sensorSeleccionado &&
        sensorSeleccionado.value &&
        sensorSeleccionado.dataset.equipo !== equipoSeleccionado
    ) {
        sensorSelect.value = '';
    }

    actualizarUmbral();
}

function actualizarUmbral() {

    const sensor = sensorSelect.selectedOptions[0];

    if (sensor && sensor.value) {

        const umbral = sensor.dataset.umbral;
        const unidad = sensor.dataset.unidad;

        ayudaUmbral.textContent =
            `Umbral configurado: ${umbral} ${unidad}. El valor debe superarlo.`;

        valorInput.min = umbral;

    } else {

        ayudaUmbral.textContent =
            'Selecciona un sensor para consultar su umbral.';

        valorInput.min = '0';
    }
}

equipoSelect.addEventListener('change', filtrarSensores);
sensorSelect.addEventListener('change', actualizarUmbral);

filtrarSensores();
</script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>