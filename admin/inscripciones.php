<?php
declare(strict_types=1);

/**
 * LISTA DE INSCRIPCIONES (revisión de información y documentos)
 */

require_once __DIR__ . '/comun.php';

$cuenta = exigirAdmin();
$pdo = conexion();

$estado = (string) ($_GET['estado'] ?? '');
$idEsp = (int) ($_GET['id_especialidad'] ?? 0);
$buscar = trim((string) ($_GET['q'] ?? ''));

$where = [];
$params = [];
if (isset(ESTADOS_INSCRIPCION[$estado])) {
    $where[] = 'i.estado = ?';
    $params[] = $estado;
}
if ($idEsp > 0) {
    $where[] = 'i.id_especialidad = ?';
    $params[] = $idEsp;
}
if ($buscar !== '') {
    $where[] = "(i.numero_documento LIKE ? OR CONCAT_WS(' ', i.nombre_1, i.nombre_2, i.apellido_1, i.apellido_2) LIKE ?)";
    $params[] = $buscar . '%';
    $params[] = '%' . $buscar . '%';
}
$sqlWhere = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$q = $pdo->prepare("SELECT COUNT(*) FROM inscripciones i {$sqlWhere}");
$q->execute($params);
[$offset, $paginacion] = paginar((int) $q->fetchColumn());

$q = $pdo->prepare("SELECT i.id_inscipcion AS id, i.numero_documento, i.nombre_1, i.nombre_2, i.apellido_1, i.apellido_2,
        i.telefono_celular, i.estado, i.nota_examen, i.dt, e.nombre AS carrera
    FROM inscripciones i LEFT JOIN especialidad e ON e.id_especialidad = i.id_especialidad
    {$sqlWhere} ORDER BY (i.estado = 'REGISTRADA') DESC, i.dt DESC LIMIT 25 OFFSET {$offset}");
$q->execute($params);
$filas = $q->fetchAll();

inicioAdmin('Revisar inscripciones', $cuenta, 'inscripciones');
?>
<form method="get" class="tarjeta p-3 mb-3 row g-2 align-items-end mx-0">
    <div class="col-md-4"><label class="form-label small" for="q">Buscar</label>
        <input class="form-control" id="q" name="q" value="<?= e($buscar) ?>" placeholder="Cédula o nombre"></div>
    <div class="col-md-3"><label class="form-label small" for="estado">Estado</label>
        <select class="form-select" id="estado" name="estado"><option value="">Todos</option>
            <?php foreach (ESTADOS_INSCRIPCION as $k => [$t]): ?><option value="<?= e($k) ?>" <?= $estado === $k ? 'selected' : '' ?>><?= e($t) ?></option><?php endforeach; ?>
        </select></div>
    <div class="col-md-3"><label class="form-label small" for="id_especialidad">Carrera</label>
        <select class="form-select" id="id_especialidad" name="id_especialidad"><option value="0">Todas</option>
            <?php foreach (especialidadesVigentes() as $es): ?>
                <option value="<?= (int) $es['id_especialidad'] ?>" <?= $idEsp === (int) $es['id_especialidad'] ? 'selected' : '' ?>><?= e($es['nombre']) ?></option>
            <?php endforeach; ?></select></div>
    <div class="col-md-2 d-grid"><button class="btn btn-primary">Filtrar</button></div>
</form>

<div class="tarjeta">
    <div class="table-responsive">
        <table class="table tabla-admin table-hover align-middle mb-0">
            <thead><tr><th></th><th>Aspirante</th><th>Documento</th><th>Carrera</th><th>Fecha</th><th>Estado</th><th>Nota</th><th></th></tr></thead>
            <tbody>
            <?php if (!$filas): ?>
                <tr><td colspan="8" class="text-center text-secondary py-4">No hay inscripciones con esos filtros.</td></tr>
            <?php endif; ?>
            <?php foreach ($filas as $f): ?>
                <tr>
                    <td><img src="<?= url('archivo.php?tipo=foto&id=' . (int) $f['id']) ?>" class="foto-lista" alt="" loading="lazy"></td>
                    <td class="fw-semibold"><?= e(nombreCompleto($f)) ?><div class="small text-secondary"><?= e($f['telefono_celular']) ?></div></td>
                    <td><?= e($f['numero_documento']) ?></td>
                    <td class="small"><?= $f['carrera'] ? e($f['carrera']) : '<span class="text-secondary">Por elegir</span>' ?></td>
                    <td class="small text-nowrap"><?= e(fechaHora($f['dt'])) ?></td>
                    <td><?= insignia($f['estado'], ESTADOS_INSCRIPCION) ?></td>
                    <td><?= $f['nota_examen'] !== null ? number_format((float) $f['nota_examen'], 2) : '—' ?></td>
                    <td class="text-end"><a href="inscripcion.php?id=<?= (int) $f['id'] ?>" class="btn btn-sm btn-outline-primary">Revisar</a></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<div class="mt-3"><?= $paginacion ?></div>
<?php finAdmin(); ?>
