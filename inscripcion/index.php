<?php
declare(strict_types=1);

/**
 * FORMULARIO DE INSCRIPCIÓN DEL POSTULANTE
 * Se llena desde el panel del postulante, con la sesión de su cuenta.
 * Documento, nombres y apellidos se precargan con los datos de su registro.
 */

require_once __DIR__ . '/../postulante/comun.php';

$cuenta = exigirCuenta();
if ($cuenta['id_inscripcion']) {
    flash('info', 'Su inscripción ya fue enviada.');
    redirigir(url('postulante/panel.php'));
}

$old = $_SESSION['old_inscripcion'] ?? [];
// Datos del registro (cédula fija; nombres y apellidos precargados)
$old = array_merge(['nombre_1' => $cuenta['nombre_1'], 'nombre_2' => $cuenta['nombre_2'],
                    'apellido_1' => $cuenta['apellido_1'], 'apellido_2' => $cuenta['apellido_2']], $old);
$old['tipo_documento'] = $cuenta['tipo_documento'];
$old['numero_documento'] = $cuenta['numero_documento'];
$errores = $_SESSION['errores_inscripcion'] ?? [];
unset($_SESSION['old_inscripcion'], $_SESSION['errores_inscripcion']);

function old(string $campo, string $defecto = ''): string
{
    global $old;
    return e($old[$campo] ?? $defecto);
}

function sel(string $campo, $valor, string $defecto = ''): string
{
    global $old;
    return (string) ($old[$campo] ?? $defecto) === (string) $valor ? 'selected' : '';
}

$catalogoError = null;
try {
    $periodos       = periodosAbiertos();
    $paises         = paises();
    $provincias     = provincias();
    $cantones       = cantonesPorProvincia();
} catch (Throwable $ex) {
    error_log('[Inscripción] ' . $ex->getMessage());
    $catalogoError = 'No fue posible cargar los catálogos del formulario. Inténtelo más tarde.';
    $periodos = $paises = $provincias = $cantones = [];
}

$abierta = $catalogoError === null && $periodos;

