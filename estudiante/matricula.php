<?php
declare(strict_types=1);

/**
 * MATRÍCULA DE ESTUDIANTES QUE CONTINÚAN
 * Se habilita cuando Secretaría registra que el estudiante aprobó el ciclo anterior.
 */

require_once __DIR__ . '/comun.php';
require_once __DIR__ . '/../comun/ficha.php';
require_once __DIR__ . '/../comun/tramite.php';

$est = exigirEstudiante();
$id = (int) $est['id_estudiante'];
$hab = habilitacionEstudiante($id);

if (!$hab['id_especialidad']) {
    flash('warning', $hab['bloqueo'] ?? 'No se encontró su carrera. Acérquese a Secretaría.');
    redirigir('panel.php');
}

// Períodos en los que ya tiene matrícula
$q = conexion()->prepare('SELECT id_periodoac FROM matricula WHERE id_estudiante = ?');
$q->execute([$id]);
$yaMatriculado = array_map('intval', $q->fetchAll(PDO::FETCH_COLUMN));

inicioEstudiante('Matrícula', $est);
paginaSolicitud([
    'tipo'             => 'MATRICULA',
    'campo'            => 'id_estudiante',
    'id'               => $id,
    'id_inscripcion'   => null,
    'id_estudiante'    => $id,
    'id_especialidad'  => $hab['id_especialidad'],
    'carrera'          => $hab['carrera'],
    'nivel'            => $hab['nivel'],
    'documentos'       => DOCS_MATRICULA,
    'ficha_ok'         => fichaVigente(fichaObtener('id_estudiante', $id)),
    'ficha_url'        => 'ficha.php?volver=matricula',
    'actor'            => 'Estudiante',
    'volver'           => 'panel.php',
    'titulo'           => 'Matrícula — estudiantes que continúan',
    'bloqueo'          => $hab['bloqueo'],
    'periodos_excluir' => $yaMatriculado,
]);
finPagina();
