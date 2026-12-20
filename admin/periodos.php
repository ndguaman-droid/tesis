<?php
declare(strict_types=1);

/**
 * PERÍODOS ACADÉMICOS: registrar, editar, activar / desactivar
 */

require_once __DIR__ . '/comun.php';

$cuenta = exigirAdmin();
$pdo = conexion();
$errores = [];
$editar = null;

if (isset($_GET['editar'])) {
    $q = $pdo->prepare('SELECT * FROM periodo_academico WHERE id_periodoac = ?');
    $q->execute([(int) $_GET['editar']]);
    $editar = $q->fetch() ?: null;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validarCsrf();
    $accion = (string) ($_POST['accion'] ?? '');

    if ($accion === 'estado') {
        $id = (int) $_POST['id_periodoac'];
        $nuevo = ($_POST['activo'] ?? '') === 'ACTIVO' ? 'ACTIVO' : 'INACTIVO';
        $pdo->prepare('UPDATE periodo_academico SET activo = ? WHERE id_periodoac = ?')->execute([$nuevo, $id]);
        flash('success', $nuevo === 'ACTIVO' ? 'Período activado: ya admite inscripciones y matrículas.' : 'Período desactivado.');
        redirigir('periodos.php');
    }

    if ($accion === 'guardar') {
        $id = (int) ($_POST['id_periodoac'] ?? 0);
        $nombre = mayus($_POST['nombre_periac'] ?? '');
        $ini = (string) ($_POST['f_inicio'] ?? '');
        $fin = (string) ($_POST['f_fin'] ?? '');
        $activo = ($_POST['activo'] ?? '') === 'ACTIVO' ? 'ACTIVO' : 'INACTIVO';

        if (mb_strlen($nombre) < 4) {
            $errores[] = 'Escriba el nombre del período (por ejemplo: ABRIL - SEPTIEMBRE 2027).';
        }
        if (!fechaValida($ini) || !fechaValida($fin)) {
            $errores[] = 'Registre las fechas de inicio y fin.';
        } elseif ($fin <= $ini) {
            $errores[] = 'La fecha de fin debe ser posterior a la de inicio.';
        }
        $q = $pdo->prepare('SELECT 1 FROM periodo_academico WHERE nombre_periac = ? AND id_periodoac <> ?');
        $q->execute([$nombre, $id]);
        if ($q->fetchColumn()) {
            $errores[] = 'Ya existe un período con ese nombre.';
        }

        if (!$errores) {
            if ($id > 0) {
                $pdo->prepare('UPDATE periodo_academico SET nombre_periac = ?, f_inicio = ?, f_fin = ?, activo = ? WHERE id_periodoac = ?')
                    ->execute([$nombre, $ini, $fin, $activo, $id]);
                flash('success', 'Período actualizado.');
            } else {
                $orden = (int) $pdo->query('SELECT COALESCE(MAX(orden), 0) + 1 FROM periodo_academico')->fetchColumn();
                $pdo->prepare('INSERT INTO periodo_academico (nombre_periac, orden, f_inicio, f_fin, activo) VALUES (?, ?, ?, ?, ?)')
                    ->execute([$nombre, $orden, $ini, $fin, $activo]);
                $id = (int) $pdo->lastInsertId();
                flash('success', 'Período académico registrado.');
            }
            redirigir('periodos.php');
        }
        $editar = array_merge($editar ?? [], ['id_periodoac' => $id, 'nombre_periac' => $nombre, 'f_inicio' => $ini, 'f_fin' => $fin, 'activo' => $activo]);
    }
}

