<?php
declare(strict_types=1);

/**
 * RESUMEN DEL PANEL ADMINISTRATIVO
 */

require_once __DIR__ . '/comun.php';

$cuenta = exigirAdmin();
$pdo = conexion();

$ins = array_fill_keys(array_keys(ESTADOS_INSCRIPCION), 0);
foreach ($pdo->query('SELECT estado, COUNT(*) n FROM inscripciones GROUP BY estado') as $f) {
    $ins[$f['estado']] = (int) $f['n'];
}
$sol = ['PREMATRICULA' => array_fill_keys(array_keys(ESTADOS_SOLICITUD), 0), 'MATRICULA' => array_fill_keys(array_keys(ESTADOS_SOLICITUD), 0)];
foreach ($pdo->query('SELECT tipo, estado, COUNT(*) n FROM solicitud_matricula GROUP BY tipo, estado') as $f) {
    $sol[$f['tipo']][$f['estado']] = (int) $f['n'];
}
$abiertos = periodosAbiertos();
$p = contarPendientes();

inicioAdmin('Resumen', $cuenta, 'panel');
?>
<div class="row g-3 mb-4">
    <?php foreach ([
        ['Inscripciones por revisar', $p['inscripciones'], 'inscripciones.php?estado=REGISTRADA', 'primary'],
        ['Pendientes de nota de examen', $p['examen'], 'examen.php', 'info'],
        ['Pre-matrículas por revisar', $p['prematriculas'], 'solicitudes.php?tipo=PREMATRICULA&estado=PENDIENTE_REVISION', 'warning'],
        ['Matrículas por revisar', $p['matriculas'], 'solicitudes.php?tipo=MATRICULA&estado=PENDIENTE_REVISION', 'success'],
    ] as [$t, $n, $ruta, $color]): ?>
        <div class="col-sm-6 col-xl-3">
            <a href="<?= e($ruta) ?>" class="text-decoration-none">
                <div class="tarjeta p-3 h-100 border-start border-4 border-<?= $color ?>">
                    <div class="text-secondary small"><?= e($t) ?></div>
                    <div class="cifra text-<?= $color === 'warning' ? 'dark' : $color ?>"><?= $n ?></div>
                </div>
            </a>
        </div>
    <?php endforeach; ?>
</div>

<div class="row g-4">
    <div class="col-lg-6">
        <div class="tarjeta p-4 h-100">
            <h2 class="h6 fw-bold">Inscripciones por estado</h2>
            <table class="table table-sm mb-0">
                <?php foreach (ESTADOS_INSCRIPCION as $k => [$t, $c]): ?>
                    <tr><td><?= insignia($k, ESTADOS_INSCRIPCION) ?></td>
                        <td class="text-end"><a href="inscripciones.php?estado=<?= e($k) ?>"><?= $ins[$k] ?></a></td></tr>
                <?php endforeach; ?>
            </table>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="tarjeta p-4 h-100">
            <h2 class="h6 fw-bold">Solicitudes</h2>
            <table class="table table-sm mb-0">
                <thead><tr><th>Estado</th><th class="text-end">Pre-matrículas</th><th class="text-end">Matrículas</th></tr></thead>
                <?php foreach (ESTADOS_SOLICITUD as $k => $x): ?>
                    <tr><td><?= insignia($k, ESTADOS_SOLICITUD) ?></td>
                        <td class="text-end"><a href="solicitudes.php?tipo=PREMATRICULA&estado=<?= e($k) ?>"><?= $sol['PREMATRICULA'][$k] ?></a></td>
                        <td class="text-end"><a href="solicitudes.php?tipo=MATRICULA&estado=<?= e($k) ?>"><?= $sol['MATRICULA'][$k] ?></a></td></tr>
                <?php endforeach; ?>
            </table>
        </div>
    </div>
    <div class="col-12">
        <div class="tarjeta p-4">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <h2 class="h6 fw-bold mb-0">Períodos académicos abiertos</h2>
                <a href="periodos.php" class="btn btn-sm btn-outline-primary">Gestionar períodos</a>
            </div>
            <?php if (!$abiertos): ?>
                <p class="text-secondary mb-0">No hay períodos activos: los aspirantes no pueden inscribirse ni matricularse.
                    <a href="periodos.php">Active un período</a>.</p>
            <?php else: ?>
                <table class="table table-sm mb-0">
                    <thead><tr><th>Período</th><th>Inicio</th><th>Fin</th></tr></thead>
                    <?php foreach ($abiertos as $per): ?>
                        <tr><td><?= e($per['nombre_periac']) ?></td><td><?= e(fechaLarga($per['f_inicio'])) ?></td><td><?= e(fechaLarga($per['f_fin'])) ?></td></tr>
                    <?php endforeach; ?>
                </table>
            <?php endif; ?>
        </div>
    </div>
</div>
<?php finAdmin(); ?>
