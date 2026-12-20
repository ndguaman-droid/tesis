<?php
declare(strict_types=1);

/**
 * CORRECCIÓN DE UNA INSCRIPCIÓN OBSERVADA POR SECRETARÍA
 * El postulante puede actualizar sus datos de contacto y volver a subir la fotografía o el comprobante.
 */

require_once __DIR__ . '/comun.php';

$ins = exigirPostulante();
$id = (int) $ins['id_inscripcion'];

if ($ins['estado'] !== 'OBSERVADA') {
    redirigir('panel.php');
}

$errores = [];
$v = $ins;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validarCsrf();
    $esEcuador = (int) $ins['id_pais'] === 1;
    $reCel = $esEcuador ? '/^09\d{8}$/' : '/^\d{7,15}$/';
    $v = array_merge($ins, [
        'direccion'            => mb_substr(mayus($_POST['direccion'] ?? ''), 0, 250),
        'telefono_celular'     => trim((string) ($_POST['telefono_celular'] ?? '')),
        'telefono_fijo'        => trim((string) ($_POST['telefono_fijo'] ?? '')),
        'correo'               => mb_strtolower(trim((string) ($_POST['correo'] ?? ''))),
        'nombre_referencia'    => mayus($_POST['nombre_referencia'] ?? ''),
        'celular_referencia'   => trim((string) ($_POST['celular_referencia'] ?? '')),
        'telefono_referencia'  => trim((string) ($_POST['telefono_referencia'] ?? '')),
        'referencia_direccion' => mb_substr(mayus($_POST['referencia_direccion'] ?? ''), 0, 64),
    ]);
    $nota = limpiar($_POST['nota'] ?? '', 300);

    if (mb_strlen($v['direccion']) < 5) {
        $errores[] = 'Escriba la dirección completa.';
    }
    if (!preg_match($reCel, $v['telefono_celular']) || !preg_match($reCel, $v['celular_referencia'])) {
        $errores[] = 'Los celulares deben tener solo números' . ($esEcuador ? ' (10 dígitos, empezando con 09).' : '.');
    }
    foreach (['telefono_fijo', 'telefono_referencia'] as $c) {
        if ($v[$c] !== '' && !soloNumeros($v[$c], 7, 10)) {
            $errores[] = 'Los teléfonos fijos deben tener entre 7 y 10 dígitos.';
        }
    }
    if (!filter_var($v['correo'], FILTER_VALIDATE_EMAIL)) {
        $errores[] = 'Escriba un correo electrónico válido.';
    }
    if (!soloLetras($v['nombre_referencia'])) {
        $errores[] = 'El nombre de la referencia solo puede tener letras.';
    }

    $nuevos = [];
    if (!$errores) {
        $carpeta = 'inscripciones/' . preg_replace('/[^A-Z0-9]/', '', $ins['numero_documento']);
        try {
            if (archivoSubido('imagen')) {
                $nuevos['imagen'] = guardarArchivo($_FILES['imagen'], $carpeta, ['image/jpeg', 'image/png'], MAX_FOTO_BYTES, 'Fotografía')['ruta'];
            }
            if (archivoSubido('comprobante_pago')) {
                $nuevos['comprobante_pago'] = guardarArchivo($_FILES['comprobante_pago'], $carpeta,
                    ['application/pdf', 'image/jpeg', 'image/png'], MAX_DOCUMENTO_BYTES, 'Comprobante de pago')['ruta'];
            }
        } catch (RuntimeException $ex) {
            $errores[] = $ex->getMessage();
            foreach ($nuevos as $r) {
                borrarArchivo($r);
            }
            $nuevos = [];
        }
    }

    if (!$errores) {
        conexion()->prepare("UPDATE inscripciones SET direccion = ?, telefono_celular = ?, telefono_fijo = ?, correo = ?,
                nombre_referencia = ?, celular_referencia = ?, telefono_referencia = ?, referencia_direccion = ?,
                imagen = ?, comprobante_pago = ?, estado = 'REGISTRADA'
            WHERE id_inscipcion = ? AND estado = 'OBSERVADA'")
            ->execute([$v['direccion'], $v['telefono_celular'], $v['telefono_fijo'], $v['correo'], $v['nombre_referencia'],
                $v['celular_referencia'], $v['telefono_referencia'], $v['referencia_direccion'],
                $nuevos['imagen'] ?? $ins['imagen'], $nuevos['comprobante_pago'] ?? $ins['comprobante_pago'], $id]);
        foreach ($nuevos as $campo => $r) {
            borrarArchivo($ins[$campo]);
        }
        $cambios = [];
        if (isset($nuevos['imagen'])) {
            $cambios[] = 'nueva fotografía';
        }
        if (isset($nuevos['comprobante_pago'])) {
            $cambios[] = 'nuevo comprobante';
        }
        bitacora('Inscripción corregida y reenviada', 'Postulante', $id, null, null,
            trim(($cambios ? 'Subió ' . implode(' y ', $cambios) . '. ' : '') . $nota));
        flash('success', 'Su inscripción corregida fue enviada nuevamente a Secretaría.');
        redirigir('panel.php');
    }
}

