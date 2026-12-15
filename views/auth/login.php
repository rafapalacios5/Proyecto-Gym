<?php
require __DIR__ . '/../layouts/header.php';
?>

<section class="auth-hero" aria-labelledby="login-heading">
    <div class="auth-showcase">
        <span class="auth-eyebrow">Plataforma Operativa &middot; Dos Nodos</span>
        <div class="auth-showcase-title">TU CONTROL.<br>TU GIMNASIO.</div>
        <p class="auth-showcase-accent">Operación integral en tiempo real.</p>
        <p class="auth-showcase-copy">
            Administra miembros, membresías con cobertura continua, clases, instructores, casilleros exclusivos,
            rutinas semanales, planes alimenticios, control de accesos e inventario desde un solo panel seguro.
        </p>

        <ul class="auth-pillars">
            <li class="auth-pillar">
                <span class="auth-pillar-icon" aria-hidden="true">01</span>
                <strong>Accesos y Pagos</strong>
                <span>Validación automática de vigencia y auditoría de entradas y salidas.</span>
            </li>
            <li class="auth-pillar">
                <span class="auth-pillar-icon" aria-hidden="true">02</span>
                <strong>Stock y Casilleros</strong>
                <span>Transacciones PostgreSQL con bloqueo de fila que impiden doble asignación o sobreventa.</span>
            </li>
            <li class="auth-pillar">
                <span class="auth-pillar-icon" aria-hidden="true">03</span>
                <strong>Rutinas y Dietas</strong>
                <span>Programación semanal Lunes–Domingo por miembro y control por roles RBAC.</span>
            </li>
        </ul>

        <div class="auth-ribbon" aria-hidden="true">
            <span>Miembros &bull; Clases &bull; Servicios</span>
            <span>Casilleros &bull; Rutinas &bull; Dietas</span>
            <span>Accesos &bull; Productos</span>
        </div>
    </div>

    <form method="POST" action="/index.php?controller=auth&amp;action=login" class="form auth-form" aria-labelledby="login-heading">
        <?php echo Security::csrfField(); ?>

        <h2 id="login-heading">Iniciar Sesión</h2>
        <p class="form-hint">Ingresa con tu cuenta autorizada (Administrador, Empleado o Instructor).</p>

        <?php if (isset($errors['credentials'])): ?>
            <div class="alert alert-error" role="alert">
                <?php echo Security::e($errors['credentials']); ?>
            </div>
        <?php endif; ?>

        <div class="form-group">
            <label for="email">Correo electrónico <span aria-hidden="true">*</span></label>
            <input type="email"
                   id="email"
                   name="email"
                   required
                   autocomplete="username"
                   spellcheck="false"
                   autocapitalize="none"
                   enterkeyhint="next"
                   placeholder="usuario@gimnasio.local"
                   value="<?php echo Security::e($oldEmail ?? ''); ?>"
                   class="<?php echo isset($errors['email']) ? 'error' : ''; ?>"
                   <?php echo isset($errors['email']) ? 'aria-invalid="true" aria-describedby="email-error"' : ''; ?>>
            <?php if (isset($errors['email'])): ?>
                <span id="email-error" class="error-message"><?php echo Security::e($errors['email']); ?></span>
            <?php endif; ?>
        </div>

        <div class="form-group">
            <label for="password">Contraseña <span aria-hidden="true">*</span></label>
            <div class="password-row">
                <input type="password"
                       id="password"
                       name="password"
                       required
                       autocomplete="current-password"
                       enterkeyhint="done"
                       class="<?php echo isset($errors['password']) ? 'error' : ''; ?>"
                       <?php echo isset($errors['password']) ? 'aria-invalid="true" aria-describedby="password-error"' : ''; ?>>
                <button type="button"
                        class="btn btn-secondary btn-toggle-password"
                        data-toggle-password="password"
                        aria-pressed="false"
                        aria-label="Mostrar contraseña">Mostrar</button>
            </div>
            <?php if (isset($errors['password'])): ?>
                <span id="password-error" class="error-message"><?php echo Security::e($errors['password']); ?></span>
            <?php endif; ?>
        </div>

        <div class="form-actions">
            <button type="submit" class="btn btn-primary auth-submit">Iniciar sesión &rarr;</button>
        </div>
    </form>
</section>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