inicioPostulante('Inscripción', $cuenta);
?>
<div class="tarjeta p-4 p-lg-5 mx-auto" style="max-width: 1000px">
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
        <div>
            <h1 class="h3 fw-bold text-istms mb-1">Formulario de inscripción</h1>
            <p class="text-secondary mb-0">Complete los campos marcados con <span class="text-danger">*</span>.
                Antes de enviar podrá revisar todos sus datos.</p>
        </div>
        <a href="<?= url('postulante/panel.php') ?>" class="btn btn-sm btn-outline-secondary">&larr; Volver a mi panel</a>
    </div>

    <?php if ($catalogoError): ?>
        <div class="alert alert-danger"><?= e($catalogoError) ?></div>
    <?php elseif (!$abierta): ?>
        <div class="alert alert-warning">
            Las inscripciones están cerradas: no hay un período académico activo. Consulte en Secretaría las fechas del próximo proceso.
        </div>
    <?php endif; ?>

    <?php if ($errores): ?>
        <div class="alert alert-danger">
            <strong>Revise lo siguiente:</strong>
            <ul class="mb-0"><?php foreach ($errores as $er): ?><li><?= e($er) ?></li><?php endforeach; ?></ul>
            <?php if ($old): ?><div class="mt-2 small">Por seguridad, vuelva a adjuntar la fotografía y el comprobante de pago.</div><?php endif; ?>
        </div>
    <?php endif; ?>

    <form id="formInscripcion" action="guardar.php" method="post" enctype="multipart/form-data" novalidate>
        <?= campoCsrf() ?>
        <input type="hidden" name="confirmado" id="confirmado" value="0">

        <!-- 1. IDENTIFICACIÓN -->
        <h2 class="seccion-form">1. Identificación</h2>
        <p class="small text-secondary mt-n2">Su documento, nombres y apellidos se cargaron de su registro. Revíselos y complete los demás datos.</p>
        <div class="row g-3">
            <div class="col-md-4">
                <label for="tipo_documento" class="form-label requerido">Tipo de documento</label>
                <select class="form-select" id="tipo_documento" disabled>
                    <?php foreach (TIPOS_DOC as $v => $t): ?>
                        <option value="<?= e($v) ?>" <?= sel('tipo_documento', $v, 'Cedula') ?>><?= e($t) ?></option>
                    <?php endforeach; ?>
                </select>
                <input type="hidden" name="tipo_documento" value="<?= e($cuenta['tipo_documento']) ?>">
            </div>
            <div class="col-md-4">
                <label for="numero_documento" class="form-label requerido">Número de documento</label>
                <input type="text" class="form-control" id="numero_documento" name="numero_documento" maxlength="10"
                       inputmode="numeric" autocomplete="off" value="<?= old('numero_documento') ?>" readonly required>
                <div class="form-text" id="ayudaDocumento">Tomado de su registro (es su usuario).</div>
                <div class="invalid-feedback" id="errorDocumento">Número de cédula no válido.</div>
            </div>
            <div class="col-md-4">
                <label for="fecha_nacimento" class="form-label requerido">Fecha de nacimiento</label>
                <input type="date" class="form-control" id="fecha_nacimento" name="fecha_nacimento"
                       min="<?= date('Y-m-d', strtotime('-80 years')) ?>" max="<?= date('Y-m-d', strtotime('-15 years')) ?>"
                       value="<?= old('fecha_nacimento') ?>" required>
                <div class="invalid-feedback">Debe tener entre 15 y 80 años.</div>
            </div>
            <div class="col-md-3">
                <label for="nombre_1" class="form-label requerido">Primer nombre</label>
                <input type="text" class="form-control" id="nombre_1" name="nombre_1" maxlength="50" data-solo="letras"
                       autocomplete="given-name" value="<?= old('nombre_1') ?>" required>
            </div>
            <div class="col-md-3">
                <label for="nombre_2" class="form-label">Segundo nombre</label>
                <input type="text" class="form-control" id="nombre_2" name="nombre_2" maxlength="50" data-solo="letras"
                       value="<?= old('nombre_2') ?>">
            </div>
            <div class="col-md-3">
                <label for="apellido_1" class="form-label requerido">Primer apellido</label>
                <input type="text" class="form-control" id="apellido_1" name="apellido_1" maxlength="50" data-solo="letras"
                       autocomplete="family-name" value="<?= old('apellido_1') ?>" required>
            </div>
            <div class="col-md-3">
                <label for="apellido_2" class="form-label">Segundo apellido</label>
                <input type="text" class="form-control" id="apellido_2" name="apellido_2" maxlength="50" data-solo="letras"
                       value="<?= old('apellido_2') ?>">
            </div>
            <div class="col-md-4">
                <label for="genero" class="form-label requerido">Género</label>
                <select class="form-select" id="genero" name="genero" required>
                    <option value="">Seleccione</option>
                    <?php foreach (GENEROS as $v => $t): ?>
                        <option value="<?= e($v) ?>" <?= sel('genero', $v) ?>><?= e($t) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <!-- 2. RESIDENCIA -->
        <h2 class="seccion-form">2. Lugar de residencia</h2>
        <div class="row g-3">
            <div class="col-md-4">
                <label for="id_pais" class="form-label requerido">País</label>
                <select class="form-select" id="id_pais" name="id_pais" required>
                    <?php foreach ($paises as $id => $nombre): ?>
                        <option value="<?= (int) $id ?>" <?= sel('id_pais', $id, '1') ?>><?= e(mb_strtoupper($nombre)) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-4 solo-ecuador">
                <label for="id_provincia" class="form-label requerido">Provincia</label>
                <select class="form-select" id="id_provincia" name="id_provincia" required>
                    <option value="">Seleccione</option>
                    <?php foreach ($provincias as $id => $nombre): ?>
                        <option value="<?= (int) $id ?>" <?= sel('id_provincia', $id) ?>><?= e(mb_strtoupper($nombre)) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-4 solo-ecuador">
                <label for="id_canton" class="form-label requerido">Cantón</label>
                <select class="form-select" id="id_canton" name="id_canton" data-cantones-de="id_provincia"
                        data-valor="<?= old('id_canton') ?>" required>
                    <option value="">Primero elija la provincia</option>
                </select>
            </div>
            <div class="col-12">
                <label for="direccion" class="form-label requerido">Dirección domiciliaria</label>
                <input type="text" class="form-control" id="direccion" name="direccion" maxlength="250" data-mayus
                       placeholder="Calle principal, número, calle secundaria, barrio" value="<?= old('direccion') ?>" required>
            </div>
        </div>

        <!-- 3. CONTACTO -->
        <h2 class="seccion-form">3. Contacto</h2>
        <div class="row g-3">
            <div class="col-md-4">
                <label for="telefono_celular" class="form-label requerido">Teléfono celular</label>
                <input type="tel" class="form-control" id="telefono_celular" name="telefono_celular" maxlength="10"
                       inputmode="numeric" data-solo="numeros" placeholder="09XXXXXXXX" value="<?= old('telefono_celular') ?>" required>
                <div class="invalid-feedback">Celular de 10 dígitos que empiece con 09.</div>
            </div>
            <div class="col-md-4">
                <label for="telefono_fijo" class="form-label">Teléfono fijo</label>
                <input type="tel" class="form-control" id="telefono_fijo" name="telefono_fijo" maxlength="10"
                       inputmode="numeric" data-solo="numeros" placeholder="072688230" value="<?= old('telefono_fijo') ?>">
                <div class="invalid-feedback">Entre 7 y 10 dígitos.</div>
            </div>
            <div class="col-md-4">
                <label for="correo" class="form-label requerido">Correo electrónico</label>
                <input type="email" class="form-control" id="correo" name="correo" maxlength="64" autocomplete="email"
                       value="<?= old('correo') ?>" required>
                <div class="invalid-feedback">Escriba un correo válido.</div>
            </div>
        </div>

        <!-- 4. REFERENCIA -->
        <h2 class="seccion-form">4. Persona de referencia</h2>
        <div class="row g-3">
            <div class="col-md-8">
                <label for="nombre_referencia" class="form-label requerido">Nombres y apellidos</label>
                <input type="text" class="form-control" id="nombre_referencia" name="nombre_referencia" maxlength="50"
                       data-solo="letras" value="<?= old('nombre_referencia') ?>" required>
            </div>
            <div class="col-md-4">
                <label for="parentesco" class="form-label requerido">Parentesco</label>
                <?php $parSel = seleccionConOtro((string) ($old['parentesco'] ?? ''), PARENTESCOS); ?>
                <select class="form-select" id="parentesco" name="parentesco" data-con-otro="<?= e(opcionOtro(PARENTESCOS)) ?>" required>
                    <option value="">Seleccione</option>
                    <?php foreach (PARENTESCOS as $p): ?>
                        <option value="<?= e($p) ?>" <?= $parSel === $p ? 'selected' : '' ?>><?= e($p) ?></option>
                    <?php endforeach; ?>
                </select>
                <?= campoOtro('parentesco', PARENTESCOS, (string) ($old['parentesco'] ?? ''), 50) ?>
            </div>
            <div class="col-md-4">
                <label for="celular_referencia" class="form-label requerido">Celular</label>
                <input type="tel" class="form-control" id="celular_referencia" name="celular_referencia" maxlength="10"
                       inputmode="numeric" data-solo="numeros" placeholder="09XXXXXXXX" value="<?= old('celular_referencia') ?>" required>
                <div class="invalid-feedback">Celular de 10 dígitos que empiece con 09.</div>
            </div>
            <div class="col-md-4">
                <label for="telefono_referencia" class="form-label">Teléfono fijo</label>
                <input type="tel" class="form-control" id="telefono_referencia" name="telefono_referencia" maxlength="10"
                       inputmode="numeric" data-solo="numeros" value="<?= old('telefono_referencia') ?>">
                <div class="invalid-feedback">Entre 7 y 10 dígitos.</div>
            </div>
            <div class="col-md-4">
                <label for="referencia_direccion" class="form-label">Dirección</label>
                <input type="text" class="form-control" id="referencia_direccion" name="referencia_direccion" maxlength="64"
                       data-mayus value="<?= old('referencia_direccion') ?>">
            </div>
        </div>

        <!-- 5. DOCUMENTOS -->
        <h2 class="seccion-form">5. Fotografía y comprobante de pago</h2>
        <div class="row g-3">
            <div class="col-md-6">
                <label for="imagen" class="form-label requerido">Fotografía tipo carné</label>
                <input type="file" class="form-control" id="imagen" name="imagen" accept=".jpg,.jpeg,.png,image/jpeg,image/png" required>
                <div class="form-text">JPG o PNG, fondo claro, máximo <?= MAX_FOTO_BYTES / 1048576 ?> MB.</div>
                <div class="invalid-feedback" id="errorImagen">Adjunte una fotografía JPG o PNG.</div>
                <img id="miniFoto" class="mini-foto d-none mt-2" alt="Vista previa de la fotografía">
            </div>
            <div class="col-md-6">
                <label for="comprobante_pago" class="form-label requerido">Comprobante de pago de inscripción</label>
                <input type="file" class="form-control" id="comprobante_pago" name="comprobante_pago"
                       accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png" required>
                <div class="form-text">PDF, JPG o PNG, máximo <?= MAX_DOCUMENTO_BYTES / 1048576 ?> MB.</div>
                <div class="invalid-feedback" id="errorPago">Adjunte el comprobante (PDF, JPG o PNG).</div>
            </div>
        </div>

        <!-- AUTORIZACIÓN DE USO DE DATOS PERSONALES -->
        <div class="aviso-datos mt-4">
            <p class="mb-2">
                De conformidad con la Ley Orgánica de Protección de Datos Personales, autorizo al
                <?= INSTITUTO ?> a recopilar, almacenar y tratar los datos personales y documentos que entrego en este
                formulario, únicamente para los procesos de admisión, matrícula, gestión académica, bienestar estudiantil
                y comunicación institucional. Sé que puedo solicitar el acceso, la rectificación o la eliminación de mis
                datos en la Secretaría del Instituto.
            </p>
            <div class="form-check">
                <input type="checkbox" class="form-check-input" id="acepta_datos" name="acepta_datos" value="1" required>
                <label class="form-check-label fw-semibold" for="acepta_datos">
                    Acepto que el Instituto emplee mis datos personales para los fines indicados.
                </label>
                <div class="invalid-feedback">Debe aceptar el uso de sus datos para continuar.</div>
            </div>
        </div>

        <div class="d-flex flex-column flex-md-row gap-2 mt-4">
            <a href="<?= url('postulante/panel.php') ?>" class="btn btn-outline-secondary">&larr; Volver a mi panel</a>
            <button type="button" id="btnRevisar" class="btn btn-primary flex-md-fill" <?= $abierta ? '' : 'disabled' ?>>
                Previsualizar mis datos &rarr;
            </button>
        </div>
    </form>
