<?php
declare(strict_types=1);

/**
 * ENTREGA SEGURA DE ARCHIVOS SUBIDOS
 * La carpeta uploads/ está bloqueada; los archivos solo se ven por aquí y solo su dueño
 * (postulante/estudiante) o el personal administrativo.
 *   archivo.php?tipo=foto|comprobante&id=<id_inscripcion>
 *   archivo.php?tipo=doc&id=<id_documento>
 *   archivo.php?tipo=conadis&id=<id_ficha>
 */

// Captura cualquier salida accidental (espacios o BOM de archivos editados) para no dañar la imagen
ob_start();

require_once __DIR__ . '/config/funciones.php';

iniciarSesion();

$tipo = (string) ($_GET['tipo'] ?? '');
$id = (int) ($_GET['id'] ?? 0);
$pdo = conexion();

$esAdmin = !empty($_SESSION['admin_id']);
$postulante = (int) ($_SESSION['postulante_id'] ?? 0);
$estudiante = (int) ($_SESSION['estudiante_id'] ?? 0);

function negar(): never
{
    http_response_code(404);
    exit('Archivo no disponible.');
}

$ruta = null;
$permitido = $esAdmin;

switch ($tipo) {
    case 'foto':
    case 'comprobante':
        $q = $pdo->prepare('SELECT imagen, comprobante_pago, id_estudiante FROM inscripciones WHERE id_inscipcion = ?');
        $q->execute([$id]);
        $r = $q->fetch() ?: negar();
        $ruta = $tipo === 'foto' ? $r['imagen'] : $r['comprobante_pago'];
        $permitido = $permitido || $postulante === $id || ($estudiante && (int) $r['id_estudiante'] === $estudiante);
        break;

    case 'doc':
        $q = $pdo->prepare('SELECT d.archivo, s.id_inscripcion, s.id_estudiante FROM solicitud_documento d
            JOIN solicitud_matricula s ON s.id_solicitud = d.id_solicitud WHERE d.id_documento = ?');
        $q->execute([$id]);
        $r = $q->fetch() ?: negar();
        $ruta = $r['archivo'];
        $permitido = $permitido || ($postulante && (int) $r['id_inscripcion'] === $postulante)
            || ($estudiante && (int) $r['id_estudiante'] === $estudiante);
        break;

    case 'conadis':
        $q = $pdo->prepare('SELECT archivo_conadis, id_inscripcion, id_estudiante FROM ficha_socioeconomica WHERE id_ficha = ?');
        $q->execute([$id]);
        $r = $q->fetch() ?: negar();
        $ruta = $r['archivo_conadis'];
        $permitido = $permitido || ($postulante && (int) $r['id_inscripcion'] === $postulante)
            || ($estudiante && (int) $r['id_estudiante'] === $estudiante);
        break;

    default:
        negar();
}

if (!$permitido || !$ruta || str_contains($ruta, '..')) {
    negar();
}

$archivo = DIR_UPLOADS . '/' . ltrim(str_replace('\\', '/', $ruta), '/');
if (!is_file($archivo)) {
    // Registros antiguos guardados con una ruta relativa al sistema (p. ej. assets/...)
    $alterno = realpath(__DIR__ . '/' . ltrim($ruta, '/'));
    if ($alterno && str_starts_with($alterno, realpath(__DIR__)) && is_file($alterno)) {
        $archivo = $alterno;
    } else {
        error_log('[ISTMS archivo] No existe: ' . $archivo);
        negar();
    }
}

$mime = (new finfo(FILEINFO_MIME_TYPE))->file($archivo) ?: 'application/octet-stream';
if (!isset(MIME_PERMITIDOS[$mime])) {
    negar();
}

while (ob_get_level() > 0) {
    ob_end_clean();
}
header('Content-Type: ' . $mime);
header('Content-Length: ' . filesize($archivo));
header('Content-Disposition: inline; filename="' . $tipo . '-' . $id . '.' . MIME_PERMITIDOS[$mime] . '"');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, max-age=300');
readfile($archivo);