inicioPostulante('Corregir inscripción', $ins);
?>
<div class="tarjeta p-4 p-lg-5 mx-auto" style="max-width: 900px">
    <h1 class="h4 fw-bold text-istms">Corregir mi inscripción</h1>
    <div class="alert alert-warning"><strong>Observación de Secretaría:</strong> <?= e($ins['observacion'] ?: 'Revise sus datos y documentos.') ?></div>
    <?php if ($errores): ?>
        <div class="alert alert-danger"><ul class="mb-0"><?php foreach ($errores as $x): ?><li><?= e($x) ?></li><?php endforeach; ?></ul></div>
    <?php endif; ?>
    <p class="small text-secondary">Si el error está en sus nombres, cédula o fecha de nacimiento, acérquese a Secretaría con su documento.</p>

    <form method="post" enctype="multipart/form-data">
        <?= campoCsrf() ?>
        <h2 class="seccion-form">Contacto</h2>
        <div class="row g-3">
            <div class="col-12"><label class="form-label requerido" for="direccion">Dirección domiciliaria</label>
                <input class="form-control" id="direccion" name="direccion" maxlength="250" data-mayus required value="<?= e($v['direccion']) ?>"></div>
            <div class="col-md-4"><label class="form-label requerido" for="telefono_celular">Celular</label>
                <input class="form-control" id="telefono_celular" name="telefono_celular" maxlength="10" data-solo="numeros" inputmode="numeric" required value="<?= e($v['telefono_celular']) ?>"></div>
            <div class="col-md-4"><label class="form-label" for="telefono_fijo">Teléfono fijo</label>
                <input class="form-control" id="telefono_fijo" name="telefono_fijo" maxlength="10" data-solo="numeros" inputmode="numeric" value="<?= e($v['telefono_fijo']) ?>"></div>
            <div class="col-md-4"><label class="form-label requerido" for="correo">Correo</label>
                <input type="email" class="form-control" id="correo" name="correo" maxlength="64" required value="<?= e($v['correo']) ?>"></div>
        </div>
        <h2 class="seccion-form">Persona de referencia</h2>
        <div class="row g-3">
            <div class="col-md-6"><label class="form-label requerido" for="nombre_referencia">Nombres y apellidos</label>
                <input class="form-control" id="nombre_referencia" name="nombre_referencia" maxlength="50" data-solo="letras" required value="<?= e($v['nombre_referencia']) ?>"></div>
            <div class="col-md-3"><label class="form-label requerido" for="celular_referencia">Celular</label>
                <input class="form-control" id="celular_referencia" name="celular_referencia" maxlength="10" data-solo="numeros" inputmode="numeric" required value="<?= e($v['celular_referencia']) ?>"></div>
            <div class="col-md-3"><label class="form-label" for="telefono_referencia">Teléfono</label>
                <input class="form-control" id="telefono_referencia" name="telefono_referencia" maxlength="10" data-solo="numeros" inputmode="numeric" value="<?= e($v['telefono_referencia']) ?>"></div>
            <div class="col-12"><label class="form-label" for="referencia_direccion">Dirección de la referencia</label>
                <input class="form-control" id="referencia_direccion" name="referencia_direccion" maxlength="64" data-mayus value="<?= e($v['referencia_direccion']) ?>"></div>
        </div>
        <h2 class="seccion-form">Documentos (suba solo los que debe reemplazar)</h2>
        <div class="row g-3">
            <div class="col-md-6"><label class="form-label" for="imagen">Nueva fotografía (JPG/PNG)</label>
                <input type="file" class="form-control" id="imagen" name="imagen" accept=".jpg,.jpeg,.png"></div>
            <div class="col-md-6"><label class="form-label" for="comprobante_pago">Nuevo comprobante de pago (PDF/JPG/PNG)</label>
                <input type="file" class="form-control" id="comprobante_pago" name="comprobante_pago" accept=".pdf,.jpg,.jpeg,.png"></div>
            <div class="col-12"><label class="form-label" for="nota">Mensaje para Secretaría (opcional)</label>
                <input class="form-control" id="nota" name="nota" maxlength="300"></div>
        </div>
        <div class="d-flex gap-2 mt-4">
            <a href="panel.php" class="btn btn-outline-secondary">Cancelar</a>
            <button class="btn btn-primary flex-fill">Guardar y reenviar a Secretaría</button>
        </div>
    </form>
</div>
<?php finPagina(); ?>
