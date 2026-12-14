<?php
$rolActual = $_SESSION['usuario_rol'] ?? '';

$nombreRol = [
    'administrador' => 'Administrador',
    'supervisor' => 'Supervisor',
    'tecnico' => 'Técnico',
    'operador' => 'Operador'
];

$rolMostrar = $nombreRol[$rolActual] ?? 'Usuario';
?>

<aside class="sidebar" id="sidebar">
    <div class="sidebar-brand">
        <div class="brand-icon">
            <i class="fa-solid fa-gears"></i>
        </div>
        <div>
            <h2>INDUSTRIAL</h2>
            <span>Maintenance System</span>
        </div>
    </div>

    <div class="sidebar-user">
        <div class="user-avatar">
            <?= strtoupper(substr($_SESSION['usuario_nombre'] ?? 'U', 0, 1)) ?>
        </div>
        <div class="user-details">
            <strong>
                <?= htmlspecialchars($_SESSION['usuario_nombre'] ?? 'Usuario') ?>
            </strong>
            <span><?= htmlspecialchars($rolMostrar) ?></span>
        </div>
    </div>

    <nav class="sidebar-nav">
        <span class="nav-section">MENÚ PRINCIPAL</span>

        <?php if (canAccess('dashboard')): ?>
            <a href="/dashboard.php"
               class="nav-link active">
                <i class="fa-solid fa-chart-pie"></i>
                <span>Dashboard</span>
            </a>
        <?php endif; ?>

        <?php if (canAccess('equipos')): ?>
            <a href="/mantenimiento_iot_publicacion/modules/equipos/index.php"
               class="nav-link">
                <i class="fa-solid fa-industry"></i>
                <span>Equipos</span>
            </a>
        <?php endif; ?>

        <?php if (canAccess('sensores')): ?>
            <a href="/mantenimiento_iot_publicacion/modules/sensores/index.php"
               class="nav-link">
                <i class="fa-solid fa-microchip"></i>
                <span>Sensores IoT</span>
            </a>
        <?php endif; ?>

        <?php if (canAccess('alertas')): ?>
            <a href="/mantenimiento_iot_publicacion/modules/alertas/index.php"
               class="nav-link">
                <i class="fa-solid fa-triangle-exclamation"></i>
                <span>Alertas</span>
            </a>
        <?php endif; ?>

        <?php if (canAccess('mantenimiento')): ?>
            <a href="/mantenimiento_iot_publicacion/modules/mantenimiento/index.php"
               class="nav-link">
                <i class="fa-solid fa-screwdriver-wrench"></i>
                <span>Mantenimientos</span>
            </a>
        <?php endif; ?>

        <span class="nav-section">ANÁLISIS Y CONTROL</span>

        <?php if (canAccess('historiales')): ?>
            <a href="/mantenimiento_iot_publicacion/modules/historiales/index.php"
               class="nav-link">
                <i class="fa-solid fa-clock-rotate-left"></i>
                <span>Historiales</span>
            </a>
        <?php endif; ?>

        <?php if (canAccess('indicadores')): ?>
            <a href="/mantenimiento_iot_publicacion/modules/indicadores/index.php"
               class="nav-link">
                <i class="fa-solid fa-chart-line"></i>
                <span>Indicadores</span>
            </a>
        <?php endif; ?>

        <?php if (canAccess('usuarios')): ?>
            <span class="nav-section">ADMINISTRACIÓN</span>

            <a href="/mantenimiento_iot_publicacion/admin/usuarios.php"
               class="nav-link">
                <i class="fa-solid fa-users"></i>
                <span>Usuarios</span>
            </a>
        <?php endif; ?>
    </nav>

    <div class="sidebar-bottom">
        <div class="system-status">
            <span class="status-dot"></span>
            <div>
                <strong>Sistema activo</strong>
                <small>Panel de mantenimiento</small>
            </div>
        </div>
    </div>
</aside>