<?php
$currentUser = Auth::user();
$flashMessages = Security::consumeFlashes();
$activeController = isset($_GET['controller']) && is_string($_GET['controller'])
    ? trim($_GET['controller'])
    : ($currentUser !== null ? 'member' : 'auth');
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="color-scheme" content="dark">
    <title>GYM MVC — Sistema de Gestión de Gimnasio</title>
    <link rel="stylesheet" href="/assets/css/style.css?v=3">
</head>
<body>
    <header class="header">
        <div class="container">
            <a href="/index.php" class="brand" aria-label="Inicio — GYM MVC">
                <svg class="brand-mark" width="40" height="40" viewBox="0 0 48 48" aria-hidden="true" focusable="false">
                    <circle cx="24" cy="24" r="20" fill="#0c0f14" stroke="#facc15" stroke-width="5"></circle>
                    <path d="M31 19.5A9 9 0 1 0 33 25h-8.5" fill="none" stroke="#f8fafc" stroke-width="4" stroke-linecap="round" stroke-linejoin="round"></path>
                </svg>
                <span class="brand-text">
                    <span class="logo">GYM STUDIO</span>
                    <span class="brand-sub">Gestión Integral MVC</span>
                </span>
            </a>

            <?php if ($currentUser !== null): ?>
                <nav class="nav" aria-label="Navegación principal">
                    <?php
                    $navItems = [
                        ['controller' => 'member', 'label' => 'Miembros'],
                        ['controller' => 'class', 'label' => 'Clases'],
                        ['controller' => 'instructor', 'label' => 'Instructores'],
                        ['controller' => 'payment', 'label' => 'Pagos'],
                        ['controller' => 'service', 'label' => 'Servicios'],
                        ['controller' => 'locker', 'label' => 'Casilleros'],
                        ['controller' => 'routine', 'label' => 'Rutinas'],
                        ['controller' => 'diet', 'label' => 'Dietas'],
                        ['controller' => 'access', 'label' => 'Accesos'],
                        ['controller' => 'product', 'label' => 'Productos'],
                        ['controller' => 'user', 'label' => 'Usuarios'],
                    ];
                    ?>
                    <?php foreach ($navItems as $item): ?>
                        <?php if (Auth::can($item['controller'], 'index')): ?>
                            <a href="/index.php?controller=<?php echo Security::e($item['controller']); ?>&amp;action=index"
                               class="nav-link"
                               <?php echo $activeController === $item['controller'] ? 'aria-current="page"' : ''; ?>>
                                <?php echo Security::e($item['label']); ?>
                            </a>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </nav>
                <div class="user-bar">
                    <span class="user-badge">
                        <span><?php echo Security::e($currentUser['full_name']); ?></span>
                        <span class="user-role-tag">
                            <?php echo Security::e(Permissions::roleLabel($currentUser['role'])); ?>
                        </span>
                    </span>
                    <form method="POST" action="/index.php?controller=auth&amp;action=logout" class="inline-form">
                        <?php echo Security::csrfField(); ?>
                        <button type="submit" class="btn btn-sm btn-secondary">Salir</button>
                    </form>
                </div>
            <?php endif; ?>
        </div>
        <div class="header-accent-bar" aria-hidden="true"></div>
    </header>

    <main class="main container">
        <?php foreach ($flashMessages as $flash): ?>
            <?php
            $alertClass = 'alert-info';
            if ($flash['type'] === 'success') {
                $alertClass = 'alert-success';
            } elseif ($flash['type'] === 'error') {
                $alertClass = 'alert-error';
            } elseif ($flash['type'] === 'warning') {
                $alertClass = 'alert-warning';
            }
            ?>
            <div class="alert <?php echo Security::e($alertClass); ?>" role="status" aria-live="polite">
                <?php echo Security::e($flash['message']); ?>
            </div>
        <?php endforeach; ?>
