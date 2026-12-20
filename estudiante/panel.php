<?php
declare(strict_types=1);

/**
 * PANEL DEL ESTUDIANTE QUE CONTINÚA
 */

require_once __DIR__ . '/comun.php';
require_once __DIR__ . '/../comun/ficha.php';
require_once __DIR__ . '/../comun/tramite.php';

$est = exigirEstudiante();
$id = (int) $est['id_estudiante'];
$pdo = conexion();

$hab = habilitacionEstudiante($id);
$mats = matriculasEstudiante($id);
$ficha = fichaObtener('id_estudiante', $id);
$niveles = niveles();

$q = $pdo->prepare("SELECT s.*, pa.nombre_periac FROM solicitud_matricula s JOIN periodo_academico pa ON pa.id_periodoac = s.id_periodoac
    WHERE s.id_estudiante = ? AND s.tipo = 'MATRICULA' ORDER BY s.id_solicitud DESC LIMIT 1");
$q->execute([$id]);
$sol = $q->fetch() ?: null;
$solAbierta = $sol && in_array((int) $sol['id_periodoac'], array_map(fn($p) => (int) $p['id_periodoac'], periodosAbiertos()), true);

inicioEstudiante('Mi matrícula', $est);
?>
<?php if (password_verify($est['numero_documento'], $est['clave'])): ?>
    <div class="alert alert-warning d-flex flex-wrap justify-content-between align-items-center gap-2">
        <span>Su contraseña todavía es su número de cédula. Por seguridad, cámbiela.</span>
        <a href="clave.php" class="btn btn-sm btn-warning">Cambiar contraseña</a>
    </div>
<?php endif; ?>

<div class="row g-4">
    <div class="col-lg-4">
        <div class="tarjeta p-4">
            <h1 class="h5 fw-bold mb-1"><?= e(nombreCompleto($est)) ?></h1>
            <div class="text-secondary small mb-3">Cédula: <?= e($est['numero_documento']) ?> · Código: <?= e($est['codigo_estudiante']) ?></div>
            <div class="small text-secondary">Carrera</div>
            <div class="fw-semibold mb-2"><?= e($hab['carrera'] ?: '—') ?></div>
            <div class="small text-secondary">Correo institucional</div>
            <div class="fw-semibold mb-3 text-break"><?= e($est['correo_institucional'] ?: '—') ?></div>
            <div class="d-grid gap-2">
                <a href="ficha.php" class="btn btn-outline-primary btn-sm"><?= $ficha ? 'Actualizar ficha socioeconómica' : 'Registrar ficha socioeconómica' ?></a>
                <?php if ($ficha): ?><a href="ficha_ver.php" class="btn btn-outline-secondary btn-sm">Ver / imprimir ficha</a><?php endif; ?>
                <a href="clave.php" class="btn btn-outline-secondary btn-sm">Cambiar contraseña</a>
            </div>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="tarjeta p-4 mb-4">
            <h2 class="h5 fw-bold text-istms">Matrícula del nuevo período</h2>
            <?php if ($solAbierta): ?>
                <p class="mb-2">Solicitud para <strong><?= e($sol['nombre_periac']) ?></strong>: <?= insignia($sol['estado'], ESTADOS_SOLICITUD) ?></p>
                <?php if ($sol['estado'] === 'OBSERVADA' && $sol['observacion']): ?>
                    <div class="alert alert-warning py-2">Observación: <?= e($sol['observacion']) ?></div>
                <?php endif; ?>
                <a href="matricula.php" class="btn btn-primary">Ver mi solicitud de matrícula</a>
            <?php elseif ($hab['bloqueo']): ?>
                <div class="alert alert-secondary mb-0"><?= $hab['bloqueo'] ?></div>
            <?php else:
                $u = $hab['ultima'];
                $nomNivel = $niveles[$hab['nivel']] ?? '';
                $nivelOk = hayOfertaNivel($hab['id_especialidad'], $hab['nivel']);
                $periodosNuevos = periodosParaMatricula($id);
                $asigNivel = array_values(array_filter(ofertaPeriodo(0, $hab['id_especialidad']), fn($a) => (int) $a['id_periodo'] === $hab['nivel']));
                ?>
                <div class="alert alert-success">
                    Secretaría registró que <strong>aprobó el ciclo <?= e($niveles[(int) $u['nivel']] ?? '') ?></strong>
                    (<?= e($u['nombre_periac']) ?>). Le corresponde matricularse en <strong><?= e($nomNivel) ?></strong>
                    de <strong><?= e($hab['carrera']) ?></strong>.
                </div>
                <?php if (!$nivelOk): ?>
                    <div class="alert alert-warning mb-0">Secretaría todavía no habilita <strong><?= e($nomNivel) ?></strong> de su carrera.
                        Podrá matricularse cuando lo habilite.</div>
                <?php elseif (!$periodosNuevos): ?>
                    <div class="alert alert-secondary mb-0">Por ahora no hay un período académico abierto para matrícula.</div>
                <?php else: ?>
                    <?php foreach ($periodosNuevos as $pn): ?>
                        <div class="border rounded p-3 mb-3">
                            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                                <div>
                                    <div class="small text-secondary">Nuevo período académico</div>
                                    <div class="h6 fw-bold mb-0"><?= e($pn['nombre_periac']) ?></div>
                                    <?php if ($pn['f_inicio']): ?><div class="small text-secondary">
                                        <?= e(date('d/m/Y', strtotime($pn['f_inicio']))) ?> – <?= e(date('d/m/Y', strtotime((string) $pn['f_fin']))) ?></div><?php endif; ?>
                                </div>
                                <form method="post" action="matricula.php" class="m-0">
                                    <?= campoCsrf() ?><input type="hidden" name="accion" value="crear">
                                    <input type="hidden" name="id_periodoac" value="<?= $pn['id_periodoac'] ?>">
                                    <button class="btn btn-primary">Matricularme en este período</button>
                                </form>
                            </div>
                            <div class="small fw-semibold mb-1">Formularios que le corresponde aplicar (ya llenos con sus datos):</div>
                            <div class="d-flex flex-wrap gap-2">
                                <a class="btn btn-sm btn-outline-primary" target="_blank" rel="noopener"
                                   href="formato.php?periodo=<?= $pn['id_periodoac'] ?>&doc=matricula">Formulario de matrícula — <?= e($nomNivel) ?></a>
                                <a class="btn btn-sm btn-outline-primary" target="_blank" rel="noopener"
                                   href="formato.php?periodo=<?= $pn['id_periodoac'] ?>&doc=solicitud">Solicitud de ingreso</a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                    <div class="small fw-semibold">Asignaturas de <?= e($nomNivel) ?>:</div>
                    <ol class="small mb-0"><?php foreach ($asigNivel as $a): ?><li><?= e($a['nombre_asig']) ?></li><?php endforeach; ?></ol>
                <?php endif; ?>
            <?php endif; ?>

            <hr>
            <div class="d-flex align-items-center gap-2">
                <span class="fw-semibold">Ficha socioeconómica:</span>
                <?php if (fichaVigente($ficha)): ?>
                    <span class="badge bg-success">Al día</span>
                    <span class="small text-secondary">actualizada el <?= e(fechaHora($ficha['fecha_actualizacion'])) ?></span>
                <?php else: ?>
                    <span class="badge bg-warning text-dark"><?= $ficha ? 'Debe actualizarla' : 'Pendiente' ?></span>
                    <a href="ficha.php" class="small">Completar ahora</a>
                <?php endif; ?>
            </div>
        </div>

        <div class="tarjeta p-4">
            <h2 class="h6 fw-bold text-istms">Mis matrículas</h2>
            <?php if (!$mats): ?>
                <p class="text-secondary small mb-0">No hay matrículas registradas.</p>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <thead class="table-light"><tr><th>Período académico</th><th>Nivel</th><th>Asignaturas</th><th>Resultado del ciclo</th></tr></thead>
                        <tbody>
                        <?php foreach ($mats as $m): ?>
                            <tr>
                                <td><?= e($m['nombre_periac']) ?></td>
                                <td><?= e($niveles[(int) $m['nivel']] ?? '—') ?></td>
                                <td><?= (int) $m['num_asignaturas'] ?></td>
                                <td><?= insignia($m['resultado_ciclo'], RESULTADOS_CICLO) ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>
<?php finPagina(); ?>
