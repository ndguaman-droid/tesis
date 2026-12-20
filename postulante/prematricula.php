<?php
declare(strict_types=1);

/**
 * PRE-MATRÍCULA DEL POSTULANTE
 * Disponible cuando Secretaría registra que aprobó el examen de admisión (nota mínima).
 */

require_once __DIR__ . '/comun.php';
require_once __DIR__ . '/../comun/ficha.php';
require_once __DIR__ . '/../comun/tramite.php';

$ins = exigirPostulante();
$id = (int) $ins['id_inscripcion'];

if ($ins['estado'] !== 'APROBADA') {
    flash('warning', 'La pre-matrícula se habilita cuando Secretaría registra que aprobó el examen de admisión.');
    redirigir('panel.php');
}

$ficha = fichaObtener('id_inscripcion', $id);

inicioPostulante('Pre-matrícula', $ins);
paginaSolicitud([
    'tipo'             => 'PREMATRICULA',
    'campo'            => 'id_inscripcion',
    'id'               => $id,
    'id_inscripcion'   => $id,
    'id_estudiante'    => null,
    'id_especialidad'  => (int) $ins['id_especialidad'],
    'carrera'          => (string) $ins['carrera'],
    'elegir_carrera'   => true,
    'nivel'            => (int) (array_key_first(niveles()) ?? 1),
    'documentos'       => DOCS_PREMATRICULA,
    'ficha_ok'         => fichaVigente($ficha),
    'ficha_url'        => 'ficha.php?volver=prematricula',
    'actor'            => 'Postulante',
    'volver'           => 'panel.php',
    'titulo'           => 'Pre-matrícula',
    'bloqueo'          => null,
    'periodos_excluir' => [],
]);
finPagina();
