<?php
declare(strict_types=1);

/**
 * DETALLE DE UNA INSCRIPCIÓN: revisar información y documentos, aprobar, observar o rechazar
 */

require_once __DIR__ . '/comun.php';
require_once __DIR__ . '/../comun/hoja_inscripcion.php';

$cuenta = exigirAdmin();
$pdo = conexion();
$id = (int) ($_GET['id'] ?? 0);

function cargarInscripcion(int $id): ?array
{
    $q = conexion()->prepare('SELECT i.*, i.id_inscipcion AS id_inscripcion, e.nombre AS carrera, p.nombre_pais, pr.nombre AS provincia, c.canton,
            u.nombre AS revisor
        FROM inscripciones i
        LEFT JOIN especialidad e ON e.id_especialidad = i.id_especialidad
        LEFT JOIN pais p ON p.id_pais = i.id_pais
        LEFT JOIN provincia pr ON pr.id_provincia = i.id_provincia
        LEFT JOIN cantones c ON c.id_canton = i.id_canton
        LEFT JOIN usuarios u ON u.id_usuario = i.id_usuario_revisa
        WHERE i.id_inscipcion = ?');
    $q->execute([$id]);
    return $q->fetch() ?: null;
}

$ins = cargarInscripcion($id);
if (!$ins) {
    flash('warning', 'La inscripción no existe.');
    redirigir('inscripciones.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validarCsrf();
    $accion = (string) ($_POST['accion'] ?? '');
    $obs = limpiar($_POST['observacion'] ?? '', 500);
    $revisables = ['REGISTRADA', 'OBSERVADA', 'RECHAZADA'];

    if (in_array($accion, ['aprobar', 'observar', 'rechazar'], true) && in_array($ins['estado'], $revisables, true)) {
        if ($accion !== 'aprobar' && $obs === '') {
            flash('danger', 'Escriba la observación o el motivo para el postulante.');
            redirigir("inscripcion.php?id={$id}");
        }
        $nuevo = ['aprobar' => 'PENDIENTE_EXAMEN', 'observar' => 'OBSERVADA', 'rechazar' => 'RECHAZADA'][$accion];
        $pdo->prepare('UPDATE inscripciones SET estado = ?, observacion = ?, id_usuario_revisa = ?, fecha_revision = NOW() WHERE id_inscipcion = ?')
            ->execute([$nuevo, $accion === 'aprobar' ? null : $obs, $cuenta['id_usuario'], $id]);
        $texto = ['aprobar' => 'Inscripción verificada: datos y documentos correctos', 'observar' => 'Inscripción observada',
                  'rechazar' => 'Inscripción rechazada'][$accion];
        bitacora($texto, actorAdmin($cuenta), $id, null, null, $obs ?: null);
        flash('success', $texto . '.');
        redirigir($accion === 'aprobar' ? 'inscripciones.php?estado=REGISTRADA' : "inscripcion.php?id={$id}");
    }
    redirigir("inscripcion.php?id={$id}");
}

$q = $pdo->prepare('SELECT * FROM bitacora_tramite WHERE id_inscripcion = ? ORDER BY fecha DESC, id DESC');
$q->execute([$id]);
$historial = $q->fetchAll();

$q = $pdo->prepare('SELECT id_ficha FROM ficha_socioeconomica WHERE id_inscripcion = ?');
$q->execute([$id]);
$idFicha = $q->fetchColumn();

$esPdf = str_ends_with((string) $ins['comprobante_pago'], '.pdf');
$urlPago = url('archivo.php?tipo=comprobante&id=' . $id);

inicioAdmin('Inscripción N.º ' . str_pad((string) $id, 6, '0', STR_PAD_LEFT), $cuenta, 'inscripciones');
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3 no-print">
    <a href="inscripciones.php" class="btn btn-sm btn-outline-secondary">&larr; Volver a la lista</a>
    <div class="d-flex gap-2 align-items-center">
        <?= insignia($ins['estado'], ESTADOS_INSCRIPCION) ?>
        <?php if ($idFicha): ?><a class="btn btn-sm btn-outline-primary" href="ficha.php?id=<?= (int) $idFicha ?>">Ficha socioeconómica</a><?php endif; ?>
        <button class="btn btn-sm btn-outline-primary" onclick="window.print()">Imprimir</button>
    </div>
</div>

<div class="row g-4">
    <div class="col-xl-7"><?php hojaInscripcion($ins); ?></div>
    <div class="col-xl-5 no-print">
        <div class="tarjeta p-3 mb-3">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <h2 class="h6 fw-bold mb-0">Comprobante de pago</h2>
                <a href="<?= $urlPago ?>" target="_blank" rel="noopener" class="small">Abrir en otra pestaña</a>
            </div>
            <?php if ($esPdf): ?>
                <iframe src="<?= $urlPago ?>" class="visor-doc" title="Comprobante de pago"></iframe>
            <?php else: ?>
                <img src="<?= $urlPago ?>" alt="Comprobante de pago" class="img-fluid rounded border">
            <?php endif; ?>
        </div>

        <?php if (in_array($ins['estado'], ['REGISTRADA', 'OBSERVADA', 'RECHAZADA'], true)): ?>
            <div class="tarjeta p-3 mb-3">
                <h2 class="h6 fw-bold">Resultado de la revisión</h2>
                <?php if ($ins['estado'] === 'OBSERVADA'): ?><div class="alert alert-warning small py-2">Esperando corrección del postulante.</div><?php endif; ?>
                <form method="post" class="mb-3" data-confirmar="¿Confirmar que la información y los documentos son correctos?">
                    <?= campoCsrf() ?><input type="hidden" name="accion" value="aprobar">
                    <button class="btn btn-success w-100">Aprobar inscripción (pasa al examen de admisión)</button>
                </form>
                <form method="post">
                    <?= campoCsrf() ?>
                    <label class="form-label small" for="observacion">Observación / motivo (lo verá el postulante)</label>
                    <textarea class="form-control mb-2" id="observacion" name="observacion" rows="3" maxlength="500"
                              placeholder="Ej.: La fotografía no es tipo carné. Suba una con fondo claro."><?= e($ins['observacion']) ?></textarea>
                    <div class="d-flex gap-2">
                        <button name="accion" value="observar" class="btn btn-warning flex-fill">Observar (pedir corrección)</button>
                        <button name="accion" value="rechazar" class="btn btn-outline-danger" onclick="return confirm('¿Rechazar la inscripción?')">Rechazar</button>
                    </div>
                </form>
            </div>
        <?php elseif ($ins['estado'] === 'PENDIENTE_EXAMEN'): ?>
            <div class="alert alert-info">Inscripción verificada. <a href="examen.php" class="alert-link">Registrar la nota del examen</a>.</div>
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
