<?php
declare(strict_types=1);

/**
 * REGISTRO DEL POSTULANTE (crea su cuenta)
 * Pide cédula (o pasaporte), nombres y apellidos. Usuario y contraseña = número de documento.
 * Después ingresa a su panel y desde ahí llena la inscripción.
 */

require_once __DIR__ . '/comun.php';

if (!empty($_SESSION['cuenta_id'])) {
    redirigir('panel.php');
}

$errores = [];
$d = ['tipo_documento' => 'Cedula', 'numero_documento' => '', 'nombre_1' => '', 'nombre_2' => '', 'apellido_1' => '', 'apellido_2' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validarCsrf();
    $pdo = conexion();
    $d = [
        'tipo_documento'   => (string) ($_POST['tipo_documento'] ?? ''),
        'numero_documento' => strtoupper(preg_replace('/\s+/', '', (string) ($_POST['numero_documento'] ?? ''))),
        'nombre_1'         => mayus($_POST['nombre_1'] ?? ''),
        'nombre_2'         => mayus($_POST['nombre_2'] ?? ''),
        'apellido_1'       => mayus($_POST['apellido_1'] ?? ''),
        'apellido_2'       => mayus($_POST['apellido_2'] ?? ''),
    ];

    if (($_POST['confirmado'] ?? '') !== '1') {
        $errores[] = 'Confirme que sus datos son correctos.';
    }
    if (!isset(TIPOS_DOC[$d['tipo_documento']])) {
        $errores[] = 'Seleccione el tipo de documento.';
    } elseif ($d['tipo_documento'] === 'Cedula' && !cedulaValida($d['numero_documento'])) {
        $errores[] = 'El número de cédula no es válido (10 dígitos, solo números).';
    } elseif ($d['tipo_documento'] === 'Pasaporte' && !preg_match('/^[A-Z0-9]{5,20}$/', $d['numero_documento'])) {
        $errores[] = 'El número de pasaporte debe tener entre 5 y 20 letras o números.';
    }
    foreach (['nombre_1' => 'primer nombre', 'apellido_1' => 'primer apellido'] as $c => $t) {
        if (!soloLetras($d[$c])) {
            $errores[] = "Escriba el {$t} solo con letras.";
        }
    }
    foreach (['nombre_2' => 'segundo nombre', 'apellido_2' => 'segundo apellido'] as $c => $t) {
        if ($d[$c] !== '' && !soloLetras($d[$c])) {
            $errores[] = "El {$t} solo puede contener letras.";
        }
    }

    if (!$errores) {
        $q = $pdo->prepare('SELECT 1 FROM estudiante WHERE numero_documento = ?');
        $q->execute([$d['numero_documento']]);
        if ($q->fetchColumn()) {
            flash('info', 'Usted ya es estudiante del Instituto. Ingrese por <strong>Estudiantes que continúan</strong>.');
            redirigir(url('estudiante/login.php'));
        }
        $q = $pdo->prepare('SELECT 1 FROM cuenta_postulante WHERE numero_documento = ?');
        $q->execute([$d['numero_documento']]);
        if ($q->fetchColumn()) {
            $_SESSION['ultimo_documento'] = $d['numero_documento'];
            flash('warning', 'Ya existe una cuenta con el documento <strong>' . e($d['numero_documento']) . '</strong>. Ingrese con su número de documento.');
            redirigir('login.php');
        }
        try {
            $pdo->prepare('INSERT INTO cuenta_postulante (tipo_documento, numero_documento, nombre_1, nombre_2, apellido_1, apellido_2, clave)
                           VALUES (?, ?, ?, ?, ?, ?, ?)')
                ->execute([$d['tipo_documento'], $d['numero_documento'], $d['nombre_1'], $d['nombre_2'], $d['apellido_1'], $d['apellido_2'],
                    password_hash($d['numero_documento'], PASSWORD_DEFAULT)]);
        } catch (PDOException $ex) {
            error_log('[Registro] ' . $ex->getMessage());
            $errores[] = 'No se pudo registrar. Inténtelo nuevamente.';
        }
        if (!$errores) {
            $_SESSION['ultimo_documento'] = $d['numero_documento'];
            flash('success', '<strong>¡Registro exitoso!</strong> Ingrese con <strong>usuario: ' . e($d['numero_documento'])
                . '</strong> y <strong>contraseña: ' . e($d['numero_documento']) . '</strong> para realizar su inscripción.');
            redirigir('login.php');
        }
    }
}

inicioPagina('Registro de postulantes', 'Panel de postulantes');
?>
<div class="tarjeta p-4 mx-auto mt-lg-4" style="max-width: 620px">
    <div class="text-center mb-3">
        <img src="<?= url('assets/img/logo2.png') ?>" alt="" height="64">
        <h1 class="h4 fw-bold text-istms mt-2 mb-1">Registro de postulantes</h1>
        <p class="text-secondary small mb-0">Cree su cuenta para realizar la inscripción en el Instituto.</p>
    </div>

    <?php if ($errores): ?>
        <div class="alert alert-danger"><ul class="mb-0"><?php foreach ($errores as $x): ?><li><?= e($x) ?></li><?php endforeach; ?></ul></div>
    <?php endif; ?>

    <form method="post" id="formRegistro" novalidate>
        <?= campoCsrf() ?>
        <input type="hidden" name="confirmado" id="confirmado" value="0">
        <div class="row g-3">
            <div class="col-md-5">
                <label class="form-label requerido" for="tipo_documento">Tipo de documento</label>
                <select class="form-select" id="tipo_documento" name="tipo_documento">
                    <?php foreach (TIPOS_DOC as $v => $t): ?>
                        <option value="<?= e($v) ?>" <?= $d['tipo_documento'] === $v ? 'selected' : '' ?>><?= e($t) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-7">
                <label class="form-label requerido" for="numero_documento">Número de cédula</label>
                <input class="form-control" id="numero_documento" name="numero_documento" maxlength="10" inputmode="numeric"
                       data-solo="numeros" autocomplete="off" value="<?= e($d['numero_documento']) ?>" required>
                <div class="invalid-feedback" id="errorDocumento">Número de cédula no válido.</div>
            </div>
            <div class="col-md-6"><label class="form-label requerido" for="nombre_1">Primer nombre</label>
                <input class="form-control" id="nombre_1" name="nombre_1" maxlength="50" data-solo="letras" value="<?= e($d['nombre_1']) ?>" required>
                <div class="invalid-feedback">Solo letras.</div></div>
            <div class="col-md-6"><label class="form-label" for="nombre_2">Segundo nombre</label>
                <input class="form-control" id="nombre_2" name="nombre_2" maxlength="50" data-solo="letras" value="<?= e($d['nombre_2']) ?>">
                <div class="invalid-feedback">Solo letras.</div></div>
            <div class="col-md-6"><label class="form-label requerido" for="apellido_1">Primer apellido</label>
                <input class="form-control" id="apellido_1" name="apellido_1" maxlength="50" data-solo="letras" value="<?= e($d['apellido_1']) ?>" required>
                <div class="invalid-feedback">Solo letras.</div></div>
            <div class="col-md-6"><label class="form-label" for="apellido_2">Segundo apellido</label>
                <input class="form-control" id="apellido_2" name="apellido_2" maxlength="50" data-solo="letras" value="<?= e($d['apellido_2']) ?>">
                <div class="invalid-feedback">Solo letras.</div></div>
        </div>
        <button type="button" class="btn btn-primary w-100 mt-4" id="btnRegistrar">Registrar datos</button>
    </form>
    <hr>
    <p class="text-center small mb-0">¿Ya tiene una cuenta? <a href="login.php">Ingrese aquí</a></p>
</div>

<!-- Confirmación -->
<div class="modal fade" id="modalConfirmar" tabindex="-1" aria-labelledby="tituloConfirmar" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title h5" id="tituloConfirmar">Confirme sus datos</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <table class="table table-sm mb-3">
                    <tr><th style="width:40%">Documento</th><td id="cDocumento"></td></tr>
                    <tr><th>Nombres</th><td id="cNombres"></td></tr>
                    <tr><th>Apellidos</th><td id="cApellidos"></td></tr>
                </table>
                <div class="alert alert-warning mb-0">
                    <strong>¿Los datos están correctos?</strong><br>
                    Su <strong>usuario</strong> y su <strong>contraseña</strong> serán su número de documento:
                    <strong id="cUsuario"></strong>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Corregir</button>
                <button type="button" class="btn btn-success" id="btnConfirmar">Sí, los datos están correctos</button>
            </div>
        </div>
    </div>
</div>

<?php finPagina([url('postulante/js/registro.js')]); ?>