</div>

<!-- VISTA PREVIA DE LA HOJA DE INSCRIPCIÓN -->
<div class="modal fade" id="modalHoja" tabindex="-1" aria-labelledby="tituloHoja" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title h5" id="tituloHoja">Revise su hoja de inscripción</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <div class="alert alert-warning no-print">
                    Verifique que todo esté correcto. Si encuentra un error pulse <strong>«Corregir datos»</strong>.
                    Sus datos se guardan solo al pulsar <strong>«Aceptar y enviar inscripción»</strong>.
                </div>
                <section class="hoja">
                    <div class="hoja-cabecera">
                        <img src="<?= url('assets/img/logo2.png') ?>" alt="" class="hoja-logo">
                        <div>
                            <div class="hoja-inst"><?= INSTITUTO ?></div>
                            <div class="hoja-titulo">HOJA DE INSCRIPCIÓN — ASPIRANTE NUEVO</div>
                            <div class="hoja-sub">Fecha: <?= date('d/m/Y') ?> · Vista previa (aún no enviada)</div>
                        </div>
                    </div>
                    <div class="hoja-cuerpo">
                        <img id="hFoto" class="hoja-foto" alt="Fotografía">
                        <div class="flex-grow-1">
                            <div class="hoja-nombre" id="hNombre"></div>
                            <table class="hoja-tabla">
                                <tr><th>Documento</th><td id="hDocumento"></td></tr>
                                <tr><th>Fecha de nacimiento</th><td id="hNacimiento"></td></tr>
                                <tr><th>Género</th><td id="hGenero"></td></tr>
                            </table>
                        </div>
                    </div>
                    <h3 class="hoja-seccion">Residencia y contacto</h3>
                    <table class="hoja-tabla">
                        <tr><th>País / Provincia / Cantón</th><td id="hUbicacion"></td></tr>
                        <tr><th>Dirección</th><td id="hDireccion"></td></tr>
                        <tr><th>Celular / Teléfono fijo</th><td id="hTelefonos"></td></tr>
                        <tr><th>Correo electrónico</th><td id="hCorreo"></td></tr>
                    </table>
                    <h3 class="hoja-seccion">Persona de referencia</h3>
                    <table class="hoja-tabla">
                        <tr><th>Nombre</th><td id="hRefNombre"></td></tr>
                        <tr><th>Parentesco</th><td id="hRefParentesco"></td></tr>
                        <tr><th>Celular / Teléfono</th><td id="hRefTelefonos"></td></tr>
                        <tr><th>Dirección</th><td id="hRefDireccion"></td></tr>
                    </table>
                    <h3 class="hoja-seccion">Documentos</h3>
                    <table class="hoja-tabla">
                        <tr><th>Fotografía</th><td id="hArchivoFoto"></td></tr>
                        <tr><th>Comprobante de pago</th><td id="hArchivoPago"></td></tr>
                        <tr><th>Uso de datos personales</th><td>Autorizado por el aspirante</td></tr>
                    </table>
                </section>
                <div class="form-check mt-3 aviso-datos no-print">
                    <input type="checkbox" class="form-check-input ms-0 me-2" id="declaro">
                    <label class="form-check-label fw-semibold" for="declaro">
                        Declaro que los datos de esta hoja son correctos y verdaderos.
                    </label>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">&larr; Corregir datos</button>
                <button type="button" class="btn btn-outline-primary" onclick="window.print()">Imprimir</button>
                <button type="button" class="btn btn-success" id="btnEnviar" disabled>Aceptar y enviar inscripción</button>
            </div>
        </div>
    </div>
</div>

<script>
    window.CANTONES = <?= json_encode($cantones, JSON_UNESCAPED_UNICODE) ?>;
    window.MAX_FOTO = <?= MAX_FOTO_BYTES ?>;
    window.MAX_DOC = <?= MAX_DOCUMENTO_BYTES ?>;
</script>
<?php finPagina([url('inscripcion/js/inscripcion.js')]); ?>