$periodos = $pdo->query('SELECT pa.*,
        (SELECT COUNT(*) FROM matricula m WHERE m.id_periodoac = pa.id_periodoac) AS matriculas
    FROM periodo_academico pa ORDER BY pa.orden DESC, pa.id_periodoac DESC')->fetchAll();

$form = $editar ?? ['id_periodoac' => 0, 'nombre_periac' => '', 'f_inicio' => '', 'f_fin' => '', 'activo' => 'INACTIVO'];
$mostrarForm = $editar !== null || isset($_GET['nuevo']) || $errores;

inicioAdmin('Períodos académicos', $cuenta, 'periodos');
?>
<?php if ($mostrarForm): ?>
    <div class="tarjeta p-4 mb-4">
        <h2 class="h6 fw-bold"><?= $form['id_periodoac'] ? 'Editar período académico' : 'Registrar período académico' ?></h2>
        <?php if ($errores): ?><div class="alert alert-danger"><ul class="mb-0"><?php foreach ($errores as $x): ?><li><?= e($x) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
        <form method="post" class="row g-3 align-items-end">
            <?= campoCsrf() ?>
            <input type="hidden" name="accion" value="guardar">
            <input type="hidden" name="id_periodoac" value="<?= (int) $form['id_periodoac'] ?>">
            <div class="col-md-5"><label class="form-label requerido" for="nombre_periac">Nombre del período académico</label>
                <input class="form-control" id="nombre_periac" name="nombre_periac" maxlength="255" data-mayus required
                       placeholder="ABRIL - SEPTIEMBRE 2027" value="<?= e($form['nombre_periac']) ?>"></div>
            <div class="col-md-2"><label class="form-label requerido" for="f_inicio">Fecha de inicio</label>
                <input type="date" class="form-control" id="f_inicio" name="f_inicio" required value="<?= e($form['f_inicio']) ?>"></div>
            <div class="col-md-2"><label class="form-label requerido" for="f_fin">Fecha de fin</label>
                <input type="date" class="form-control" id="f_fin" name="f_fin" required value="<?= e($form['f_fin']) ?>"></div>
            <div class="col-md-3">
                <div class="form-check form-switch mb-2">
                    <input class="form-check-input" type="checkbox" role="switch" id="activo" name="activo" value="ACTIVO" <?= $form['activo'] === 'ACTIVO' ? 'checked' : '' ?>>
                    <label class="form-check-label" for="activo">Período activo</label>
                </div>
            </div>
            <div class="col-12 d-flex gap-2">
                <button class="btn btn-primary">Guardar</button>
                <a href="periodos.php" class="btn btn-outline-secondary">Cancelar</a>
            </div>
        </form>
        <p class="small text-secondary mt-3 mb-0">Un período <strong>activo</strong> y que no ha terminado aparece en la inscripción, la pre-matrícula y la matrícula.</p>
    </div>
<?php else: ?>
    <div class="mb-3"><a href="?nuevo=1" class="btn btn-primary">+ Registrar período académico</a></div>
<?php endif; ?>

<div class="tarjeta">
    <div class="table-responsive">
        <table class="table tabla-admin align-middle mb-0">
            <thead><tr><th>Período académico</th><th>Inicio</th><th>Fin</th><th>Estado</th><th>Matrículas</th><th class="text-end">Acciones</th></tr></thead>
            <tbody>
            <?php foreach ($periodos as $p): $activo = $p['activo'] === 'ACTIVO'; ?>
                <tr>
                    <td class="fw-semibold"><?= e($p['nombre_periac']) ?></td>
                    <td class="small"><?= $p['f_inicio'] ? e(date('d/m/Y', strtotime($p['f_inicio']))) : '<span class="text-secondary">—</span>' ?></td>
                    <td class="small"><?= $p['f_fin'] ? e(date('d/m/Y', strtotime($p['f_fin']))) : '<span class="text-secondary">—</span>' ?></td>
                    <td><span class="badge bg-<?= $activo ? 'success' : 'secondary' ?>"><?= $activo ? 'ACTIVO' : 'INACTIVO' ?></span></td>
                    <td><?= (int) $p['matriculas'] ?></td>
                    <td class="text-end text-nowrap">
                        <a href="?editar=<?= (int) $p['id_periodoac'] ?>" class="btn btn-sm btn-outline-primary">Editar</a>
                        <form method="post" class="d-inline" data-confirmar="<?= $activo ? '¿Desactivar este período?' : '¿Activar este período?' ?>">
                            <?= campoCsrf() ?><input type="hidden" name="accion" value="estado">
                            <input type="hidden" name="id_periodoac" value="<?= (int) $p['id_periodoac'] ?>">
                            <input type="hidden" name="activo" value="<?= $activo ? 'INACTIVO' : 'ACTIVO' ?>">
                            <button class="btn btn-sm <?= $activo ? 'btn-outline-danger' : 'btn-success' ?>"><?= $activo ? 'Desactivar' : 'Activar' ?></button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php finAdmin(); ?>
