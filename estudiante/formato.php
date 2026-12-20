<?php
declare(strict_types=1);

/**
 * Vista previa del Formulario de matrícula / Solicitud de ingreso del estudiante que continúa.
 *  ?id=<solicitud>       una matrícula ya iniciada
 *  ?periodo=<período>    antes de iniciarla (siguiente ciclo y asignaturas que ofrece)
 */

require_once __DIR__ . '/comun.php';
require_once __DIR__ . '/../comun/formatos.php';

$est = exigirEstudiante();
$idEst = (int) $est['id_estudiante'];
$doc = isset(FORMATOS[$_GET['doc'] ?? '']) ? $_GET['doc'] : 'matricula';
$d = null;

if (isset($_GET['id'])) {
    $q = conexion()->prepare("SELECT id_solicitud FROM solicitud_matricula WHERE id_solicitud = ? AND id_estudiante = ? AND tipo = 'MATRICULA'");
    $q->execute([(int) $_GET['id'], $idEst]);
    $idSol = (int) $q->fetchColumn();
    $d = $idSol ? datosFormatos($idSol) : null;
} elseif (isset($_GET['periodo'])) {
    $hab = habilitacionEstudiante($idEst);
    $idPer = (int) $_GET['periodo'];
    $permitido = !$hab['bloqueo'] && in_array($idPer, array_column(periodosParaMatricula($idEst), 'id_periodoac'), true);
    $d = $permitido ? datosFormatosEstudiante($idEst, $idPer, $hab['id_especialidad'], $hab['nivel']) : null;
}

if (!$d) {
    redirigir('panel.php');
}
paginaFormato($d, $doc, 'panel.php');
