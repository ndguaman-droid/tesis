<?php
declare(strict_types=1);

/**
 * PANEL DEL POSTULANTE
 * Guía el trámite completo: registro → inscripción → verificación → examen → ficha → pre-matrícula → matrícula.
 * Muestra siempre un «próximo paso» con una sola acción clara.
 */

require_once __DIR__ . '/comun.php';
require_once __DIR__ . '/../comun/ficha.php';

$cuenta = exigirCuenta();
$pdo = conexion();
$idIns = $cuenta['id_inscripcion'] ? (int) $cuenta['id_inscripcion'] : null;

$ins = null;
$ficha = null;
$sol = null;
$historial = [];
if ($idIns) {
    $ins = exigirPostulante();
    $ficha = fichaObtener('id_inscripcion', $idIns) ?? ($ins['id_estudiante'] ? fichaObtener('id_estudiante', (int) $ins['id_estudiante']) : null);
    $q = $pdo->prepare("SELECT s.*, pa.nombre_periac FROM solicitud_matricula s
        JOIN periodo_academico pa ON pa.id_periodoac = s.id_periodoac
        WHERE s.id_inscripcion = ? ORDER BY (s.estado = 'RECHAZADA'), s.id_solicitud DESC LIMIT 1");
    $q->execute([$idIns]);
    $sol = $q->fetch() ?: null;
    $q = $pdo->prepare('SELECT * FROM bitacora_tramite WHERE id_inscripcion = ? OR (id_solicitud IS NOT NULL AND id_solicitud IN
        (SELECT id_solicitud FROM solicitud_matricula WHERE id_inscripcion = ?)) ORDER BY fecha DESC, id DESC LIMIT 30');
    $q->execute([$idIns, $idIns]);
    $historial = $q->fetchAll();
}

$estado = $ins['estado'] ?? null;
$fichaOk = fichaVigente($ficha);
$matriculado = $sol && $sol['estado'] === 'APROBADA';
$claveInicial = password_verify($cuenta['numero_documento'], $cuenta['clave']);
$abierto = (bool) periodosAbiertos();
$examen = examenAdmision();
$nombre = nombreCompleto($cuenta);
$primerNombre = mb_convert_case(mb_strtolower($cuenta['nombre_1'], 'UTF-8'), MB_CASE_TITLE, 'UTF-8');
$iniciales = mb_substr($cuenta['nombre_1'], 0, 1) . mb_substr($cuenta['apellido_1'], 0, 1);

/* ---------------- Pasos: [clase, título, texto] ---------------- */
$p = [];
$p[] = ['hecho', 'Registro', 'Cuenta creada el ' . fechaHora($cuenta['fecha_registro'])];
$p[] = $ins ? ['hecho', 'Inscripción', 'Enviada el ' . fechaHora($ins['dt'])] : ['actual', 'Inscripción', 'Llene el formulario'];
$p[] = match ($estado) {
    null               => ['', 'Verificación', 'Secretaría revisa sus datos'],
    'REGISTRADA'       => ['actual', 'Verificación', 'En revisión'],
    'OBSERVADA'        => ['alerta', 'Verificación', 'Requiere corrección'],
    'RECHAZADA'        => ['error', 'Verificación', 'Rechazada'],
    default            => ['hecho', 'Verificación', 'Datos verificados'],
};
$p[] = match ($estado) {
    'PENDIENTE_EXAMEN' => ['actual', 'Examen', $examen['fecha'] ? 'Fecha: ' . date('d/m/Y', strtotime($examen['fecha'])) : 'Pendiente de fecha'],
    'APROBADA'         => ['hecho', 'Examen', 'Nota: ' . number_format((float) $ins['nota_examen'], 2)],
    'NO_APROBADA'      => ['error', 'Examen', 'Nota: ' . number_format((float) $ins['nota_examen'], 2)],
    default            => ['', 'Examen', 'Examen de admisión'],
};
$p[] = $fichaOk ? ['hecho', 'Ficha', 'Completa'] : [$estado === 'APROBADA' ? 'actual' : '', 'Ficha', 'Socioeconómica'];
if ($estado !== 'APROBADA') {
    $p[] = ['', 'Pre-matrícula', 'Carrera y período'];
} elseif (!$sol) {
    $p[] = [$fichaOk ? 'actual' : '', 'Pre-matrícula', 'Carrera y período'];
} else {
    $p[] = match ($sol['estado']) {
        'BORRADOR'           => ['actual', 'Pre-matrícula', 'Sin enviar'],
        'PENDIENTE_REVISION' => ['actual', 'Pre-matrícula', 'En revisión'],
        'OBSERVADA'          => ['alerta', 'Pre-matrícula', 'Requiere corrección'],
        'RECHAZADA'          => ['error', 'Pre-matrícula', 'Rechazada'],
        'APROBADA'           => ['hecho', 'Pre-matrícula', 'Aprobada'],
    };
}
$p[] = $matriculado ? ['hecho', 'Matrícula', 'Ya es estudiante'] : ['', 'Matrícula', 'Estudiante del ISTMS'];

$hechos = count(array_filter($p, fn($x) => $x[0] === 'hecho'));
$pasoActual = min(count($p), $hechos + 1);
$porcentaje = (int) round($hechos / count($p) * 100);

/* ---------------- Próximo paso: [color, título, texto, botón, ruta] ---------------- */
if (!$ins) {
    $prox = $abierto
        ? ['primary', 'Realice su inscripción', 'Llene el formulario de inscripción. Su cédula, nombres y apellidos ya están cargados.', 'Realizar mi inscripción', url('inscripcion/index.php')]
        : ['secondary', 'Inscripciones cerradas', 'Por el momento no hay un período académico abierto. Vuelva a ingresar cuando Secretaría lo habilite.', null, null];
} else {
    $prox = match (true) {
        $matriculado                     => ['success', '¡Ya es estudiante del Instituto!', 'Su pre-matrícula fue aprobada. Para los siguientes ciclos ingrese por «Estudiantes que continúan».', 'Ir al panel de estudiantes', url('estudiante/login.php')],
        $estado === 'REGISTRADA'         => ['info', 'Su inscripción está en revisión', 'Secretaría está verificando sus datos y documentos. Le avisaremos aquí el resultado.', 'Ver mi hoja de inscripción', 'hoja.php'],
        $estado === 'OBSERVADA'          => ['warning', 'Corrija su inscripción', 'Secretaría indicó: ' . ($ins['observacion'] ?: 'revise sus datos.'), 'Corregir mi inscripción', 'corregir.php'],
        $estado === 'RECHAZADA'          => ['danger', 'Inscripción rechazada', ($ins['observacion'] ? 'Motivo: ' . $ins['observacion'] . '. ' : '') . 'Acérquese a Secretaría para más información.', null, null],
        $estado === 'PENDIENTE_EXAMEN'   => $examen['habilitado']
            ? ['info', 'Rinda el examen de admisión', 'Sus datos fueron verificados. Ingrese a la plataforma en la fecha indicada; Secretaría registrará aquí la nota de su examen.', 'Ingresar al examen de admisión', $examen['url']]
            : ['info', 'Rinda el examen de admisión', 'Sus datos fueron verificados. Secretaría todavía no habilita el examen: aquí aparecerán la fecha y el botón para ingresar.', null, null],
        $estado === 'NO_APROBADA'        => ['secondary', 'No alcanzó la nota mínima', 'Su nota fue ' . number_format((float) $ins['nota_examen'], 2) . '. Acérquese a Secretaría para conocer sus opciones.', null, null],
        !$fichaOk                        => ['primary', 'Llene su ficha socioeconómica', '¡Aprobó el examen de admisión! El siguiente paso es registrar su ficha socioeconómica.', 'Llenar ficha socioeconómica', 'ficha.php'],
        !$sol || $sol['estado'] === 'BORRADOR' || $sol['estado'] === 'RECHAZADA'
                                         => ['primary', 'Realice su pre-matrícula', 'Elija su carrera y el período académico, cargue sus documentos y el pago de matrícula.', 'Realizar pre-matrícula', 'prematricula.php'],
        $sol['estado'] === 'OBSERVADA'   => ['warning', 'Corrija su pre-matrícula', 'Secretaría indicó: ' . ($sol['observacion'] ?: 'revise sus documentos.'), 'Corregir pre-matrícula', 'prematricula.php'],
        default                          => ['info', 'Su pre-matrícula está en revisión', 'Enviada para ' . $sol['nombre_periac'] . '. Secretaría la revisará y le avisará aquí.', 'Ver mi pre-matrícula', 'prematricula.php'],
    };
}
[$pColor, $pTitulo, $pTexto, $pBoton, $pRuta] = $prox;

inicioPostulante('Mi trámite', $cuenta);
?>
<?php if ($claveInicial): ?>
    <div class="alert alert-warning d-flex flex-wrap justify-content-between align-items-center gap-2">
        <span>Su contraseña todavía es su número de documento. Por seguridad, cámbiela.</span>
        <a href="clave.php" class="btn btn-sm btn-warning">Cambiar contraseña</a>
    </div>
<?php endif; ?>

<!-- Encabezado con avance -->
<section class="tarjeta panel-cabecera p-4 mb-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
        <div>
            <div class="text-secondary small">Panel de postulantes</div>
            <h1 class="h3 fw-bold text-istms mb-1">Hola, <?= e($primerNombre) ?></h1>
            <div class="text-secondary"><?= e(TIPOS_DOC[$cuenta['tipo_documento']] ?? $cuenta['tipo_documento']) ?>: <?= e($cuenta['numero_documento']) ?>
                <?php if ($ins): ?> · <?= insignia($estado, ESTADOS_INSCRIPCION) ?><?php endif; ?></div>
        </div>
        <div class="avance-texto text-md-end">
            <div class="small text-secondary">Paso <?= $pasoActual ?> de <?= count($p) ?></div>
            <div class="fw-bold fs-4 text-istms"><?= $porcentaje ?> %</div>
        </div>
    </div>
    <div class="progress mt-3" role="progressbar" aria-label="Avance del trámite" aria-valuenow="<?= $porcentaje ?>" aria-valuemin="0" aria-valuemax="100" style="height: 8px">
        <div class="progress-bar" style="width: <?= $porcentaje ?>%; background: var(--istms-celeste)"></div>
    </div>

    <ol class="recorrido mt-4">
        <?php foreach ($p as $n => [$clase, $titulo, $texto]): ?>
            <li class="<?= e($clase) ?>">
                <span class="punto"><?= $clase === 'hecho' ? '&check;' : ($clase === 'error' ? '&times;' : ($clase === 'alerta' ? '!' : $n + 1)) ?></span>
                <span class="titulo-paso"><?= e($titulo) ?></span>
                <span class="texto-paso"><?= e($texto) ?></span>
            </li>
        <?php endforeach; ?>
    </ol>
</section>

<div class="row g-4">
    <div class="col-lg-8">
        <!-- Próximo paso -->
        <section class="tarjeta proximo-paso borde-<?= e($pColor) ?> p-4 mb-4">
            <div class="small text-uppercase fw-semibold text-secondary mb-1">Próximo paso</div>
            <h2 class="h4 fw-bold mb-2"><?= e($pTitulo) ?></h2>
            <p class="mb-3"><?= e($pTexto) ?></p>

            <?php if (!$ins && $abierto): ?>
                <div class="row g-3 mb-3 small">
                    <div class="col-md-6">
                        <div class="fw-semibold mb-1">Tenga a mano:</div>
                        <ul class="mb-0 ps-3">
                            <li>Fecha de nacimiento y dirección</li>
                            <li>Teléfono celular y correo electrónico</li>
                            <li>Datos de una persona de referencia</li>
                        </ul>
                    </div>
                    <div class="col-md-6">
                        <div class="fw-semibold mb-1">Archivos para adjuntar:</div>
                        <ul class="mb-0 ps-3">
                            <li>Fotografía tipo carné (JPG o PNG, hasta <?= MAX_FOTO_BYTES / 1048576 ?> MB)</li>
                            <li>Comprobante de pago de inscripción (PDF, JPG o PNG)</li>
                        </ul>
                    </div>
                </div>
            <?php endif; ?>

            <?php if ($estado === 'PENDIENTE_EXAMEN' && $examen['fecha']): ?>
                <div class="fecha-examen mb-3">
                    <div class="small text-uppercase fw-semibold text-secondary">Fecha del examen de admisión</div>
                    <div class="fs-5 fw-bold text-istms"><?= e(ucfirst(fechaExamenTexto($examen))) ?></div>
                    <?php if ($examen['habilitado']): ?>
                        <div class="small text-secondary">Ingrese con el usuario y la contraseña que le entregue el Instituto para la plataforma.</div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <?php if ($pBoton): ?>
                <a href="<?= e($pRuta) ?>" <?= preg_match('#^https?://#', (string) $pRuta) ? 'target="_blank" rel="noopener"' : '' ?> class="btn btn-<?= $pColor === 'warning' ? 'warning' : ($pColor === 'success' ? 'success' : 'primary') ?> btn-lg"><?= e($pBoton) ?> &rarr;</a>
            <?php endif; ?>
        </section>

        <!-- Otras acciones disponibles -->
        <?php if ($ins): ?>
            <section class="tarjeta p-4 mb-4">
                <h2 class="h6 fw-bold text-istms mb-3">Mis documentos y trámites</h2>
                <div class="row g-3">
                    <div class="col-sm-6 col-xl-4">
                        <a class="acceso-rapido" href="hoja.php"><strong>Hoja de inscripción</strong><span>Ver o imprimir</span></a>
                    </div>
                    <?php if ($ficha): ?>
                        <div class="col-sm-6 col-xl-4">
                            <a class="acceso-rapido" href="ficha_ver.php"><strong>Ficha socioeconómica</strong><span><?= $fichaOk ? 'Completa · ver o imprimir' : 'Debe actualizarla' ?></span></a>
                        </div>
                    <?php endif; ?>
                    <?php if ($estado === 'APROBADA' && !$matriculado): ?>
                        <div class="col-sm-6 col-xl-4">
                            <a class="acceso-rapido" href="ficha.php"><strong><?= $ficha ? 'Actualizar ficha' : 'Llenar ficha' ?></strong><span>Socioeconómica</span></a>
                        </div>
                        <div class="col-sm-6 col-xl-4">
                            <a class="acceso-rapido" href="prematricula.php"><strong>Pre-matrícula</strong><span><?= $sol ? e(ESTADOS_SOLICITUD[$sol['estado']][0]) : 'Sin iniciar' ?></span></a>
                        </div>
                    <?php endif; ?>
                    <?php if ($sol && $sol['estado'] !== 'RECHAZADA'): ?>
                        <div class="col-sm-6 col-xl-4">
                            <a class="acceso-rapido" target="_blank" rel="noopener" href="formato.php?id=<?= (int) $sol['id_solicitud'] ?>&doc=matricula"><strong>Formulario de matrícula</strong><span>Vista previa</span></a>
                        </div>
                    <?php endif; ?>
                </div>
            </section>

            <section class="tarjeta p-4">
                <h2 class="h6 fw-bold text-istms">Historial del trámite</h2>
                <?php if (!$historial): ?>
                    <p class="text-secondary small mb-0">Sin movimientos.</p>
                <?php else: ?>
                    <ul class="historial">
                        <?php foreach ($historial as $h): ?>
                            <li>
                                <div class="small text-secondary"><?= e(fechaHora($h['fecha'])) ?> · <?= e($h['actor']) ?></div>
                                <div class="fw-semibold"><?= e($h['accion']) ?></div>
                                <?php if ($h['detalle']): ?><div class="small"><?= e($h['detalle']) ?></div><?php endif; ?>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </section>
        <?php endif; ?>
    </div>

    <!-- Mis datos -->
    <aside class="col-lg-4">
        <section class="tarjeta p-4 text-center mb-4">
            <?php if ($ins): ?>
                <img src="<?= url('archivo.php?tipo=foto&id=' . $idIns) ?>" alt="" class="avatar-foto mb-3" onerror="this.outerHTML='<div class=&quot;avatar-iniciales mx-auto mb-3&quot;><?= e($iniciales) ?></div>'">
            <?php else: ?>
                <div class="avatar-iniciales mx-auto mb-3"><?= e($iniciales) ?></div>
            <?php endif; ?>
            <div class="fw-bold"><?= e($nombre) ?></div>
            <div class="text-secondary small mb-3"><?= e($cuenta['numero_documento']) ?></div>
            <dl class="text-start small mb-0 datos-postulante">
                <dt>Carrera</dt>
                <dd><?= !empty($ins['carrera']) ? e($ins['carrera']) : '<span class="text-secondary">Se elige en la pre-matrícula</span>' ?></dd>
                <?php if ($ins && $ins['nota_examen'] !== null): ?>
                    <dt>Nota del examen de admisión</dt><dd><?= number_format((float) $ins['nota_examen'], 2) ?></dd>
                <?php endif; ?>
                <?php if ($ins): ?>
                    <dt>Correo</dt><dd class="text-break"><?= e($ins['correo']) ?></dd>
                    <dt>Celular</dt><dd><?= e($ins['telefono_celular']) ?></dd>
                <?php endif; ?>
            </dl>
        </section>
        <section class="tarjeta p-3">
            <div class="d-grid gap-2">
                <a href="clave.php" class="btn btn-sm btn-outline-secondary">Cambiar contraseña</a>
                <a href="<?= url('index.php') ?>" class="btn btn-sm btn-outline-secondary">Página principal</a>
            </div>
            <p class="small text-secondary mt-3 mb-0">¿Dudas sobre su trámite? Acérquese a Secretaría con su documento de identidad.</p>
        </section>
    </aside>
</div>
<?php finPagina(); ?>
