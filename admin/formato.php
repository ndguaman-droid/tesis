<?php
declare(strict_types=1);

/** Secretaría: Formulario de matrícula / Solicitud de ingreso de cualquier solicitud */

require_once __DIR__ . '/comun.php';
require_once __DIR__ . '/../comun/formatos.php';

exigirAdmin();
$id = (int) ($_GET['id'] ?? 0);
$doc = isset(FORMATOS[$_GET['doc'] ?? '']) ? $_GET['doc'] : 'matricula';
$d = datosFormatos($id);
if (!$d) {
    flash('warning', 'La solicitud no existe.');
    redirigir('solicitudes.php');
}
paginaFormato($d, $doc, 'solicitud.php?id=' . $id);
