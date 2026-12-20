<?php
declare(strict_types=1);

/**
 * LISTA DE PRE-MATRÍCULAS (postulantes) Y MATRÍCULAS (estudiantes que continúan)
 */

require_once __DIR__ . '/comun.php';

$cuenta = exigirAdmin();
$pdo = conexion();

$tipo = ($_GET['tipo'] ?? '') === 'MATRICULA' ? 'MATRICULA' : 'PREMATRICULA';
$estado = (string) ($_GET['estado'] ?? 'PENDIENTE_REVISION');
$idPer = (int) ($_GET['id_periodoac'] ?? 0);

$where = ['s.tipo = ?'];
$params = [$tipo];
if (isset(ESTADOS_SOLICITUD[$estado])) {
    $where[] = 's.estado = ?';
    $params[] = $estado;
}
if ($idPer) {
    $where[] = 's.id_periodoac = ?';
    $params[] = $idPer;
}
$w = implode(' AND ', $where);

$q = $pdo->prepare("SELECT COUNT(*) FROM solicitud_matricula s WHERE {$w}");
$q->execute($params);
[$offset, $paginacion] = paginar((int) $q->fetchColumn());

$q = $pdo->prepare("SELECT s.*, pa.nombre_periac, e.nombre AS carrera,
        COALESCE(i.numero_documento, es.numero_documento) AS numero_documento,
        COALESCE(i.nombre_1, es.nombre_1) AS nombre_1, COALESCE(i.nombre_2, es.nombre_2) AS nombre_2,
        COALESCE(i.apellido_1, es.apellido_1) AS apellido_1, COALESCE(i.apellido_2, es.apellido_2) AS apellido_2,
        (SELECT COUNT(*) FROM solicitud_asignatura sa WHERE sa.id_solicitud = s.id_solicitud) AS asignaturas,
        (SELECT COUNT(*) FROM solicitud_documento sd WHERE sd.id_solicitud = s.id_solicitud) AS documentos
    FROM solicitud_matricula s
    JOIN periodo_academico pa ON pa.id_periodoac = s.id_periodoac
    JOIN especialidad e ON e.id_especialidad = s.id_especialidad
    LEFT JOIN inscripciones i ON i.id_inscipcion = s.id_inscripcion
    LEFT JOIN estudiante es ON es.id_estudiante = s.id_estudiante
    WHERE {$w} ORDER BY s.fecha_envio IS NULL, s.fecha_envio, s.id_solicitud DESC LIMIT 25 OFFSET {$offset}");
$q->execute($params);
$filas = $q->fetchAll();

$periodos = $pdo->query('SELECT id_periodoac, nombre_periac FROM periodo_academico ORDER BY orden DESC, id_periodoac DESC')->fetchAll();
$niveles = niveles();
$titulo = $tipo === 'PREMATRICULA' ? 'Pre-matrículas de postulantes' : 'Matrículas de estudiantes que continúan';

inicioAdmin($titulo, $cuenta, $tipo === 'PREMATRICULA' ? 'prematriculas' : 'matriculas');
?>
<form method="get" class="tarjeta p-3 mb-3 row g-2 align-items-end mx-0">
    <input type="hidden" name="tipo" value="<?= e($tipo) ?>">
    <div class="col-md-4"><label class="form-label small" for="estado">Estado</label>
        <select class="form-select" id="estado" name="estado"><option value="">Todos</option>
            <?php foreach (ESTADOS_SOLICITUD as $k => [$t]): ?><option value="<?= e($k) ?>" <?= $estado === $k ? 'selected' : '' ?>><?= e($t) ?></option><?php endforeach; ?>
        </select></div>
    <div class="col-md-5"><label class="form-label small" for="id_periodoac">Período académico</label>
        <select class="form-select" id="id_periodoac" name="id_periodoac"><option value="0">Todos</option>
            <?php foreach ($periodos as $p): ?><option value="<?= (int) $p['id_periodoac'] ?>" <?= $idPer === (int) $p['id_periodoac'] ? 'selected' : '' ?>><?= e($p['nombre_periac']) ?></option><?php endforeach; ?>
        </select></div>
    <div class="col-md-3 d-grid"><button class="btn btn-primary">Filtrar</button></div>
</form>

<div class="tarjeta">
    <div class="table-responsive">
        <table class="table tabla-admin table-hover align-middle mb-0">
            <thead><tr><th>N.º</th><th><?= $tipo === 'PREMATRICULA' ? 'Postulante' : 'Estudiante' ?></th><th>Cédula</th><th>Carrera / nivel</th>
                <th>Período</th><th>Asig.</th><th>Docs.</th><th>Enviada</th><th>Estado</th><th></th></tr></thead>
            <tbody>
            <?php if (!$filas): ?><tr><td colspan="10" class="text-center text-secondary py-4">No hay solicitudes con esos filtros.</td></tr><?php endif; ?>
            <?php foreach ($filas as $f): ?>
                <tr>
                    <td class="text-secondary"><?= (int) $f['id_solicitud'] ?></td>
                    <td class="fw-semibold"><?= e(nombreCompleto($f)) ?></td>
                    <td><?= e($f['numero_documento']) ?></td>
                    <td class="small"><?= e($f['carrera']) ?><br><span class="text-secondary"><?= e($niveles[(int) $f['nivel']] ?? '') ?></span></td>
                    <td class="small"><?= e($f['nombre_periac']) ?></td>
                    <td><?= (int) $f['asignaturas'] ?></td>
                    <td><?= (int) $f['documentos'] ?></td>
                    <td class="small text-nowrap"><?= e(fechaHora($f['fecha_envio'])) ?></td>
                    <td><?= insignia($f['estado'], ESTADOS_SOLICITUD) ?></td>
                    <td class="text-end"><a class="btn btn-sm btn-outline-primary" href="solicitud.php?id=<?= (int) $f['id_solicitud'] ?>">Revisar</a></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<div class="mt-3"><?= $paginacion ?></div>
<?php finAdmin(); ?>
