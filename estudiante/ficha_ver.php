<?php
declare(strict_types=1);

require_once __DIR__ . '/comun.php';
require_once __DIR__ . '/../comun/ficha.php';

$est = exigirEstudiante();
$ficha = fichaObtener('id_estudiante', (int) $est['id_estudiante']);
if (!$ficha) {
    redirigir('ficha.php');
}
$hab = habilitacionEstudiante((int) $est['id_estudiante']);

inicioEstudiante('Ficha socioeconómica', $est);
?>
<div class="d-flex justify-content-between mb-3 no-print">
    <a href="panel.php" class="btn btn-outline-secondary btn-sm">&larr; Volver al panel</a>
    <button class="btn btn-primary btn-sm" onclick="window.print()">Imprimir</button>
</div>
<?php fichaHoja($ficha, personaDeEstudiante($est, $hab['carrera'])); ?>
<?php finPagina(); ?>
