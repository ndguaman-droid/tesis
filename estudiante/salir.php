<?php
declare(strict_types=1);

require_once __DIR__ . '/comun.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validarCsrf();
    unset($_SESSION['estudiante_id']);
    session_regenerate_id(true);
}
redirigir(url('estudiante/login.php'));
