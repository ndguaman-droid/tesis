<?php
declare(strict_types=1);

/**
 * REGISTRO / ACTUALIZACIÓN DE LA FICHA SOCIOECONÓMICA DEL POSTULANTE
 */

require_once __DIR__ . '/comun.php';
require_once __DIR__ . '/../comun/ficha.php';

$ins = exigirPostulante();
$id = (int) $ins['id_inscripcion'];

if ($ins['id_estudiante']) {
    flash('info', 'Usted ya es estudiante: actualice su ficha desde el panel de estudiantes.');
    redirigir(url('estudiante/login.php'));
}

$ficha = fichaObtener('id_inscripcion', $id);
$errores = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validarCsrf();
    $errores = fichaGuardar('id_inscripcion', $id, 'Postulante');
    if (!$errores) {
        flash('success', 'Ficha socioeconómica guardada.');
        redirigir(isset($_GET['volver']) && $_GET['volver'] === 'prematricula' ? 'prematricula.php' : 'panel.php');
    }
    // Mantener lo escrito para corregir
    $ficha = array_merge($ficha ?? [], array_map(fn($v) => is_array($v) ? $v : (string) $v, $_POST));
    // Una opción «otro» escrita se conserva como texto
    foreach ($_POST as $k => $val) {
        if (is_string($val) && str_ends_with($k, '_otro') && trim($val) !== '' && in_array($_POST[substr($k, 0, -5)] ?? '', OPCIONES_OTRO, true)) {
            $ficha[substr($k, 0, -5)] = mayus($val);
        }
    }
    $ficha['familiares'] = [];
    foreach ((array) ($_POST['fam_nombres'] ?? []) as $i => $n) {
        $par = (string) ($_POST['fam_parentesco'][$i] ?? '');
        if (in_array($par, OPCIONES_OTRO, true) && trim((string) ($_POST['fam_parentesco_otro'][$i] ?? '')) !== '') {
            $par = mayus($_POST['fam_parentesco_otro'][$i]);
        }
        $ficha['familiares'][] = ['nombres' => $n, 'edad' => $_POST['fam_edad'][$i] ?? '', 'estado_civil' => $_POST['fam_estado_civil'][$i] ?? '',
            'parentesco' => $par, 'nivel_instruccion' => $_POST['fam_instruccion'][$i] ?? '',
            'ocupacion' => $_POST['fam_ocupacion'][$i] ?? ''];
    }
}

inicioPostulante('Ficha socioeconómica', $ins);
?>
<div class="tarjeta p-4 p-lg-5">
    <div class="d-flex flex-wrap justify-content-between gap-2 mb-2">
        <h1 class="h4 fw-bold text-istms mb-0">Ficha socioeconómica</h1>
        <?php if ($ficha && !empty($ficha['fecha_actualizacion'])): ?>
            <span class="small text-secondary">Última actualización: <?= e(fechaHora($ficha['fecha_actualizacion'])) ?></span>
        <?php endif; ?>
    </div>
    <p class="text-secondary">La información es confidencial y la usa Bienestar Estudiantil para becas y apoyo a estudiantes.</p>
    <?php if ($errores): ?>
        <div class="alert alert-danger"><strong>Revise lo siguiente:</strong>
            <ul class="mb-0"><?php foreach ($errores as $x): ?><li><?= e($x) ?></li><?php endforeach; ?></ul></div>
    <?php endif; ?>
    <?php fichaFormulario($ficha, personaDeInscripcion($ins), 'ficha.php' . (isset($_GET['volver']) ? '?volver=prematricula' : ''), 'panel.php'); ?>
</div>
<?= fichaScript() ?>
<?php finPagina(); ?>
