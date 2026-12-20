<?php
declare(strict_types=1);

/** Vista previa del Formulario de matrícula / Solicitud de ingreso de la pre-matrícula */

require_once __DIR__ . '/comun.php';
require_once __DIR__ . '/../comun/formatos.php';

$ins = exigirPostulante();
$doc = isset(FORMATOS[$_GET['doc'] ?? '']) ? $_GET['doc'] : 'matricula';
$q = conexion()->prepare("SELECT id_solicitud FROM solicitud_matricula WHERE id_solicitud = ? AND id_inscripcion = ? AND tipo = 'PREMATRICULA'");
$q->execute([(int) ($_GET['id'] ?? 0), $ins['id_inscripcion']]);
$idSol = (int) $q->fetchColumn();
$d = $idSol ? datosFormatos($idSol) : null;
if (!$d) {
    redirigir('prematricula.php');
}
paginaFormato($d, $doc, 'prematricula.php');
