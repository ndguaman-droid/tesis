<?php
declare(strict_types=1);

/**
 * INGRESO DEL PERSONAL ADMINISTRATIVO
 * Si todavía no existe ningún usuario, permite crear el primer ADMINISTRADOR.
 */

require_once __DIR__ . '/comun.php';

if (!empty($_SESSION['admin_id'])) {
    redirigir('panel.php');
}

$pdo = conexion();
$sinUsuarios = (int) $pdo->query('SELECT COUNT(*) FROM usuarios')->fetchColumn() === 0;
$error = '';
$usuario = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validarCsrf();
    $usuario = trim((string) ($_POST['usuario'] ?? ''));
    $clave = (string) ($_POST['clave'] ?? '');

    if ($sinUsuarios && isset($_POST['crear'])) {
        $nombre = mayus($_POST['nombre'] ?? '');
        if (!preg_match('/^[a-zA-Z0-9._-]{4,30}$/', $usuario)) {
            $error = 'El usuario debe tener de 4 a 30 caracteres (letras, números, punto o guion).';
        } elseif ($nombre === '') {
            $error = 'Escriba el nombre del administrador.';
        } elseif (mb_strlen($clave) < 8 || !preg_match('/[A-Za-z]/', $clave) || !preg_match('/\d/', $clave)) {
            $error = 'La contraseña debe tener al menos 8 caracteres, con letras y números.';
        } elseif ($clave !== ($_POST['clave2'] ?? '')) {
            $error = 'Las contraseñas no coinciden.';
        } else {
            $pdo->prepare("INSERT INTO usuarios (usuario, clave, nombre, rol) VALUES (?, ?, ?, 'ADMIN')")
                ->execute([$usuario, password_hash($clave, PASSWORD_DEFAULT), $nombre]);
            flash('success', 'Administrador creado. Ya puede ingresar.');
            redirigir('ingreso_admin.php');
        }
    } elseif (intentosAgotados('admin')) {
        $error = 'Demasiados intentos fallidos. Espere 5 minutos.';
    } else {
        $q = $pdo->prepare("SELECT id_usuario, clave FROM usuarios WHERE usuario = ? AND estado = 'ACTIVO' LIMIT 1");
        $q->execute([$usuario]);
        $f = $q->fetch();
        if ($f && password_verify($clave, $f['clave'])) {
            session_regenerate_id(true);
            unset($_SESSION['intentos']['admin']);
            $_SESSION['admin_id'] = (int) $f['id_usuario'];
            $pdo->prepare('UPDATE usuarios SET ultimo_acceso = NOW() WHERE id_usuario = ?')->execute([$f['id_usuario']]);
            redirigir('panel.php');
        }
        sumarIntento('admin');
        $error = 'Credenciales incorrectas o usuario inactivo.';
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Administración | <?= INSTITUTO_CORTO ?></title>
    <link href="<?= url('assets/vendor/bootstrap/bootstrap.min.css') ?>" rel="stylesheet">
    <link href="<?= url('assets/css/app.css') ?>" rel="stylesheet">
    <style>
        .login-wrap { min-height: 100vh; display: flex; align-items: center; background: #eef3f8; }
        .login-img { background: url('<?= url('assets/img/login.jpg') ?>') center/cover; min-height: 420px; border-radius: 12px 0 0 12px; }
    </style>
</head>
<body>
<div class="login-wrap py-4">
    <div class="container" style="max-width: 900px">
        <div class="tarjeta overflow-hidden">
            <div class="row g-0">
                <div class="col-md-5 d-none d-md-block login-img"></div>
                <div class="col-md-7 p-4 p-lg-5">
                    <div class="text-center mb-4">
                        <img src="<?= url('assets/img/logo2.png') ?>" alt="Escudo ISTMS" height="70">
                        <h1 class="h5 fw-bold text-istms mt-2 mb-0">Sistema de Matriculación ISTMS</h1>
                        <div class="text-secondary small">Panel administrativo</div>
                    </div>
                    <?= mostrarFlash() ?>
                    <?php if ($error !== ''): ?><div class="alert alert-danger py-2 small"><?= e($error) ?></div><?php endif; ?>

                    <?php if ($sinUsuarios): ?>
                        <div class="alert alert-info small">Primera instalación: cree la cuenta del ADMINISTRADOR del sistema (tendrá todos los permisos).</div>
                        <form method="post">
                            <?= campoCsrf() ?><input type="hidden" name="crear" value="1">
                            <div class="mb-2"><label class="form-label" for="nombre">Nombre completo</label>
                                <input class="form-control" id="nombre" name="nombre" data-mayus required></div>
                            <div class="mb-2"><label class="form-label" for="usuario">Usuario</label>
                                <input class="form-control" id="usuario" name="usuario" value="<?= e($usuario) ?>" autocomplete="username" required></div>
                            <div class="mb-2"><label class="form-label" for="clave">Contraseña</label>
                                <input type="password" class="form-control" id="clave" name="clave" autocomplete="new-password" required></div>
                            <div class="mb-3"><label class="form-label" for="clave2">Repita la contraseña</label>
                                <input type="password" class="form-control" id="clave2" name="clave2" autocomplete="new-password" required></div>
                            <button class="btn btn-primary w-100">Crear administrador</button>
                        </form>
                    <?php else: ?>
                        <form method="post">
                            <?= campoCsrf() ?>
                            <div class="mb-3"><label class="form-label" for="usuario">Usuario</label>
                                <input class="form-control" id="usuario" name="usuario" value="<?= e($usuario) ?>" autocomplete="username" required autofocus></div>
                            <div class="mb-4"><label class="form-label" for="clave">Contraseña</label>
                                <input type="password" class="form-control" id="clave" name="clave" autocomplete="current-password" required></div>
                            <button class="btn btn-primary w-100">Ingresar</button>
                        </form>
                    <?php endif; ?>
                    <div class="text-center mt-4"><a href="<?= url('index.php') ?>" class="small">&larr; Volver a la página principal</a></div>
                </div>
            </div>
        </div>
    </div>
</div>
<script src="<?= url('assets/vendor/bootstrap/bootstrap.bundle.min.js') ?>"></script>
<script src="<?= url('assets/js/app.js') ?>"></script>
</body>
</html>
