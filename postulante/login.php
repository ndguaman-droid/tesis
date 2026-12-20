<?php
declare(strict_types=1);

/**
 * INGRESO DE POSTULANTES
 * Usuario: número de documento. Contraseña inicial: número de documento.
 */

require_once __DIR__ . '/comun.php';

if (!empty($_SESSION['cuenta_id'])) {
    redirigir('panel.php');
}

$error = '';
$documento = (string) ($_SESSION['ultimo_documento'] ?? '');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validarCsrf();
    $documento = strtoupper(trim((string) ($_POST['documento'] ?? '')));
    $clave = (string) ($_POST['clave'] ?? '');

    if (intentosAgotados('postulante')) {
        $error = 'Demasiados intentos fallidos. Espere 5 minutos e inténtelo otra vez.';
    } elseif ($documento === '' || $clave === '') {
        $error = 'Ingrese su número de documento y su contraseña.';
    } else {
        $q = conexion()->prepare('SELECT id_cuenta, clave, id_inscripcion FROM cuenta_postulante WHERE numero_documento = ? LIMIT 1');
        $q->execute([$documento]);
        $fila = $q->fetch();
        if ($fila && password_verify($clave, $fila['clave'])) {
            session_regenerate_id(true);
            unset($_SESSION['intentos']['postulante'], $_SESSION['ultimo_documento'], $_SESSION['estudiante_id']);
            $_SESSION['cuenta_id'] = (int) $fila['id_cuenta'];
            if ($fila['id_inscripcion']) {
                $_SESSION['postulante_id'] = (int) $fila['id_inscripcion'];
            }
            conexion()->prepare('UPDATE cuenta_postulante SET ultimo_acceso = NOW() WHERE id_cuenta = ?')->execute([$fila['id_cuenta']]);
            redirigir('panel.php');
        }
        sumarIntento('postulante');
        $error = 'Número de documento o contraseña incorrectos.';
    }
}

inicioPagina('Ingreso de postulantes', 'Panel de postulantes');
?>
<div class="tarjeta tarjeta-login p-4 mx-auto mt-lg-4">
    <div class="text-center mb-3">
        <img src="<?= url('assets/img/logo2.png') ?>" alt="" height="64">
        <h1 class="h4 fw-bold text-istms mt-2 mb-1">Ingreso de postulantes</h1>
        <p class="text-secondary small mb-0">Realice su inscripción, revise el resultado del examen de admisión y su pre-matrícula.</p>
    </div>

    <?php if ($error !== ''): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>

    <form method="post" autocomplete="on">
        <?= campoCsrf() ?>
        <div class="mb-3">
            <label for="documento" class="form-label">Usuario (número de cédula o pasaporte)</label>
            <input type="text" class="form-control" id="documento" name="documento" maxlength="20" value="<?= e($documento) ?>"
                   autocomplete="username" required <?= $documento === '' ? 'autofocus' : '' ?>>
        </div>
        <div class="mb-4">
            <label for="clave" class="form-label">Contraseña</label>
            <input type="password" class="form-control" id="clave" name="clave" maxlength="72" autocomplete="current-password"
                   required <?= $documento !== '' ? 'autofocus' : '' ?>>
            <div class="form-text">La primera vez, su contraseña es su mismo número de documento.</div>
        </div>
        <button class="btn btn-primary w-100">Ingresar</button>
    </form>
    <hr>
    <div class="text-center">
        <div class="small text-secondary mb-2">¿Aún no tiene una cuenta de postulante?</div>
        <a href="registro.php" class="btn btn-outline-primary w-100">Registrarse</a>
        <p class="small text-secondary mt-3 mb-0">¿Olvidó su contraseña? Acérquese a Secretaría con su documento de identidad.</p>
    </div>
</div>
<?php finPagina(); ?>
