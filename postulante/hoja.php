<?php
declare(strict_types=1);

/**
 * HOJA DE INSCRIPCIÓN (para revisar o imprimir)
 */

require_once __DIR__ . '/comun.php';

$ins = exigirPostulante();
inicioPostulante('Hoja de inscripción', $ins);
require __DIR__ . '/../comun/hoja_inscripcion.php';
?>
<div class="d-flex justify-content-between mb-3 no-print">
    <a href="panel.php" class="btn btn-outline-secondary btn-sm">&larr; Volver al panel</a>
    <button class="btn btn-primary btn-sm" onclick="window.print()">Imprimir</button>
</div>
<?php hojaInscripcion($ins); ?>
<?php finPagina(); ?>
