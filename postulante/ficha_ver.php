<?php
declare(strict_types=1);

require_once __DIR__ . '/comun.php';
require_once __DIR__ . '/../comun/ficha.php';

$ins = exigirPostulante();
$ficha = fichaObtener('id_inscripcion', (int) $ins['id_inscripcion'])
    ?? ($ins['id_estudiante'] ? fichaObtener('id_estudiante', (int) $ins['id_estudiante']) : null);
if (!$ficha) {
    redirigir('ficha.php');
}

inicioPostulante('Ficha socioeconómica', $ins);
?>
<div class="d-flex justify-content-between mb-3 no-print">
    <a href="panel.php" class="btn btn-outline-secondary btn-sm">&larr; Volver al panel</a>
    <button class="btn btn-primary btn-sm" onclick="window.print()">Imprimir</button>
</div>
<?php fichaHoja($ficha, personaDeInscripcion($ins)); ?>
<?php finPagina(); ?>
