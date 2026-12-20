<?php
declare(strict_types=1);

require_once __DIR__ . '/comun.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validarCsrf();
    unset($_SESSION['cuenta_id'], $_SESSION['postulante_id']);
    session_regenerate_id(true);
}
redirigir(url('postulante/login.php'));
