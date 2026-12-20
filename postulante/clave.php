<?php
declare(strict_types=1);

require_once __DIR__ . '/comun.php';
require_once __DIR__ . '/../comun/clave.php';

$cuenta = exigirCuenta();
inicioPostulante('Cambiar contraseña', $cuenta);
paginaCambioClave('cuenta_postulante', 'id_cuenta', (int) $cuenta['id_cuenta'], $cuenta['clave'], $cuenta['numero_documento'],
    'panel.php', 'Postulante', $cuenta['id_inscripcion'] ? (int) $cuenta['id_inscripcion'] : null);
finPagina();
