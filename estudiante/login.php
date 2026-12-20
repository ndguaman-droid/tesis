<?php
declare(strict_types=1);

/**
 * INGRESO DE ESTUDIANTES QUE CONTINÚAN
 * Usuario: número de cédula, código de estudiante o correo institucional.
 */

require_once __DIR__ . '/comun.php';

if (!empty($_SESSION['estudiante_id'])) {
    redirigir('panel.php');
}

$error = '';
$usuario = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validarCsrf();
    $usuario = trim((string) ($_POST['usuario'] ?? ''));
    $clave = (string) ($_POST['clave'] ?? '');

    if (intentosAgotados('estudiante')) {
        $error = 'Demasiados intentos fallidos. Espere 5 minutos e inténtelo otra vez.';
    } elseif ($usuario === '' || $clave === '') {
        $error = 'Ingrese su usuario y contraseña.';
    } else {
        $q = conexion()->prepare('SELECT id_estudiante, clave FROM estudiante
            WHERE numero_documento = ? OR LOWER(correo_institucional) = ? OR CAST(codigo_estudiante AS CHAR) = ?');
        $q->execute([strtoupper($usuario), mb_strtolower($usuario), $usuario]);
        $encontrado = null;
        foreach ($q->fetchAll() as $f) {
            if (password_verify($clave, $f['clave'])) {
                $encontrado = (int) $f['id_estudiante'];
                break;
            }
        }
        if ($encontrado) {
            session_regenerate_id(true);
            unset($_SESSION['intentos']['estudiante'], $_SESSION['postulante_id']);
            $_SESSION['estudiante_id'] = $encontrado;
            redirigir('panel.php');
        }
        sumarIntento('estudiante');
        $error = 'Usuario o contraseña incorrectos.';
    }
}

inicioPagina('Ingreso de estudiantes', 'Estudiantes que continúan');
?>
<div class="tarjeta tarjeta-login p-4 mx-auto mt-lg-4">
    <div class="text-center mb-3">
        <img src="<?= url('assets/img/logo2.png') ?>" alt="" height="64">
        <h1 class="h4 fw-bold text-istms mt-2 mb-1">Estudiantes que continúan</h1>
        <p class="text-secondary small mb-0">Matricúlese en el nuevo período y actualice su ficha socioeconómica.</p>
    </div>
    <?php if ($error !== ''): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
    <form method="post" autocomplete="on">
        <?= campoCsrf() ?>
        <div class="mb-3">
            <label for="usuario" class="form-label">Usuario</label>
            <input type="text" class="form-control" id="usuario" name="usuario" maxlength="100" value="<?= e($usuario) ?>"
                   autocomplete="username" required autofocus>
            <div class="form-text">Número de cédula, código de estudiante o correo institucional.</div>
        </div>
        <div class="mb-4">
            <label for="clave" class="form-label">Contraseña</label>
            <input type="password" class="form-control" id="clave" name="clave" maxlength="72" autocomplete="current-password" required>
            <div class="form-text">Si recién se matriculó como postulante, use la misma contraseña del panel de postulantes.</div>
        </div>
        <button class="btn btn-primary w-100">Ingresar</button>
    </form>
    <hr>
    <p class="text-center small mb-0">
        ¿Es aspirante nuevo? <a href="<?= url('postulante/registro.php') ?>">Regístrese como postulante</a><br>
        ¿Olvidó su contraseña? Acérquese a Secretaría con su documento de identidad.
    </p>
</div>
<?php finPagina(); ?>
