<?php
declare(strict_types=1);

/**
 * REVISIÓN DE UNA PRE-MATRÍCULA O MATRÍCULA
 * Al aprobar: (pre-matrícula) se crea el estudiante; en ambos casos se registra la matrícula y sus asignaturas.
 */

require_once __DIR__ . '/comun.php';
require_once __DIR__ . '/../comun/tramite.php';
require_once __DIR__ . '/../comun/ficha.php';

$cuenta = exigirAdmin();
$pdo = conexion();
$id = (int) ($_GET['id'] ?? 0);

function cargarSolicitud(int $id): ?array
{
    $q = conexion()->prepare('SELECT s.*, pa.nombre_periac, e.nombre AS carrera, u.nombre AS revisor
        FROM solicitud_matricula s
        JOIN periodo_academico pa ON pa.id_periodoac = s.id_periodoac
        JOIN especialidad e ON e.id_especialidad = s.id_especialidad
        LEFT JOIN usuarios u ON u.id_usuario = s.id_usuario_revisa
        WHERE s.id_solicitud = ?');
    $q->execute([$id]);
    return $q->fetch() ?: null;
}

/** Crea (o reutiliza) el estudiante a partir de la inscripción. Devuelve id_estudiante. */
function crearEstudianteDesdeInscripcion(array $ins): int
{
    $pdo = conexion();
    $q = $pdo->prepare('SELECT id_estudiante FROM estudiante WHERE numero_documento = ?');
    $q->execute([$ins['numero_documento']]);
    if ($idEx = $q->fetchColumn()) {
        return (int) $idEx;
    }

    // Código de estudiante: el número de cédula si está libre; si no, el siguiente disponible
    $codigo = ctype_digit($ins['numero_documento']) ? (int) $ins['numero_documento'] : 0;
    if ($codigo > 0) {
        $q = $pdo->prepare('SELECT 1 FROM estudiante WHERE codigo_estudiante = ?');
        $q->execute([$codigo]);
        if ($q->fetchColumn()) {
            $codigo = 0;
        }
    }
    if ($codigo === 0) {
        $codigo = max(9900000000, (int) $pdo->query('SELECT COALESCE(MAX(codigo_estudiante), 0) FROM estudiante')->fetchColumn()) + 1;
    }

    $pdo->prepare('INSERT INTO estudiante (nombre_1, nombre_2, apellido_1, apellido_2, genero, tipo_documento, numero_documento, clave,
            fecha_nacimento, id_pais, id_provincia, id_canton, direccion, telefono_fijo, telefono_celular, correo, correo_institucional,
            telefono_referencia, nombre_referencia, parentesco, referencia_direccion, celular_referencia, codigo_estudiante)
        VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,\'\',?,?,?,?,?,?)')
        ->execute([
            $ins['nombre_1'], $ins['nombre_2'], $ins['apellido_1'], $ins['apellido_2'], $ins['genero'], $ins['tipo_documento'],
            $ins['numero_documento'], $ins['clave'], // conserva la contraseña que usa como postulante
            $ins['fecha_nacimento'], $ins['id_pais'], (int) $ins['id_provincia'], (int) $ins['id_canton'], $ins['direccion'],
            $ins['telefono_fijo'], $ins['telefono_celular'], $ins['correo'], $ins['telefono_referencia'], $ins['nombre_referencia'],
            $ins['parentesco'], $ins['referencia_direccion'], $ins['celular_referencia'], $codigo,
        ]);
    $idEst = (int) $pdo->lastInsertId();
    $pdo->prepare('UPDATE estudiante SET correo_institucional = ? WHERE id_estudiante = ?')
        ->execute(['estudiante' . $idEst . '@' . DOMINIO_CORREO, $idEst]);
    return $idEst;
}

