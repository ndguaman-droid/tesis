<?php
declare(strict_types=1);

require_once __DIR__ . '/comun.php';
require_once __DIR__ . '/../comun/clave.php';

$est = exigirEstudiante();
inicioEstudiante('Cambiar contraseña', $est);
paginaCambioClave('estudiante', 'id_estudiante', (int) $est['id_estudiante'], $est['clave'], $est['numero_documento'],
    'panel.php', 'Estudiante', null, (int) $est['id_estudiante']);
finPagina();
