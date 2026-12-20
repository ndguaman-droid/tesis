<?php
declare(strict_types=1);

/**
 * RESULTADO DEL CICLO: Secretaría registra si cada estudiante aprobó el ciclo.
 * Con APROBADO el estudiante puede matricularse en el siguiente período desde su panel.
 */

require_once __DIR__ . '/comun.php';

$cuenta = exigirAdmin();
$pdo = conexion();

$periodos = $pdo->query('SELECT pa.id_periodoac, pa.nombre_periac, pa.activo,
        (SELECT COUNT(*) FROM matricula m WHERE m.id_periodoac = pa.id_periodoac) AS n
    FROM periodo_academico pa ORDER BY pa.orden DESC, pa.id_periodoac DESC')->fetchAll();
$conMatriculas = array_values(array_filter($periodos, fn($p) => (int) $p['n'] > 0));

$idPer = (int) ($_GET['id_periodoac'] ?? ($conMatriculas[0]['id_periodoac'] ?? 0));
$idEsp = (int) ($_GET['id_especialidad'] ?? 0);
$resultado = (string) ($_GET['resultado'] ?? '');
$buscar = trim((string) ($_GET['q'] ?? ''));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validarCsrf();
    $cambios = 0;
    $q = $pdo->prepare('SELECT m.resultado_ciclo, m.id_estudiante, pa.nombre_periac FROM matricula m
        JOIN periodo_academico pa ON pa.id_periodoac = m.id_periodoac WHERE m.id_matricula = ?');
    $up = $pdo->prepare('UPDATE matricula SET resultado_ciclo = ?, fecha_resultado = NOW(), id_usuario_resultado = ? WHERE id_matricula = ?');
    foreach ((array) ($_POST['resultado'] ?? []) as $idMat => $res) {
        if (!isset(RESULTADOS_CICLO[$res])) {
            continue;
        }
        $q->execute([(int) $idMat]);
        $m = $q->fetch();
        if (!$m || $m['resultado_ciclo'] === $res) {
            continue;
        }
        $up->execute([$res, $cuenta['id_usuario'], (int) $idMat]);
        bitacora('Resultado del ciclo registrado', actorAdmin($cuenta), null, (int) $m['id_estudiante'], null,
            $m['nombre_periac'] . ': ' . RESULTADOS_CICLO[$res][0]);
        $cambios++;
    }
    flash('success', "Resultados actualizados: {$cambios}.");
    redirigir('resultados.php?' . http_build_query(['id_periodoac' => $idPer, 'id_especialidad' => $idEsp, 'resultado' => $resultado, 'q' => $buscar]));
}

$where = ['m.id_periodoac = ?'];
$params = [$idPer];
if ($idEsp) {
    $where[] = 'm.id_especialidad = ?';
    $params[] = $idEsp;
}
if (isset(RESULTADOS_CICLO[$resultado])) {
    $where[] = 'm.resultado_ciclo = ?';
    $params[] = $resultado;
}
if ($buscar !== '') {
    $where[] = "(e.numero_documento LIKE ? OR CONCAT_WS(' ', e.nombre_1, e.nombre_2, e.apellido_1, e.apellido_2) LIKE ?)";
    $params[] = $buscar . '%';
    $params[] = '%' . $buscar . '%';
}
$q = $pdo->prepare('SELECT m.id_matricula, m.resultado_ciclo, m.retirado, e.id_estudiante, e.numero_documento, e.nombre_1, e.nombre_2, e.apellido_1, e.apellido_2,
        es.nombre AS carrera,
        (SELECT MAX(d.id_periodo) FROM detalle_matricula d WHERE d.id_matricula = m.id_matricula) AS nivel,
        (SELECT COUNT(*) FROM detalle_matricula d WHERE d.id_matricula = m.id_matricula) AS asignaturas,
        (SELECT ROUND(AVG(d.promedio), 2) FROM detalle_matricula d WHERE d.id_matricula = m.id_matricula AND d.promedio IS NOT NULL) AS promedio
    FROM matricula m JOIN estudiante e ON e.id_estudiante = m.id_estudiante JOIN especialidad es ON es.id_especialidad = m.id_especialidad
    WHERE ' . implode(' AND ', $where) . ' ORDER BY es.nombre, e.apellido_1, e.apellido_2, e.nombre_1');
$q->execute($params);
$filas = $q->fetchAll();
$niveles = niveles();

inicioAdmin('Resultado del ciclo', $cuenta, 'resultados');
?>
<p class="text-secondary">Registre qué estudiantes <strong>aprobaron</strong> el ciclo. Solo ellos podrán matricularse en línea en el siguiente período.</p>

<form method="get" class="tarjeta p-3 mb-3 row g-2 align-items-end mx-0">
    <div class="col-md-4"><label class="form-label small" for="id_periodoac">Período cursado</label>
        <select class="form-select" id="id_periodoac" name="id_periodoac">
            <?php foreach ($conMatriculas as $p): ?><option value="<?= (int) $p['id_periodoac'] ?>" <?= $idPer === (int) $p['id_periodoac'] ? 'selected' : '' ?>>
                <?= e($p['nombre_periac']) ?> (<?= (int) $p['n'] ?>)</option><?php endforeach; ?>
        </select></div>
    <div class="col-md-3"><label class="form-label small" for="id_especialidad">Carrera</label>
        <select class="form-select" id="id_especialidad" name="id_especialidad"><option value="0">Todas</option>
            <?php foreach (especialidadesVigentes() as $es): ?><option value="<?= (int) $es['id_especialidad'] ?>" <?= $idEsp === (int) $es['id_especialidad'] ? 'selected' : '' ?>><?= e($es['nombre']) ?></option><?php endforeach; ?>
        </select></div>
    <div class="col-md-2"><label class="form-label small" for="resultado">Resultado</label>
        <select class="form-select" id="resultado" name="resultado"><option value="">Todos</option>
            <?php foreach (RESULTADOS_CICLO as $k => [$t]): ?><option value="<?= e($k) ?>" <?= $resultado === $k ? 'selected' : '' ?>><?= e($t) ?></option><?php endforeach; ?>
        </select></div>
    <div class="col-md-2"><label class="form-label small" for="q">Buscar</label><input class="form-control" id="q" name="q" value="<?= e($buscar) ?>"></div>
    <div class="col-md-1 d-grid"><button class="btn btn-primary">Ver</button></div>
</form>

<form method="post" class="tarjeta">
    <?= campoCsrf() ?>
    <div class="d-flex flex-wrap gap-2 p-3 border-bottom align-items-center">
        <span class="small text-secondary me-auto"><?= count($filas) ?> estudiante(s)</span>
        <button type="button" class="btn btn-sm btn-outline-success" data-marcar="APROBADO">Marcar todos: aprobó</button>
        <button type="button" class="btn btn-sm btn-outline-secondary" data-marcar="PENDIENTE">Marcar todos: pendiente</button>
        <button class="btn btn-sm btn-primary">Guardar resultados</button>
    </div>
    <div class="table-responsive">
        <table class="table tabla-admin align-middle mb-0">
            <thead><tr><th>Estudiante</th><th>Cédula</th><th>Carrera</th><th>Nivel</th><th>Asig.</th><th>Promedio</th><th style="width:220px">Resultado del ciclo</th></tr></thead>
            <tbody>
            <?php if (!$filas): ?><tr><td colspan="7" class="text-center text-secondary py-4">No hay matrículas con esos filtros.</td></tr><?php endif; ?>
            <?php foreach ($filas as $f): ?>
                <tr>
                    <td class="fw-semibold"><?= e(nombreCompleto($f)) ?><?= $f['retirado'] === 'SI' ? ' <span class="badge bg-danger">Retirado</span>' : '' ?></td>
                    <td><?= e($f['numero_documento']) ?></td>
                    <td class="small"><?= e($f['carrera']) ?></td>
                    <td class="small"><?= e($niveles[(int) $f['nivel']] ?? '—') ?></td>
                    <td><?= (int) $f['asignaturas'] ?></td>
                    <td><?= $f['promedio'] !== null ? e($f['promedio']) : '—' ?></td>
                    <td><select class="form-select form-select-sm resultado" name="resultado[<?= (int) $f['id_matricula'] ?>]">
                        <?php foreach (RESULTADOS_CICLO as $k => [$t]): ?><option value="<?= e($k) ?>" <?= $f['resultado_ciclo'] === $k ? 'selected' : '' ?>><?= e($t) ?></option><?php endforeach; ?>
                    </select></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php if ($filas): ?><div class="p-3 border-top"><button class="btn btn-primary">Guardar resultados</button></div><?php endif; ?>
</form>
<script>
    document.querySelectorAll('[data-marcar]').forEach((b) => b.addEventListener('click', () => {
        document.querySelectorAll('select.resultado').forEach((s) => (s.value = b.dataset.marcar));
    }));
</script>
<?php finAdmin(); ?>