function aprobarSolicitud(array $sol, array $cuenta): string
{
    $pdo = conexion();
    $asignaturas = solicitudAsignaturas((int) $sol['id_solicitud']);
    if (!$asignaturas) {
        throw new RuntimeException('La solicitud no tiene asignaturas.');
    }

    $pdo->beginTransaction();
    try {
        if ($sol['tipo'] === 'PREMATRICULA') {
            $q = $pdo->prepare('SELECT * FROM inscripciones WHERE id_inscipcion = ? FOR UPDATE');
            $q->execute([$sol['id_inscripcion']]);
            $ins = $q->fetch();
            $idEst = crearEstudianteDesdeInscripcion($ins);
            $pdo->prepare('UPDATE inscripciones SET id_estudiante = ? WHERE id_inscipcion = ?')->execute([$idEst, $sol['id_inscripcion']]);
            $pdo->prepare('UPDATE solicitud_matricula SET id_estudiante = ? WHERE id_solicitud = ?')->execute([$idEst, $sol['id_solicitud']]);
            // La ficha del postulante pasa a ser la ficha del estudiante
            $q = $pdo->prepare('SELECT 1 FROM ficha_socioeconomica WHERE id_estudiante = ?');
            $q->execute([$idEst]);
            if (!$q->fetchColumn()) {
                $pdo->prepare('UPDATE ficha_socioeconomica SET id_estudiante = ? WHERE id_inscripcion = ?')->execute([$idEst, $sol['id_inscripcion']]);
            }
        } else {
            $idEst = (int) $sol['id_estudiante'];
        }

        $q = $pdo->prepare('SELECT 1 FROM matricula WHERE id_estudiante = ? AND id_periodoac = ?');
        $q->execute([$idEst, $sol['id_periodoac']]);
        if ($q->fetchColumn()) {
            throw new RuntimeException('El estudiante ya tiene una matrícula registrada en este período.');
        }

        $total = array_sum(array_map(fn($a) => (float) $a['costo_asignatura'], $asignaturas));
        $hoy = date('Y-m-d');
        $pdo->prepare("INSERT INTO matricula (id_estudiante, id_especialidad, id_periodoac, beca, fecha_matricula, total_pagar, observacion, id_solicitud)
                       VALUES (?, ?, ?, 0, ?, ?, ?, ?)")
            ->execute([$idEst, $sol['id_especialidad'], $sol['id_periodoac'], $hoy, $total,
                ($sol['tipo'] === 'PREMATRICULA' ? 'Pre-matrícula en línea' : 'Matrícula en línea') . ' N.º ' . $sol['id_solicitud'], $sol['id_solicitud']]);
        $idMat = (int) $pdo->lastInsertId();

        $det = $pdo->prepare('INSERT INTO detalle_matricula (id_estudiante, id_matricula, id_especialidad, id_periodoac, id_asignatura, id_periodo,
                fecha_matricula, costo_asignatura) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
        foreach ($asignaturas as $a) {
            $det->execute([$idEst, $idMat, $sol['id_especialidad'], $sol['id_periodoac'], $a['id_asignatura'], $a['id_periodo'], $hoy, $a['costo_asignatura']]);
        }

        $pdo->prepare("UPDATE solicitud_matricula SET estado = 'APROBADA', observacion = NULL, id_matricula = ?, id_usuario_revisa = ?, fecha_revision = NOW()
                       WHERE id_solicitud = ?")->execute([$idMat, $cuenta['id_usuario'], $sol['id_solicitud']]);
        bitacora(($sol['tipo'] === 'PREMATRICULA' ? 'Pre-matrícula' : 'Matrícula') . ' aprobada: estudiante matriculado', actorAdmin($cuenta),
            $sol['id_inscripcion'] ? (int) $sol['id_inscripcion'] : null, $idEst, (int) $sol['id_solicitud'],
            count($asignaturas) . ' asignatura(s) en ' . $sol['nombre_periac'] . '. Matrícula N.º ' . $idMat . '.');
        $pdo->commit();
    } catch (Throwable $ex) {
        $pdo->rollBack();
        throw $ex;
    }
    return 'Solicitud aprobada. Matrícula N.º ' . $idMat . ' registrada.';
}

$sol = cargarSolicitud($id);
if (!$sol) {
    flash('warning', 'La solicitud no existe.');
    redirigir('solicitudes.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validarCsrf();
    $accion = (string) ($_POST['accion'] ?? '');
    $obs = limpiar($_POST['observacion'] ?? '', 500);

    if ($sol['estado'] === 'PENDIENTE_REVISION' || ($sol['estado'] === 'OBSERVADA' && $accion !== 'observar')) {
        try {
            if ($accion === 'aprobar') {
                flash('success', aprobarSolicitud($sol, $cuenta));
                redirigir('solicitudes.php?tipo=' . $sol['tipo']);
            }
            if (in_array($accion, ['observar', 'rechazar'], true)) {
                if ($obs === '') {
                    throw new RuntimeException('Escriba la observación o el motivo.');
                }
                $nuevo = $accion === 'observar' ? 'OBSERVADA' : 'RECHAZADA';
                $pdo->prepare('UPDATE solicitud_matricula SET estado = ?, observacion = ?, id_usuario_revisa = ?, fecha_revision = NOW() WHERE id_solicitud = ?')
                    ->execute([$nuevo, $obs, $cuenta['id_usuario'], $id]);
                bitacora(($sol['tipo'] === 'PREMATRICULA' ? 'Pre-matrícula' : 'Matrícula') . ($accion === 'observar' ? ' observada' : ' rechazada'),
                    actorAdmin($cuenta), $sol['id_inscripcion'] ? (int) $sol['id_inscripcion'] : null,
                    $sol['id_estudiante'] ? (int) $sol['id_estudiante'] : null, $id, $obs);
                flash('success', 'Solicitud ' . ($accion === 'observar' ? 'observada' : 'rechazada') . '.');
                redirigir('solicitudes.php?tipo=' . $sol['tipo']);
            }
        } catch (RuntimeException $ex) {
            flash('danger', e($ex->getMessage()));
        }
    }
    redirigir('solicitud.php?id=' . $id);
}

// ---------- Datos para la vista ----------
if ($sol['id_inscripcion']) {
    $q = $pdo->prepare('SELECT i.*, i.id_inscipcion AS id_inscripcion FROM inscripciones i WHERE id_inscipcion = ?');
    $q->execute([$sol['id_inscripcion']]);
    $persona = $q->fetch();
} else {
    $q = $pdo->prepare('SELECT * FROM estudiante WHERE id_estudiante = ?');
    $q->execute([$sol['id_estudiante']]);
    $persona = $q->fetch();
}
$ficha = $sol['id_estudiante'] && $sol['tipo'] === 'MATRICULA'
    ? fichaObtener('id_estudiante', (int) $sol['id_estudiante'])
    : fichaObtener('id_inscripcion', (int) $sol['id_inscripcion']);
$docs = solicitudDocumentos($id);
$asignaturas = solicitudAsignaturas($id);
$requeridos = $sol['tipo'] === 'PREMATRICULA' ? DOCS_PREMATRICULA : DOCS_MATRICULA;
$niveles = niveles();

$q = $pdo->prepare('SELECT * FROM bitacora_tramite WHERE id_solicitud = ? ORDER BY fecha DESC, id DESC');
$q->execute([$id]);
$historial = $q->fetchAll();

$anteriores = [];
if ($sol['tipo'] === 'MATRICULA') {
    $q = $pdo->prepare('SELECT m.*, pa.nombre_periac, (SELECT MAX(d.id_periodo) FROM detalle_matricula d WHERE d.id_matricula = m.id_matricula) AS nivel
        FROM matricula m JOIN periodo_academico pa ON pa.id_periodoac = m.id_periodoac WHERE m.id_estudiante = ? ORDER BY pa.orden DESC');
    $q->execute([$sol['id_estudiante']]);
    $anteriores = $q->fetchAll();
}

$tituloTipo = $sol['tipo'] === 'PREMATRICULA' ? 'Pre-matrícula' : 'Matrícula';
inicioAdmin($tituloTipo . ' N.º ' . $id, $cuenta, $sol['tipo'] === 'PREMATRICULA' ? 'prematriculas' : 'matriculas');
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <a href="solicitudes.php?tipo=<?= e($sol['tipo']) ?>" class="btn btn-sm btn-outline-secondary">&larr; Volver a la lista</a>
    <?= insignia($sol['estado'], ESTADOS_SOLICITUD) ?>
</div>

<div class="row g-4">
    <div class="col-xl-8">
        <div class="tarjeta p-4 mb-3">
            <div class="d-flex gap-3 align-items-start">
                <?php if ($sol['id_inscripcion']): ?>
                    <img src="<?= url('archivo.php?tipo=foto&id=' . (int) $sol['id_inscripcion']) ?>" class="hoja-foto" style="width:90px;height:110px" alt="">
                <?php endif; ?>
                <div class="flex-grow-1">
                    <div class="h5 fw-bold mb-1"><?= e(nombreCompleto($persona)) ?></div>
                    <div class="small text-secondary mb-2"><?= e(TIPOS_DOC[ucfirst(strtolower($persona['tipo_documento']))] ?? $persona['tipo_documento']) ?>: <?= e($persona['numero_documento']) ?>
                        · <?= e($persona['telefono_celular']) ?> · <?= e($persona['correo']) ?></div>
                    <div class="row small g-2">
                        <div class="col-md-6"><span class="text-secondary">Carrera:</span> <strong><?= e($sol['carrera']) ?></strong></div>
                        <div class="col-md-6"><span class="text-secondary">Período:</span> <strong><?= e($sol['nombre_periac']) ?></strong></div>
                        <div class="col-md-6"><span class="text-secondary">Nivel:</span> <?= e($niveles[(int) $sol['nivel']] ?? '') ?></div>
                        <div class="col-md-6"><span class="text-secondary">Enviada:</span> <?= e(fechaHora($sol['fecha_envio'])) ?></div>
                        <?php if ($sol['tipo'] === 'PREMATRICULA' && isset($persona['nota_examen'])): ?>
                            <div class="col-md-6"><span class="text-secondary">Nota de admisión:</span> <?= number_format((float) $persona['nota_examen'], 2) ?></div>
                        <?php endif; ?>
                    </div>
                    <div class="mt-2 d-flex gap-2 flex-wrap">
                        <?php if ($sol['id_inscripcion']): ?><a class="btn btn-sm btn-outline-primary" href="inscripcion.php?id=<?= (int) $sol['id_inscripcion'] ?>">Ver inscripción</a><?php endif; ?>
                        <a class="btn btn-sm btn-outline-primary" target="_blank" rel="noopener" href="formato.php?id=<?= $id ?>&doc=matricula">Formulario de matrícula</a>
                        <a class="btn btn-sm btn-outline-primary" target="_blank" rel="noopener" href="formato.php?id=<?= $id ?>&doc=solicitud">Solicitud de ingreso</a>
                        <?php if ($ficha): ?><a class="btn btn-sm btn-outline-primary" href="ficha.php?id=<?= (int) $ficha['id_ficha'] ?>">Ver ficha socioeconómica</a>
                        <?php else: ?><span class="badge bg-warning text-dark align-self-center">Sin ficha socioeconómica</span><?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <?php if ($anteriores): ?>
            <div class="tarjeta p-4 mb-3">
                <h2 class="h6 fw-bold">Matrículas anteriores</h2>
                <table class="table table-sm mb-0">
                    <thead><tr><th>Período</th><th>Nivel</th><th>Resultado del ciclo</th></tr></thead>
                    <?php foreach ($anteriores as $m): ?>
                        <tr><td><?= e($m['nombre_periac']) ?></td><td><?= e($niveles[(int) $m['nivel']] ?? '—') ?></td><td><?= insignia($m['resultado_ciclo'], RESULTADOS_CICLO) ?></td></tr>
                    <?php endforeach; ?>
                </table>
            </div>
        <?php endif; ?>

        <div class="tarjeta p-4 mb-3">
            <h2 class="h6 fw-bold">Asignaturas solicitadas</h2>
            <table class="table table-sm align-middle mb-0">
                <thead><tr><th>Asignatura</th><th>Nivel</th></tr></thead>
                <?php foreach ($asignaturas as $a): ?>
                    <tr><td><?= e($a['nombre_asig']) ?></td><td class="small"><?= e($a['nombre_periodo']) ?></td></tr>
                <?php endforeach; ?>
            </table>
        </div>

        <div class="tarjeta p-4">
            <h2 class="h6 fw-bold">Documentos</h2>
            <?php tablaDocumentos($requeridos, $docs, false); ?>
            <?php foreach ($docs as $d): if ($d['mime'] === 'application/pdf') continue; ?>
                <details class="mt-2"><summary class="small"><?= e($requeridos[$d['tipo']][0] ?? $d['tipo']) ?> (vista previa)</summary>
                    <img src="<?= url('archivo.php?tipo=doc&id=' . (int) $d['id_documento']) ?>" class="img-fluid border rounded mt-2" alt=""></details>
            <?php endforeach; ?>
        </div>
    </div>

    <div class="col-xl-4">
        <?php if (in_array($sol['estado'], ['PENDIENTE_REVISION', 'OBSERVADA'], true)): ?>
            <div class="tarjeta p-3 mb-3">
                <h2 class="h6 fw-bold">Revisión</h2>
                <?php if ($sol['estado'] === 'OBSERVADA'): ?><div class="alert alert-warning small py-2">Observada: esperando corrección del <?= $sol['tipo'] === 'PREMATRICULA' ? 'postulante' : 'estudiante' ?>.</div><?php endif; ?>
                <?php $faltan = array_filter($requeridos, fn($r, $k) => $r[1] && !isset($docs[$k]), ARRAY_FILTER_USE_BOTH); ?>
                <?php if ($faltan || !$ficha): ?>
                    <div class="alert alert-danger small py-2">Faltan: <?= e(implode(', ', array_merge(array_column($faltan, 0), $ficha ? [] : ['ficha socioeconómica']))) ?></div>
                <?php endif; ?>
                <form method="post" class="mb-3" data-confirmar="<?= $sol['tipo'] === 'PREMATRICULA'
                    ? '¿Aprobar? Se creará el registro de estudiante y su matrícula con las asignaturas listadas.'
                    : '¿Aprobar? Se registrará la matrícula con las asignaturas listadas.' ?>">
                    <?= campoCsrf() ?><input type="hidden" name="accion" value="aprobar">
                    <button class="btn btn-success w-100">Aprobar y matricular</button>
                </form>
                <form method="post">
                    <?= campoCsrf() ?>
                    <label class="form-label small" for="observacion">Observación / motivo (lo verá el solicitante)</label>
                    <textarea class="form-control mb-2" id="observacion" name="observacion" rows="3" maxlength="500"><?= e($sol['observacion']) ?></textarea>
                    <div class="d-flex gap-2">
                        <?php if ($sol['estado'] === 'PENDIENTE_REVISION'): ?>
                            <button name="accion" value="observar" class="btn btn-warning flex-fill">Observar</button>
                        <?php endif; ?>
                        <button name="accion" value="rechazar" class="btn btn-outline-danger" onclick="return confirm('¿Rechazar la solicitud?')">Rechazar</button>
                    </div>
                </form>
            </div>
        <?php elseif ($sol['estado'] === 'APROBADA'): ?>
            <div class="alert alert-success">Aprobada por <?= e($sol['revisor']) ?> el <?= e(fechaHora($sol['fecha_revision'])) ?>.
                Matrícula N.º <?= (int) $sol['id_matricula'] ?>.</div>
        <?php elseif ($sol['estado'] === 'RECHAZADA'): ?>
            <div class="alert alert-danger">Rechazada: <?= e($sol['observacion']) ?></div>
        <?php else: ?>
            <div class="alert alert-secondary">Borrador: el solicitante aún no la envía.</div>
        <?php endif; ?>

        <div class="tarjeta p-3">
            <h2 class="h6 fw-bold">Historial</h2>
            <table class="table table-sm small mb-0">
                <?php foreach ($historial as $h): ?>
                    <tr><td class="text-nowrap text-secondary"><?= e(fechaHora($h['fecha'])) ?></td>
                        <td><strong><?= e($h['accion']) ?></strong><?= $h['detalle'] ? '<br>' . e($h['detalle']) : '' ?><br><span class="text-secondary"><?= e($h['actor']) ?></span></td></tr>
                <?php endforeach; ?>
            </table>
        </div>
    </div>
</div>
<?php finAdmin(); ?>
