<?php
declare(strict_types=1);

/**
 * SOLICITUDES DE PRE-MATRÍCULA Y MATRÍCULA
 * Selección de período, asignaturas habilitadas, carga de documentos y envío a Secretaría.
 * La usan postulante/prematricula.php y estudiante/matricula.php.
 */

require_once __DIR__ . '/../config/funciones.php';

function solicitudDocumentos(int $id): array
{
    $q = conexion()->prepare('SELECT * FROM solicitud_documento WHERE id_solicitud = ?');
    $q->execute([$id]);
    $r = [];
    foreach ($q as $d) {
        $r[$d['tipo']] = $d;
    }
    return $r;
}

function solicitudAsignaturas(int $id): array
{
    $q = conexion()->prepare('SELECT a.*, p.nombre_periodo FROM solicitud_asignatura sa
        JOIN asignatura a ON a.id_asignatura = sa.id_asignatura
        LEFT JOIN periodo p ON p.id_periodo = a.id_periodo
        WHERE sa.id_solicitud = ? ORDER BY a.id_periodo, a.nombre_asig');
    $q->execute([$id]);
    return $q->fetchAll();
}

/**
 * Asignaturas disponibles para un período académico y carrera:
 * las asignaturas vigentes de la carrera cuyos niveles (tabla periodo) estén habilitados.
 */
function ofertaPeriodo(int $idPeriodoac, int $idEspecialidad): array
{
    $q = conexion()->prepare("SELECT a.*, p.nombre_periodo, pre.nombre_asig AS nombre_prerequisito
        FROM asignatura a
        JOIN periodo p ON p.id_periodo = a.id_periodo AND p.habilitado = 'SI'
        LEFT JOIN asignatura pre ON pre.id_asignatura = a.prerequisito
        WHERE a.id_especialidad = ? AND a.vigente = 'SI'
        ORDER BY a.id_periodo, a.nombre_asig");
    $q->execute([$idEspecialidad]);
    return $q->fetchAll();
}

/** ¿Secretaría habilitó ese nivel (período) y tiene asignaturas vigentes para la carrera? */
function hayOfertaNivel(int $idEspecialidad, int $nivel): bool
{
    foreach (ofertaPeriodo(0, $idEspecialidad) as $a) {
        if ((int) $a['id_periodo'] === $nivel) {
            return true;
        }
    }
    return false;
}

/**
 * Las asignaturas de la solicitud son las que ofrece el período (nivel) de la carrera;
 * el postulante o estudiante no las elige. Devuelve los ids asignados.
 */
function sincronizarAsignaturas(int $idSolicitud, int $idEspecialidad, int $nivel): array
{
    $ids = [];
    foreach (ofertaPeriodo(0, $idEspecialidad) as $a) {
        if ((int) $a['id_periodo'] === $nivel) {
            $ids[] = (int) $a['id_asignatura'];
        }
    }
    $pdo = conexion();
    $pdo->prepare('DELETE FROM solicitud_asignatura WHERE id_solicitud = ?')->execute([$idSolicitud]);
    $ins = $pdo->prepare('INSERT INTO solicitud_asignatura (id_solicitud, id_asignatura) VALUES (?, ?)');
    foreach ($ids as $idA) {
        $ins->execute([$idSolicitud, $idA]);
    }
    return $ids;
}

/** Borra una solicitud en borrador con sus documentos */
function descartarBorrador(int $idSolicitud): void
{
    foreach (solicitudDocumentos($idSolicitud) as $d) {
        borrarArchivo($d['archivo']);
    }
    conexion()->prepare("DELETE FROM solicitud_matricula WHERE id_solicitud = ? AND estado = 'BORRADOR'")->execute([$idSolicitud]);
}

/** Tabla de documentos de una solicitud (para el panel y para Secretaría) */
function tablaDocumentos(array $requeridos, array $subidos, bool $editable, array $excluir = []): void
{
    $requeridos = array_diff_key($requeridos, array_flip($excluir));
    ?>
<div class="table-responsive">
<table class="table align-middle mb-0">
    <thead class="table-light"><tr><th>Documento</th><th>Archivo cargado</th><?= $editable ? '<th style="width:40%">Subir / reemplazar</th>' : '' ?></tr></thead>
    <tbody>
    <?php foreach ($requeridos as $tipo => [$nombre, $oblig]): $doc = $subidos[$tipo] ?? null; ?>
        <tr>
            <td><?= e($nombre) ?> <?= $oblig ? '<span class="text-danger">*</span>' : '<span class="text-secondary small">(opcional)</span>' ?></td>
            <td>
                <?php if ($doc): ?>
                    <a href="<?= url('archivo.php?tipo=doc&id=' . (int) $doc['id_documento']) ?>" target="_blank" rel="noopener">
                        <?= e($doc['nombre_original']) ?></a>
                    <div class="small text-secondary"><?= e(fechaHora($doc['fecha'])) ?></div>
                <?php else: ?>
                    <span class="text-secondary">— Sin archivo —</span>
                <?php endif; ?>
            </td>
            <?php if ($editable): ?>
                <td><input type="file" class="form-control form-control-sm" name="doc_<?= e($tipo) ?>" accept=".pdf,.jpg,.jpeg,.png"></td>
            <?php endif; ?>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
</div>
<?php
}

/**
 * Página completa del trámite. $c:
 *  tipo, campo (id_inscripcion|id_estudiante), id, id_especialidad, carrera, nivel, documentos,
 *  ficha_ok, ficha_url, actor, volver, titulo, bloqueo (string|null), periodos_excluir (ids),
 *  id_estudiante (para la bitácora), id_inscripcion, elegir_carrera (bool)
 */
function paginaSolicitud(array $c): void
{
    $pdo = conexion();
    $campo = $c['campo'];
    $niveles = niveles();
    $errores = [];

    // Solicitud vigente (la más reciente que no esté rechazada; si todas lo están, la última)
    $q = $pdo->prepare("SELECT s.*, pa.nombre_periac, pa.activo, pa.f_fin, es.nombre AS carrera_sol FROM solicitud_matricula s
        JOIN periodo_academico pa ON pa.id_periodoac = s.id_periodoac
        JOIN especialidad es ON es.id_especialidad = s.id_especialidad
        WHERE s.{$campo} = ? AND s.tipo = ? ORDER BY (s.estado = 'RECHAZADA'), s.id_solicitud DESC LIMIT 1");
    $q->execute([$c['id'], $c['tipo']]);
    $sol = $q->fetch() ?: null;
    // Para estudiantes que continúan, una solicitud de un período ya cerrado no es la vigente
    $idsAbiertos = array_map(fn($p) => (int) $p['id_periodoac'], periodosAbiertos());
    if ($sol && $c['tipo'] === 'MATRICULA' && !in_array((int) $sol['id_periodoac'], $idsAbiertos, true)) {
        $sol = null;
    }

    // Un borrador cuyo nivel ya no está habilitado se descarta y se vuelve a elegir carrera y período
    if ($sol && $sol['estado'] === 'BORRADOR' && !hayOfertaNivel((int) $sol['id_especialidad'], (int) $sol['nivel'])) {
        descartarBorrador((int) $sol['id_solicitud']);
        flash('warning', 'Secretaría todavía no habilita <strong>' . e(niveles()[(int) $sol['nivel']] ?? 'el período')
            . '</strong> de <strong>' . e($sol['carrera_sol']) . '</strong>. Su pre-matrícula no enviada se reinició: '
            . 'elija otra carrera o espere a que Secretaría lo habilite.');
        $sol = null;
    }

    $editable = $sol && in_array($sol['estado'], ['BORRADOR', 'OBSERVADA'], true);

    // Períodos donde se puede iniciar una solicitud
    $usados = $pdo->prepare("SELECT id_periodoac FROM solicitud_matricula WHERE {$campo} = ?");
    $usados->execute([$c['id']]);
    $excluir = array_merge(array_map('intval', $usados->fetchAll(PDO::FETCH_COLUMN)), $c['periodos_excluir']);
    $disponibles = array_values(array_filter(periodosAbiertos(), fn($p) => !in_array((int) $p['id_periodoac'], $excluir, true)));

    /* ------------------- ACCIONES ------------------- */
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        validarCsrf();
        $accion = (string) ($_POST['accion'] ?? '');

        if ($accion === 'crear' && !$c['bloqueo'] && (!$sol || $sol['estado'] === 'RECHAZADA')) {
            $idPer = (int) ($_POST['id_periodoac'] ?? 0);
            $per = array_values(array_filter($disponibles, fn($p) => (int) $p['id_periodoac'] === $idPer));
            if (!$per) {
                flash('danger', 'Seleccione un período académico disponible.');
                redirigir($_SERVER['REQUEST_URI']);
            }
            $idEsp = (int) $c['id_especialidad'];
            if (!empty($c['elegir_carrera'])) {
                $idEsp = (int) ($_POST['id_especialidad'] ?? 0);
                $vig = array_filter(especialidadesVigentes(), fn($x) => (int) $x['id_especialidad'] === $idEsp);
                if (!$vig) {
                    flash('danger', 'Seleccione la carrera.');
                    redirigir($_SERVER['REQUEST_URI']);
                }
            }
            $oferta = ofertaPeriodo($idPer, $idEsp);
            if (!hayOfertaNivel($idEsp, (int) $c['nivel'])) {
                flash('warning', 'Secretaría todavía no habilita <strong>' . e($niveles[(int) $c['nivel']] ?? 'el período')
                    . '</strong> para esa carrera. No puede continuar hasta que lo habilite.');
                redirigir($_SERVER['REQUEST_URI']);
            }
            $pdo->beginTransaction();
            $pdo->prepare("INSERT INTO solicitud_matricula (tipo, {$campo}, id_periodoac, id_especialidad, nivel, estado)
                           VALUES (?, ?, ?, ?, ?, 'BORRADOR')")
                ->execute([$c['tipo'], $c['id'], $idPer, $idEsp, $c['nivel']]);
            $idSol = (int) $pdo->lastInsertId();
            if ($c['tipo'] === 'PREMATRICULA') {
                $pdo->prepare('UPDATE inscripciones SET id_especialidad = ? WHERE id_inscipcion = ?')->execute([$idEsp, $c['id']]);
            }
            $nombreEsp = (string) $pdo->query('SELECT nombre FROM especialidad WHERE id_especialidad = ' . $idEsp)->fetchColumn();
            $ins = $pdo->prepare('INSERT INTO solicitud_asignatura (id_solicitud, id_asignatura) VALUES (?, ?)');
            foreach ($oferta as $a) {
                if ((int) $a['id_periodo'] === (int) $c['nivel']) {
                    $ins->execute([$idSol, $a['id_asignatura']]);
                }
            }
            bitacora(($c['tipo'] === 'PREMATRICULA' ? 'Pre-matrícula' : 'Matrícula') . ' iniciada', $c['actor'],
                $c['id_inscripcion'] ?? null, $c['id_estudiante'] ?? null, $idSol, 'Período: ' . $per[0]['nombre_periac'] . ' · Carrera: ' . $nombreEsp);
            $pdo->commit();
            flash('success', 'Período seleccionado. Revise las asignaturas, cargue sus documentos y envíe la solicitud.');
            redirigir($_SERVER['REQUEST_URI']);
        }

        if ($accion === 'descartar' && $sol && $sol['estado'] === 'BORRADOR') {
            descartarBorrador((int) $sol['id_solicitud']);
            flash('info', 'Se descartó el borrador. Puede elegir nuevamente ' . (!empty($c['elegir_carrera']) ? 'la carrera y el período.' : 'el período.'));
            redirigir($_SERVER['REQUEST_URI']);
        }

        if (in_array($accion, ['guardar', 'enviar'], true) && $editable) {
            $idSol = (int) $sol['id_solicitud'];
            // Las asignaturas no las elige el solicitante: son las que ofrece el período
            $elegidas = [];

            // Documentos
            $nuevos = [];
            foreach ($c['documentos'] as $tipo => [$nombre]) {
                if (archivoSubido('doc_' . $tipo)) {
                    try {
                        $nuevos[$tipo] = guardarArchivo($_FILES['doc_' . $tipo], 'solicitudes/' . $idSol,
                            ['application/pdf', 'image/jpeg', 'image/png'], MAX_DOCUMENTO_BYTES, $nombre);
                    } catch (RuntimeException $ex) {
                        $errores[] = $ex->getMessage();
                    }
                }
            }

            $pdo->beginTransaction();
            $elegidas = sincronizarAsignaturas($idSol, (int) $sol['id_especialidad'], (int) $sol['nivel']);
            $anteriores = solicitudDocumentos($idSol);
            $up = $pdo->prepare('INSERT INTO solicitud_documento (id_solicitud, tipo, archivo, nombre_original, mime, tamano)
                VALUES (?, ?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE archivo = VALUES(archivo), nombre_original = VALUES(nombre_original),
                mime = VALUES(mime), tamano = VALUES(tamano), fecha = NOW()');
            foreach ($nuevos as $tipo => $a) {
                $up->execute([$idSol, $tipo, $a['ruta'], $a['nombre'], $a['mime'], $a['tamano']]);
            }
            $pdo->commit();
            foreach ($nuevos as $tipo => $a) {
                if (isset($anteriores[$tipo])) {
                    borrarArchivo($anteriores[$tipo]['archivo']);
                }
            }

            if ($accion === 'enviar' && !$errores) {
                $docs = solicitudDocumentos($idSol);
                if (!hayOfertaNivel((int) $sol['id_especialidad'], (int) $sol['nivel'])) {
                    $errores[] = 'Secretaría todavía no habilita ' . ($niveles[(int) $sol['nivel']] ?? 'su período') . '. No puede enviar la solicitud.';
                } elseif (!$elegidas) {
                    $errores[] = 'El período no tiene asignaturas vigentes. Consulte en Secretaría.';
                }
                foreach ($c['documentos'] as $tipo => [$nombre, $oblig]) {
                    if ($oblig && !isset($docs[$tipo])) {
                        $errores[] = "Falta cargar: {$nombre}.";
                    }
                }
                if (!$c['ficha_ok']) {
                    $errores[] = 'Complete o actualice su ficha socioeconómica antes de enviar.';
                }
                if (($_POST['revise_formatos'] ?? '') !== '1') {
                    $errores[] = 'Revise el Formulario de matrícula y la Solicitud de ingreso y confirme que sus datos son correctos.';
                }
                if (!$errores) {
                    $pdo->prepare("UPDATE solicitud_matricula SET estado = 'PENDIENTE_REVISION', fecha_envio = NOW() WHERE id_solicitud = ?")
                        ->execute([$idSol]);
                    bitacora(($c['tipo'] === 'PREMATRICULA' ? 'Pre-matrícula' : 'Matrícula') . ' enviada a revisión', $c['actor'],
                        $c['id_inscripcion'] ?? null, $c['id_estudiante'] ?? null, $idSol,
                        count($elegidas) . ' asignatura(s) y ' . count($docs) . ' documento(s).');
                    flash('success', 'Su solicitud fue enviada. Secretaría revisará la información y los documentos.');
                    redirigir($c['volver']);
                }
            }

            if ($errores) {
                flash('danger', '<strong>No se pudo enviar todavía:</strong><ul class="mb-0">'
                    . implode('', array_map(fn($x) => '<li>' . e($x) . '</li>', $errores)) . '</ul>');
            } else {
                flash('success', 'Cambios guardados.');
            }
            redirigir($_SERVER['REQUEST_URI']);
        }

        redirigir($_SERVER['REQUEST_URI']);
    }

    /* ------------------- VISTA ------------------- */
    echo mostrarFlash();
    ?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h1 class="h4 fw-bold text-istms mb-0"><?= e($c['titulo']) ?></h1>
        <?php $carreraVista = ($sol && $sol['estado'] !== 'RECHAZADA') ? $sol['carrera_sol'] : (!empty($c['elegir_carrera']) ? '' : $c['carrera']); ?>
        <div class="text-secondary"><?= $carreraVista ? e($carreraVista) . ' · ' : '' ?><?= e($niveles[$c['nivel']] ?? ('Nivel ' . $c['nivel'])) ?></div>
    </div>
    <a href="<?= e($c['volver']) ?>" class="btn btn-outline-secondary btn-sm">&larr; Volver al panel</a>
</div>

<?php if ($c['bloqueo'] && (!$sol || $sol['estado'] === 'RECHAZADA')): ?>
    <div class="alert alert-warning"><?= $c['bloqueo'] ?></div>
<?php endif; ?>

<?php if ($sol && $sol['estado'] === 'RECHAZADA'): ?>
    <div class="alert alert-danger">
        Su solicitud para <strong><?= e($sol['nombre_periac']) ?></strong> fue rechazada.
        <?php if ($sol['observacion']): ?><br>Motivo: <?= e($sol['observacion']) ?><?php endif; ?>
    </div>
<?php endif; ?>

<?php if (!$c['bloqueo'] && (!$sol || $sol['estado'] === 'RECHAZADA')): ?>
    <div class="tarjeta p-4">
        <h2 class="h5 fw-bold"><?= !empty($c['elegir_carrera']) ? 'Seleccione la carrera y el período académico' : 'Seleccione el período académico' ?></h2>
        <?php
        $nomNivel = $niveles[(int) $c['nivel']] ?? 'el período';
        $carrerasOk = [];
        if (!empty($c['elegir_carrera'])) {
            foreach (especialidadesVigentes() as $es) {
                $es['ok'] = hayOfertaNivel((int) $es['id_especialidad'], (int) $c['nivel']);
                $carrerasOk[] = $es;
            }
            $hayCarrera = (bool) array_filter($carrerasOk, fn($x) => $x['ok']);
        } else {
            $hayCarrera = hayOfertaNivel((int) $c['id_especialidad'], (int) $c['nivel']);
        }
        ?>
        <?php if (!$disponibles): ?>
            <p class="text-secondary mb-0">No hay períodos académicos abiertos para matrícula en este momento.</p>
        <?php elseif (!$hayCarrera): ?>
            <div class="alert alert-warning mb-0">Secretaría todavía no habilita <strong><?= e($nomNivel) ?></strong>
                <?= !empty($c['elegir_carrera']) ? 'en ninguna carrera' : 'de su carrera' ?>. No puede continuar hasta que lo habilite; vuelva a ingresar más tarde.</div>
        <?php else: ?>
            <form method="post" class="row g-3 align-items-end">
                <?= campoCsrf() ?><input type="hidden" name="accion" value="crear">
                <?php if (!empty($c['elegir_carrera'])): ?>
                    <div class="col-12">
                        <label class="form-label" for="id_especialidad">Carrera</label>
                        <select class="form-select" name="id_especialidad" id="id_especialidad" required>
                            <option value="">Seleccione una carrera</option>
                            <?php foreach ($carrerasOk as $es): ?>
                                <option value="<?= (int) $es['id_especialidad'] ?>" <?= $es['ok'] ? '' : 'disabled' ?>
                                    <?= $es['ok'] && (int) $c['id_especialidad'] === (int) $es['id_especialidad'] ? 'selected' : '' ?>>
                                    <?= e($es['nombre']) ?> — <?= e($es['titulo_otorga']) ?><?= $es['ok'] ? '' : ' (aún no habilitada)' ?></option>
                            <?php endforeach; ?>
                        </select>
                        <div class="form-text">Las carreras marcadas «aún no habilitada» no tienen <?= e($nomNivel) ?> habilitado por Secretaría.</div>
                    </div>
                <?php endif; ?>
                <div class="col-md-8">
                    <label class="form-label" for="id_periodoac">Período académico</label>
                    <select class="form-select" name="id_periodoac" id="id_periodoac" required>
                        <?php foreach ($disponibles as $p): ?>
                            <option value="<?= (int) $p['id_periodoac'] ?>"><?= e($p['nombre_periac']) ?>
                                <?= $p['f_inicio'] ? ' (' . e(date('d/m/Y', strtotime($p['f_inicio']))) . ' – ' . e(date('d/m/Y', strtotime((string) $p['f_fin']))) . ')' : '' ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-4"><button class="btn btn-primary w-100">Continuar</button></div>
                <?php if ($c['tipo'] === 'MATRICULA'): ?>
                    <div class="col-12 d-flex flex-wrap gap-2 align-items-center">
                        <span class="small text-secondary">Formularios que le corresponde aplicar:</span>
                        <a class="btn btn-sm btn-outline-primary vista-formato" data-doc="matricula" target="_blank" rel="noopener" href="#">Formulario de matrícula</a>
                        <a class="btn btn-sm btn-outline-primary vista-formato" data-doc="solicitud" target="_blank" rel="noopener" href="#">Solicitud de ingreso</a>
                    </div>
                    <script>
                        (function () {
                            const sel = document.getElementById('id_periodoac');
                            const act = () => document.querySelectorAll('.vista-formato').forEach((a) => {
                                a.href = 'formato.php?periodo=' + encodeURIComponent(sel.value) + '&doc=' + a.dataset.doc;
                            });
                            sel.addEventListener('change', act);
                            act();
                        })();
                    </script>
                <?php endif; ?>
            </form>
        <?php endif; ?>
    </div>
<?php endif; ?>

<?php if ($sol && $sol['estado'] !== 'RECHAZADA'):
    $idSol = (int) $sol['id_solicitud'];
    // Mientras se puede editar, la lista se mantiene igual a lo que ofrece el período
    if ($editable) {
        sincronizarAsignaturas($idSol, (int) $sol['id_especialidad'], (int) $sol['nivel']);
    }
    $listaAsig = solicitudAsignaturas($idSol);
    $docs = solicitudDocumentos($idSol);
    ?>
    <div class="tarjeta p-4 mb-3">
        <div class="d-flex flex-wrap justify-content-between gap-2">
            <div>
                <div class="small text-secondary">Período académico</div>
                <div class="h5 fw-bold mb-0"><?= e($sol['nombre_periac']) ?></div>
            </div>
            <div class="text-md-end">
                <div class="small text-secondary">Estado</div>
                <?= insignia($sol['estado'], ESTADOS_SOLICITUD) ?>
                <?php if ($sol['fecha_envio']): ?><div class="small text-secondary">Enviada: <?= e(fechaHora($sol['fecha_envio'])) ?></div><?php endif; ?>
            </div>
        </div>
        <?php if ($sol['estado'] === 'BORRADOR'): ?>
            <form method="post" class="mt-3" data-confirmar="¿Volver a elegir <?= !empty($c['elegir_carrera']) ? 'la carrera y el período' : 'el período' ?>? Se descartará este borrador.">
                <?= campoCsrf() ?><input type="hidden" name="accion" value="descartar">
                <button class="btn btn-sm btn-outline-secondary">&larr; Cambiar <?= !empty($c['elegir_carrera']) ? 'carrera o período' : 'período' ?></button>
            </form>
        <?php endif; ?>
        <?php if ($sol['estado'] === 'OBSERVADA' && $sol['observacion']): ?>
            <div class="alert alert-warning mt-3 mb-0"><strong>Observación de Secretaría:</strong> <?= e($sol['observacion']) ?>
                <br>Corrija lo indicado y vuelva a enviar.</div>
        <?php elseif ($sol['estado'] === 'PENDIENTE_REVISION'): ?>
            <div class="alert alert-info mt-3 mb-0">Su solicitud está en revisión. Le avisaremos aquí cuando Secretaría la apruebe u observe.</div>
        <?php elseif ($sol['estado'] === 'APROBADA'): ?>
            <div class="alert alert-success mt-3 mb-0"><strong>¡Matrícula aprobada!</strong> Ya consta como estudiante matriculado en este período.</div>
        <?php endif; ?>
    </div>

    <?php if ($editable): ?><form method="post" enctype="multipart/form-data"><?= campoCsrf() ?><?php endif; ?>

    <div class="tarjeta p-4 mb-3">
        <h2 class="h5 fw-bold">Asignaturas</h2>
        <?php if (!$listaAsig): ?>
            <div class="alert alert-warning mb-0">Secretaría todavía no habilita
                <strong><?= e($niveles[(int) $sol['nivel']] ?? 'su período') ?></strong>. Consulte en Secretaría.</div>
        <?php else: ?>
            <p class="small text-secondary">Asignaturas que ofrece <strong><?= e($niveles[(int) $sol['nivel']] ?? 'el período') ?></strong>
                de su carrera, habilitadas por Secretaría. Se incluyen automáticamente en su matrícula.</p>
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead class="table-light"><tr><th style="width:50px">N.º</th><th>Asignatura</th><th>Nivel</th></tr></thead>
                    <tbody>
                    <?php foreach ($listaAsig as $i => $a): ?>
                        <tr>
                            <td class="text-secondary"><?= $i + 1 ?></td>
                            <td><?= e($a['nombre_asig']) ?></td>
                            <td class="small"><?= e($a['nombre_periodo']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>

    <?php if (isset($c['documentos']['pago_matricula'])): $pago = $docs['pago_matricula'] ?? null; ?>
        <div class="tarjeta p-4 mb-3">
            <h2 class="h5 fw-bold">Pago de matrícula <span class="text-danger">*</span></h2>
            <p class="small text-secondary">Cargue la foto o el documento del pago realizado (depósito, transferencia o comprobante). JPG, PNG o PDF de hasta 5 MB.</p>
            <div class="row g-3 align-items-start">
                <div class="col-md-5">
                    <?php if ($pago):
                        $urlPago = url('archivo.php?tipo=doc&id=' . (int) $pago['id_documento']); ?>
                        <?php if (str_starts_with($pago['mime'], 'image/')): ?>
                            <a href="<?= $urlPago ?>" target="_blank" rel="noopener"><img src="<?= $urlPago ?>" alt="Pago de matrícula" class="img-fluid rounded border" style="max-height:220px"></a>
                        <?php else: ?>
                            <a href="<?= $urlPago ?>" target="_blank" rel="noopener" class="btn btn-outline-primary btn-sm">Ver PDF del pago</a>
                        <?php endif; ?>
                        <div class="small text-secondary mt-1"><?= e($pago['nombre_original']) ?> · <?= e(fechaHora($pago['fecha'])) ?></div>
                    <?php else: ?>
                        <div class="border rounded p-4 text-center text-secondary bg-light">Aún no ha cargado el pago</div>
                    <?php endif; ?>
                </div>
                <?php if ($editable): ?>
                    <div class="col-md-7">
                        <label class="form-label" for="doc_pago_matricula"><?= $pago ? 'Reemplazar el archivo del pago' : 'Seleccione la imagen o el documento del pago' ?></label>
                        <input type="file" class="form-control" id="doc_pago_matricula" name="doc_pago_matricula" accept=".pdf,.jpg,.jpeg,.png,image/*,application/pdf">
                        <img id="previaPago" class="img-fluid rounded border mt-2 d-none" style="max-height:220px" alt="Vista previa del pago">
                        <div class="form-text">Se guarda al pulsar «Guardar cambios» o «Enviar solicitud a revisión».</div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>

    <?php if (array_diff_key($c['documentos'], ['pago_matricula' => 1])): ?>
        <div class="tarjeta p-4 mb-3">
            <h2 class="h5 fw-bold">Documentos</h2>
            <?php if ($editable): ?><p class="small text-secondary">PDF, JPG o PNG de hasta 5 MB cada uno.</p><?php endif; ?>
            <?php tablaDocumentos($c['documentos'], $docs, $editable, ['pago_matricula']); ?>
        </div>
    <?php endif; ?>

    <div class="tarjeta p-4 mb-3">
        <h2 class="h5 fw-bold">Ficha socioeconómica</h2>
        <?php if ($c['ficha_ok']): ?>
            <p class="mb-0"><span class="badge bg-success">Completa</span>
                <a href="<?= e($c['ficha_url']) ?>" class="ms-2">Revisar o actualizar</a></p>
        <?php else: ?>
            <p class="mb-0"><span class="badge bg-warning text-dark">Pendiente</span>
                Debe <a href="<?= e($c['ficha_url']) ?>">llenar o actualizar su ficha socioeconómica</a> antes de enviar la solicitud.
                <span class="small text-secondary">(Guarde primero sus cambios de esta página.)</span></p>
        <?php endif; ?>
    </div>

    <div class="tarjeta p-4 mb-3">
        <h2 class="h5 fw-bold">Formulario de matrícula y Solicitud de ingreso</h2>
        <p class="small text-secondary">Se llenan automáticamente con la carrera, el período académico y las asignaturas que ofrece el período,
            y con los datos que ya registró.</p>
        <div class="d-flex flex-wrap gap-2">
            <a class="btn btn-outline-primary" target="_blank" rel="noopener" href="formato.php?id=<?= $idSol ?>&doc=matricula">Previsualizar formulario de matrícula</a>
            <a class="btn btn-outline-primary" target="_blank" rel="noopener" href="formato.php?id=<?= $idSol ?>&doc=solicitud">Previsualizar solicitud de ingreso</a>
        </div>
        <?php if ($editable): ?>
            <div class="form-check mt-3">
                <input class="form-check-input" type="checkbox" name="revise_formatos" value="1" id="revise_formatos">
                <label class="form-check-label" for="revise_formatos">Revisé el formulario de matrícula y la solicitud de ingreso; mis datos son correctos.</label>
            </div>
        <?php endif; ?>
    </div>

    <?php if ($editable): ?>
        <div class="d-flex flex-column flex-md-row gap-2">
            <button name="accion" value="guardar" class="btn btn-outline-primary">Guardar cambios</button>
            <button name="accion" value="enviar" class="btn btn-success flex-md-fill"
                    onclick="return confirm('¿Enviar la solicitud a Secretaría? No podrá modificarla mientras esté en revisión.')">
                Enviar solicitud a revisión</button>
        </div>
        </form>
        <?php if ($sol['estado'] === 'BORRADOR'): ?>
            <form method="post" class="mt-2 text-end" data-confirmar="¿Descartar este borrador y elegir otro período?">
                <?= campoCsrf() ?><button name="accion" value="descartar" class="btn btn-link btn-sm text-danger">Descartar y elegir otro período</button>
            </form>
        <?php endif; ?>
        <script>
            (function () {
                const f = document.getElementById('doc_pago_matricula'), img = document.getElementById('previaPago');
                if (!f) return;
                f.addEventListener('change', () => {
                    const a = f.files[0];
                    const ok = a && /^image\//.test(a.type);
                    img.classList.toggle('d-none', !ok);
                    if (ok) img.src = URL.createObjectURL(a);
                });
            })();
        </script>
    <?php endif; ?>
<?php endif;
}
