<?php
declare(strict_types=1);

/**
 * REGISTRO DE NOTAS DEL EXAMEN DE ADMISIÓN
 * Con nota >= mínima la inscripción queda APROBADA y el postulante puede hacer la pre-matrícula.
 */

require_once __DIR__ . '/comun.php';

$cuenta = exigirAdmin();
$pdo = conexion();

$min = (float) configuracion('nota_minima_admision', '70');
$max = (float) configuracion('nota_maxima_admision', '100');
$ver = in_array($_GET['ver'] ?? '', ['pendientes', 'calificados'], true) ? $_GET['ver'] : 'pendientes';
$idEsp = (int) ($_GET['id_especialidad'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validarCsrf();
    $accion = (string) ($_POST['accion'] ?? '');

    if ($accion === 'programacion') {
        $fecha = (string) ($_POST['examen_fecha'] ?? '');
        $hora = (string) ($_POST['examen_hora'] ?? '');
        $enlace = trim((string) ($_POST['examen_url'] ?? ''));
        $hab = ($_POST['examen_habilitado'] ?? '') === 'SI' ? 'SI' : 'NO';
        $errs = [];
        if ($fecha !== '' && !fechaValida($fecha)) {
            $errs[] = 'La fecha del examen no es válida.';
        }
        if ($hora !== '' && !preg_match('/^\d{2}:\d{2}$/', $hora)) {
            $errs[] = 'La hora del examen no es válida.';
        }
        if (!preg_match('#^https?://#i', $enlace) || !filter_var($enlace, FILTER_VALIDATE_URL)) {
            $errs[] = 'Escriba el enlace completo de la plataforma (empieza con http:// o https://).';
        }
        if ($hab === 'SI' && $fecha === '') {
            $errs[] = 'Para habilitar el examen registre primero su fecha.';
        }
        if ($errs) {
            flash('danger', implode('<br>', array_map('e', $errs)));
        } else {
            guardarConfiguracion('examen_fecha', $fecha);
            guardarConfiguracion('examen_hora', $hora);
            guardarConfiguracion('examen_url', $enlace);
            guardarConfiguracion('examen_habilitado', $hab);
            flash('success', $hab === 'SI'
                ? 'Examen de admisión habilitado: los postulantes verificados ven la fecha y el botón para ingresar.'
                : 'Programación guardada. El examen está deshabilitado: los postulantes no ven el botón para ingresar.');
        }
        redirigir('examen.php?ver=' . $ver);
    }

    if ($accion === 'parametros') {
        $nMin = (float) str_replace(',', '.', (string) ($_POST['nota_minima'] ?? ''));
        $nMax = (float) str_replace(',', '.', (string) ($_POST['nota_maxima'] ?? ''));
        if ($nMax <= 0 || $nMin < 0 || $nMin > $nMax) {
            flash('danger', 'La nota mínima debe estar entre 0 y la nota máxima.');
        } else {
            guardarConfiguracion('nota_minima_admision', (string) $nMin);
            guardarConfiguracion('nota_maxima_admision', (string) $nMax);
            flash('success', 'Parámetros del examen actualizados. Se aplican a las notas que registre desde ahora.');
        }
        redirigir('examen.php?ver=' . $ver);
    }

    if ($accion === 'notas') {
        $fecha = (string) ($_POST['fecha_examen'] ?? '');
        if (!fechaValida($fecha)) {
            $fecha = date('Y-m-d');
        }
        $guardadas = 0;
        $errores = 0;
        $q = $pdo->prepare("SELECT estado, nota_examen,
                (SELECT COUNT(*) FROM solicitud_matricula s WHERE s.id_inscripcion = i.id_inscipcion AND s.estado <> 'BORRADOR') AS en_tramite
            FROM inscripciones i WHERE id_inscipcion = ?");
        $up = $pdo->prepare('UPDATE inscripciones SET nota_examen = ?, fecha_examen = ?, estado = ?, id_usuario_revisa = ?, fecha_revision = NOW()
            WHERE id_inscipcion = ?');
        foreach ((array) ($_POST['nota'] ?? []) as $idIns => $valor) {
            $valor = trim(str_replace(',', '.', (string) $valor));
            if ($valor === '') {
                continue;
            }
            $idIns = (int) $idIns;
            if (!is_numeric($valor) || (float) $valor < 0 || (float) $valor > $max) {
                $errores++;
                continue;
            }
            $q->execute([$idIns]);
            $act = $q->fetch();
            if (!$act || !in_array($act['estado'], ['PENDIENTE_EXAMEN', 'APROBADA', 'NO_APROBADA'], true) || (int) $act['en_tramite'] > 0) {
                continue;
            }
            $nota = round((float) $valor, 2);
            if ($act['nota_examen'] !== null && (float) $act['nota_examen'] === $nota) {
                continue;
            }
            $estado = $nota >= $min ? 'APROBADA' : 'NO_APROBADA';
            $up->execute([$nota, $fecha, $estado, $cuenta['id_usuario'], $idIns]);
            bitacora('Nota del examen de admisión registrada', actorAdmin($cuenta), $idIns, null, null,
                'Nota: ' . number_format($nota, 2) . ' / ' . number_format($max, 2) . ' (mínima ' . number_format($min, 2) . '). '
                . ($estado === 'APROBADA' ? 'Aprobó: puede realizar la pre-matrícula.' : 'No alcanzó la nota mínima.'));
            $guardadas++;
        }
        flash($errores ? 'warning' : 'success', "Notas registradas: {$guardadas}." . ($errores ? " {$errores} valor(es) no válido(s) se omitieron (rango 0 a {$max})." : ''));
        redirigir('examen.php?ver=' . $ver . '&id_especialidad=' . $idEsp);
    }
}

$estados = $ver === 'pendientes' ? "('PENDIENTE_EXAMEN')" : "('APROBADA','NO_APROBADA')";
$params = [];
$filtro = '';
if ($idEsp) {
    $filtro = ' AND i.id_especialidad = ?';
    $params[] = $idEsp;
}
$q = $pdo->prepare("SELECT i.id_inscipcion AS id, i.numero_documento, i.nombre_1, i.nombre_2, i.apellido_1, i.apellido_2, i.estado,
        i.nota_examen, i.fecha_examen, e.nombre AS carrera,
        (SELECT COUNT(*) FROM solicitud_matricula s WHERE s.id_inscripcion = i.id_inscipcion AND s.estado <> 'BORRADOR') AS en_tramite
    FROM inscripciones i LEFT JOIN especialidad e ON e.id_especialidad = i.id_especialidad
    WHERE i.estado IN {$estados} {$filtro}
    ORDER BY e.nombre, i.apellido_1, i.apellido_2, i.nombre_1");
$q->execute($params);
$filas = $q->fetchAll();

$examen = examenAdmision();
$pendientes = (int) $pdo->query("SELECT COUNT(*) FROM inscripciones WHERE estado = 'PENDIENTE_EXAMEN'")->fetchColumn();

inicioAdmin('Examen de admisión', $cuenta, 'examen');
?>
<form method="post" class="tarjeta p-3 mb-4 border-start border-4 border-<?= $examen['habilitado'] ? 'success' : 'secondary' ?>">
    <?= campoCsrf() ?><input type="hidden" name="accion" value="programacion">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
        <h2 class="h6 fw-bold mb-0">Fecha y acceso al examen de admisión</h2>
        <span class="badge bg-<?= $examen['habilitado'] ? 'success' : 'secondary' ?>"><?= $examen['habilitado'] ? 'HABILITADO' : 'DESHABILITADO' ?></span>
    </div>
    <div class="row g-3 align-items-end">
        <div class="col-md-3"><label class="form-label small" for="examen_fecha">Fecha del examen</label>
            <input type="date" class="form-control" id="examen_fecha" name="examen_fecha" value="<?= e($examen['fecha']) ?>"></div>
        <div class="col-md-2"><label class="form-label small" for="examen_hora">Hora</label>
            <input type="time" class="form-control" id="examen_hora" name="examen_hora" value="<?= e($examen['hora']) ?>"></div>
        <div class="col-md-5"><label class="form-label small" for="examen_url">Enlace de la plataforma del examen</label>
            <input type="url" class="form-control" id="examen_url" name="examen_url" maxlength="250" required value="<?= e($examen['url']) ?>"></div>
        <div class="col-md-2">
            <div class="form-check form-switch mb-2">
                <input class="form-check-input" type="checkbox" role="switch" id="examen_habilitado" name="examen_habilitado" value="SI" <?= $examen['habilitado'] ? 'checked' : '' ?>>
                <label class="form-check-label" for="examen_habilitado">Habilitado</label>
            </div>
        </div>
    </div>
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-3">
        <span class="small text-secondary">
            Con el examen habilitado, los <?= $pendientes ?> postulante(s) verificados ven en su panel la fecha y el botón para ingresar a la plataforma.
        </span>
        <button class="btn btn-primary btn-sm">Guardar fecha y acceso</button>
    </div>
</form>

<div class="row g-3 mb-3">
    <div class="col-lg-8">
        <ul class="nav nav-pills">
            <li class="nav-item"><a class="nav-link <?= $ver === 'pendientes' ? 'active' : '' ?>" href="?ver=pendientes">Pendientes de nota</a></li>
            <li class="nav-item"><a class="nav-link <?= $ver === 'calificados' ? 'active' : '' ?>" href="?ver=calificados">Ya calificados</a></li>
        </ul>
    </div>
    <div class="col-lg-4">
        <form method="get" class="d-flex gap-2"><input type="hidden" name="ver" value="<?= e($ver) ?>">
            <select class="form-select form-select-sm" name="id_especialidad" onchange="this.form.submit()"><option value="0">Todas las carreras</option>
                <?php foreach (especialidadesVigentes() as $es): ?>
                    <option value="<?= (int) $es['id_especialidad'] ?>" <?= $idEsp === (int) $es['id_especialidad'] ? 'selected' : '' ?>><?= e($es['nombre']) ?></option>
                <?php endforeach; ?></select></form>
    </div>
</div>

<div class="row g-4">
    <div class="col-xl-9">
        <form method="post" class="tarjeta">
            <?= campoCsrf() ?><input type="hidden" name="accion" value="notas">
            <div class="d-flex flex-wrap justify-content-between align-items-end gap-2 p-3 border-bottom">
                <div><label class="form-label small mb-1" for="fecha_examen">Fecha del examen</label>
                    <input type="date" class="form-control form-control-sm" id="fecha_examen" name="fecha_examen" value="<?= e($examen['fecha'] ?: date('Y-m-d')) ?>"></div>
                <div class="small text-secondary">Nota mínima para aprobar: <strong><?= number_format($min, 2) ?></strong> de <?= number_format($max, 2) ?></div>
            </div>
            <div class="table-responsive">
                <table class="table tabla-admin align-middle mb-0">
                    <thead><tr><th>Postulante</th><th>Cédula</th><th>Carrera</th><th>Estado</th><th style="width:140px">Nota</th></tr></thead>
                    <tbody>
                    <?php if (!$filas): ?>
                        <tr><td colspan="5" class="text-center text-secondary py-4">
                            <?= $ver === 'pendientes' ? 'No hay postulantes verificados pendientes de nota.' : 'Aún no hay notas registradas.' ?></td></tr>
                    <?php endif; ?>
                    <?php foreach ($filas as $f): $bloq = (int) $f['en_tramite'] > 0; ?>
                        <tr>
                            <td><a href="inscripcion.php?id=<?= (int) $f['id'] ?>"><?= e(nombreCompleto($f)) ?></a></td>
                            <td><?= e($f['numero_documento']) ?></td>
                            <td class="small"><?= $f['carrera'] ? e($f['carrera']) : '<span class="text-secondary">Por elegir</span>' ?></td>
                            <td><?= insignia($f['estado'], ESTADOS_INSCRIPCION) ?></td>
                            <td><input class="form-control form-control-sm" name="nota[<?= (int) $f['id'] ?>]" inputmode="decimal" data-solo="decimal"
                                       value="<?= $f['nota_examen'] !== null ? e(number_format((float) $f['nota_examen'], 2, '.', '')) : '' ?>"
                                       <?= $bloq ? 'disabled title="Ya inició la pre-matrícula"' : '' ?>></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php if ($filas): ?><div class="p-3 border-top"><button class="btn btn-primary">Guardar notas</button>
                <span class="small text-secondary ms-2">Deje vacío a quien aún no rinde el examen.</span></div><?php endif; ?>
        </form>
    </div>
    <div class="col-xl-3">
        <form method="post" class="tarjeta p-3">
            <?= campoCsrf() ?><input type="hidden" name="accion" value="parametros">
            <h2 class="h6 fw-bold">Parámetros del examen</h2>
            <div class="mb-2"><label class="form-label small" for="nota_minima">Nota mínima para aprobar</label>
                <input class="form-control" id="nota_minima" name="nota_minima" data-solo="decimal" value="<?= e((string) $min) ?>"></div>
            <div class="mb-3"><label class="form-label small" for="nota_maxima">Nota máxima posible</label>
                <input class="form-control" id="nota_maxima" name="nota_maxima" data-solo="decimal" value="<?= e((string) $max) ?>"></div>
            <button class="btn btn-outline-primary btn-sm w-100">Guardar parámetros</button>
        </form>
    </div>
</div>
<?php finAdmin(); ?>
