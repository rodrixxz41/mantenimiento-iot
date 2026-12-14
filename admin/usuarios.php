<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

requirePermission('usuarios');

$mensaje = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $token = $_POST['csrf_token'] ?? '';

    if (!hash_equals($_SESSION['csrf_token'], $token)) {

        $mensaje = 'Solicitud no válida.';

    } else {

        $nombre = trim($_POST['nombre'] ?? '');
        $correo = trim($_POST['correo'] ?? '');
        $password = $_POST['password'] ?? '';
        $rol = $_POST['rol'] ?? '';

        $rolesValidos = [
            'administrador',
            'supervisor',
            'tecnico',
            'operador'
        ];

        if (
            $nombre === '' ||
            !filter_var($correo, FILTER_VALIDATE_EMAIL) ||
            strlen($password) < 12 ||
            !in_array($rol, $rolesValidos, true)
        ) {

            $mensaje = 'Verifica los datos ingresados. La contraseña debe tener al menos 12 caracteres.';

        } else {

            try {

                $hash = password_hash(
                    $password,
                    PASSWORD_DEFAULT
                );

                $sql = "INSERT INTO usuarios
                        (nombre, correo, password, rol, estado)
                        VALUES
                        (:nombre, :correo, :password, :rol, 1)";

                $stmt = $conexion->prepare($sql);

                $stmt->execute([
                    ':nombre' => $nombre,
                    ':correo' => $correo,
                    ':password' => $hash,
                    ':rol' => $rol
                ]);

                $mensaje = 'Usuario registrado correctamente.';

            } catch (PDOException $e) {

                $mensaje = 'No se pudo registrar. El correo podría estar registrado.';

            }
        }
    }
}

$usuarios = $conexion->query(
    "SELECT id, nombre, correo, rol, estado, creado_en
     FROM usuarios
     ORDER BY id DESC"
)->fetchAll();

function e($valor) {
    return htmlspecialchars((string)$valor, ENT_QUOTES, 'UTF-8');
}

?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Usuarios | PredictiveIoT</title>

    <link rel="stylesheet" href="../assets/css/estilos.css">

    <style>
        .user-form {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 15px;
            margin-top: 20px;
        }

        .user-form label {
            display: block;
            font-size: 13px;
            font-weight: 600;
            margin-bottom: 7px;
        }

        .user-form input,
        .user-form select {
            width: 100%;
            padding: 12px;
            border: 1px solid #dce3eb;
            border-radius: 7px;
        }

        .user-form button {
            padding: 12px;
            background: #117e83;
            color: white;
            border: none;
            border-radius: 7px;
            cursor: pointer;
        }

        .form-full {
            grid-column: 1 / -1;
        }

        .message {
            margin: 15px 0;
            padding: 12px;
            background: #e7f7ef;
            color: #20734e;
            border-radius: 7px;
        }

        @media(max-width:600px) {
            .user-form {
                grid-template-columns: 1fr;
            }

            .form-full {
                grid-column: auto;
            }
        }
    </style>
</head>

<body>

<main class="main-content">

    <header class="topbar">
        <div>
            <h2>Administración de usuarios</h2>
            <p>Registro y control de accesos del personal.</p>
        </div>

        <a href="../dashboard.php">Volver al dashboard</a>
    </header>

    <section class="content-card">

        <h3>Registrar nuevo usuario</h3>

        <?php if ($mensaje): ?>
            <div class="message"><?= e($mensaje) ?></div>
        <?php endif; ?>

        <form method="POST" class="user-form">

            <input type="hidden" name="csrf_token"
                value="<?= e($_SESSION['csrf_token']) ?>">

            <div>
                <label>Nombre completo</label>
                <input type="text" name="nombre" required>
            </div>

            <div>
                <label>Correo electrónico</label>
                <input type="email" name="correo" required>
            </div>

            <div>
                <label>Contraseña</label>
                <input type="password" name="password"
                    minlength="12" required>
            </div>

            <div>
                <label>Rol del usuario</label>

                <select name="rol" required>
                    <option value="">Seleccionar rol</option>
                    <option value="administrador">Administrador</option>
                    <option value="supervisor">Supervisor</option>
                    <option value="tecnico">Técnico</option>
                    <option value="operador">Operador</option>
                </select>
            </div>

            <div class="form-full">
                <button type="submit">
                    Registrar usuario
                </button>
            </div>

        </form>

    </section>

    <section class="content-card" style="margin-top:25px">

        <div class="section-heading">
            <h3>Usuarios registrados</h3>
            <span>Total: <?= count($usuarios) ?></span>
        </div>

        <div class="table-container">

            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Nombre</th>
                        <th>Correo</th>
                        <th>Rol</th>
                        <th>Estado</th>
                    </tr>
                </thead>

                <tbody>

                    <?php foreach ($usuarios as $usuario): ?>

                        <tr>
                            <td><?= (int)$usuario['id'] ?></td>
                            <td><?= e($usuario['nombre']) ?></td>
                            <td><?= e($usuario['correo']) ?></td>
                            <td><?= e(ucfirst($usuario['rol'])) ?></td>
                            <td>
                                <?= $usuario['estado'] ? 'Activo' : 'Inactivo' ?>
                            </td>
                        </tr>

                    <?php endforeach; ?>

                </tbody>
            </table>

        </div>

    </section>

</main>

</body>
</html>