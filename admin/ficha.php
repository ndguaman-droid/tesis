<?php
declare(strict_types=1);

/**
 * VER FICHA SOCIOECONÓMICA (Secretaría / Bienestar Estudiantil)
 */

require_once __DIR__ . '/comun.php';
require_once __DIR__ . '/../comun/ficha.php';

$cuenta = exigirAdmin();
$pdo = conexion();
$id = (int) ($_GET['id'] ?? 0);

$q = $pdo->prepare('SELECT * FROM ficha_socioeconomica WHERE id_ficha = ?');
$q->execute([$id]);
$base = $q->fetch();
if (!$base) {
    flash('warning', 'La ficha no existe.');
    redirigir('panel.php');
}
$ficha = $base['id_estudiante'] ? fichaObtener('id_estudiante', (int) $base['id_estudiante']) : fichaObtener('id_inscripcion', (int) $base['id_inscripcion']);

// Persona: estudiante si ya existe; si no, la inscripción
if ($base['id_estudiante']) {
    $q = $pdo->prepare('SELECT e.*, (SELECT es.nombre FROM matricula m JOIN especialidad es ON es.id_especialidad = m.id_especialidad
            WHERE m.id_estudiante = e.id_estudiante ORDER BY m.id_matricula DESC LIMIT 1) AS carrera FROM estudiante e WHERE id_estudiante = ?');
    $q->execute([$base['id_estudiante']]);
} else {
    $q = $pdo->prepare('SELECT i.*, es.nombre AS carrera FROM inscripciones i LEFT JOIN especialidad es ON es.id_especialidad = i.id_especialidad
        WHERE id_inscipcion = ?');
    $q->execute([$base['id_inscripcion']]);
}
$p = $q->fetch();
$persona = [
    'nombre' => nombreCompleto($p), 'documento' => $p['numero_documento'], 'nacimiento' => date('d/m/Y', strtotime($p['fecha_nacimento'])),
    'edad' => 0, 'celular' => $p['telefono_celular'], 'correo' => $p['correo'], 'carrera' => $p['carrera'] ?? '', 'direccion' => $p['direccion'],
];

inicioAdmin('Ficha socioeconómica', $cuenta, '');
?>
<div class="d-flex justify-content-between mb-3 no-print">
    <a href="javascript:history.back()" class="btn btn-sm btn-outline-secondary">&larr; Volver</a>
    <div class="d-flex gap-2">
        <?php if ($ficha['archivo_conadis']): ?>
            <a class="btn btn-sm btn-outline-primary" target="_blank" rel="noopener" href="<?= url('archivo.php?tipo=conadis&id=' . (int) $ficha['id_ficha']) ?>">Ver carnet CONADIS</a>
        <?php endif; ?>
        <button class="btn btn-sm btn-primary" onclick="window.print()">Imprimir</button>
    </div>
</div>
<?php fichaHoja($ficha, $persona); ?>
<?php finAdmin(); ?>
