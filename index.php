<?php
declare(strict_types=1);

/**
 * PORTAL PRINCIPAL - Sistema de Inscripción y Matriculación ISTMS
 */

require_once __DIR__ . '/config/funciones.php';

iniciarSesion();

$periodos = [];
try {
    $periodos = periodosAbiertos();
} catch (Throwable $e) {
    error_log('[ISTMS portal] ' . $e->getMessage());
}

$carreras = [
    ['Administración', 'administracion.jpg'],
    ['Desarrollo de Software', 'software.jpg'],
    ['Mecánica Automotriz', 'mecanica.jpg'],
    ['Electricidad', 'electricidad.jpg'],
    ['Técnicos en Enfermería', 'enfermeria.jpg'],
];

$accesos = [
    [
        'titulo' => 'Postulantes',
        'texto'  => 'Aspirantes nuevos: regístrese, realice su inscripción y siga su examen de admisión, ficha socioeconómica y pre-matrícula.',
        'boton'  => 'Ingreso de postulantes',
        'ruta'   => 'postulante/login.php',
        'icono'  => '<path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/>',
        'clase'  => 'btn-primary',
    ],
    [
        'titulo' => 'Estudiantes que continúan',
        'texto'  => 'Ya soy estudiante del ISTMS: matricularme en el nuevo período y actualizar mi ficha.',
        'boton'  => 'Ingreso de estudiantes',
        'ruta'   => 'estudiante/login.php',
        'icono'  => '<path d="M22 10L12 5 2 10l10 5 10-5z"/><path d="M6 12v5c3 3 9 3 12 0v-5"/>',
        'clase'  => 'btn-outline-primary',
    ],
    [
        'titulo' => 'Administración',
        'texto'  => 'Personal de Secretaría: períodos, revisión de inscripciones, examen y matrículas.',
        'boton'  => 'Panel administrativo',
        'ruta'   => 'admin/ingreso_admin.php',
        'icono'  => '<rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/>',
        'clase'  => 'btn-outline-secondary',
    ],
];
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= INSTITUTO_CORTO ?> - <?= INSTITUTO ?></title>
    <link href="<?= url('assets/vendor/bootstrap/bootstrap.min.css') ?>" rel="stylesheet">
    <link href="<?= url('assets/css/app.css') ?>" rel="stylesheet">
    <style>
        .portada { background: linear-gradient(110deg, #164d76 0%, #3999b2 60%, #78b3c3 100%); color: #fff; }
        .portada h1 { font-weight: 800; letter-spacing: -.01em; }
        .acceso { transition: transform .15s, box-shadow .15s; }
        .acceso:hover { transform: translateY(-3px); box-shadow: 0 10px 24px rgba(16, 40, 64, .12); }
        .icono-acceso { width: 46px; height: 46px; border-radius: 12px; background: #e8f1f8; color: #164d76; display: flex; align-items: center; justify-content: center; }
        .carrera img { width: 100%; aspect-ratio: 1; object-fit: contain; background: #fff; }
        .periodo-chip { background: rgba(255, 255, 255, .16); border: 1px solid rgba(255, 255, 255, .3); border-radius: 999px; padding: 4px 14px; display: inline-block; }
    </style>
</head>
<body class="fondo-sistema">

<header class="barra-sistema">
    <div class="container d-flex align-items-center justify-content-between py-2">
        <a href="<?= url('index.php') ?>" class="d-flex align-items-center gap-2 text-decoration-none">
            <img src="<?= url('assets/img/logo2.png') ?>" alt="Logo ISTMS" class="logo-barra">
            <span class="fw-bold text-white lh-sm"><?= INSTITUTO ?></span>
        </a>
        <nav class="d-none d-md-flex gap-1">
            <a class="btn btn-sm btn-light" href="<?= url('postulante/login.php') ?>">Postulantes</a>
            <a class="btn btn-sm btn-outline-light" href="<?= url('estudiante/login.php') ?>">Estudiantes</a>
            <a class="btn btn-sm btn-outline-light" href="<?= url('admin/ingreso_admin.php') ?>">Administración</a>
        </nav>
    </div>
</header>

<section class="portada py-5">
    <div class="container py-lg-4">
        <div class="row align-items-center g-4">
            <div class="col-lg-7">
                <h1 class="display-5 mb-3">Inscripción y matriculación</h1>
                <p class="lead mb-4">
                    Realice en línea todo su trámite: inscripción, examen de admisión,
                    pre-matrícula, ficha socioeconómica y matrícula de los siguientes ciclos.
                </p>
                <?php if ($periodos): ?>
                    <div class="mb-1 small text-white-50 text-uppercase fw-semibold">Período académico abierto</div>
                    <?php foreach ($periodos as $p): ?>
                        <span class="periodo-chip me-2 mb-2">
                            <?= e($p['nombre_periac']) ?>
                            <?php if ($p['f_inicio']): ?>
                                · inicia el <?= e(fechaLarga($p['f_inicio'])) ?>
                            <?php endif; ?>
                        </span>
                    <?php endforeach; ?>
                <?php else: ?>
                    <span class="periodo-chip">Por el momento no hay períodos académicos abiertos</span>
                <?php endif; ?>
            </div>
            <div class="col-lg-5 text-center d-none d-lg-block">
                <img src="<?= url('assets/img/logo.png') ?>" alt="Escudo ISTMS" style="max-height: 230px">
            </div>
        </div>
    </div>
</section>

<main class="container py-5">
    <h2 class="h4 fw-bold text-istms mb-4">¿Qué desea hacer?</h2>
    <div class="row g-4">
        <?php foreach ($accesos as $a): ?>
            <div class="col-md-4">
                <div class="tarjeta acceso h-100 p-4 d-flex flex-column">
                    <div class="icono-acceso mb-3">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                             stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><?= $a['icono'] ?></svg>
                    </div>
                    <h3 class="h5 fw-bold"><?= e($a['titulo']) ?></h3>
                    <p class="text-secondary flex-grow-1"><?= e($a['texto']) ?></p>
                    <a class="btn <?= $a['clase'] ?> w-100" href="<?= url($a['ruta']) ?>"><?= e($a['boton']) ?></a>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <h2 class="h4 fw-bold text-istms mt-5 mb-4">Oferta académica</h2>
    <div class="row g-3 row-cols-2 row-cols-md-3 row-cols-lg-5">
        <?php foreach ($carreras as [$nombre, $img]): ?>
            <div class="col">
                <div class="tarjeta carrera p-2 h-100 text-center">
                    <img src="<?= url('assets/img/' . $img) ?>" alt="<?= e($nombre) ?>" loading="lazy">
                    <div class="fw-semibold small py-2"><?= e($nombre) ?></div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <div class="tarjeta p-4 mt-5">
        <h2 class="h5 fw-bold text-istms">Pasos para estudiantes nuevos</h2>
        <ol class="mb-0">
            <li>En <strong>Postulantes</strong>, pulse <strong>Registrarse</strong> e ingrese su cédula, nombres y apellidos.</li>
            <li>Ingrese con su número de cédula (usuario y contraseña) y realice su inscripción desde su panel.</li>
            <li>Secretaría verifica sus datos y registra la nota del examen de admisión.</li>
            <li>Si aprueba, elija el período, cargue sus documentos y llene la ficha socioeconómica (pre-matrícula).</li>
            <li>Cuando Secretaría aprueba la pre-matrícula, queda matriculado como estudiante.</li>
        </ol>
    </div>
</main>

<footer class="pie-sistema">
    <small><?= INSTITUTO ?> &copy; <?= date('Y') ?> · Cariamanga, Loja, Ecuador</small>
</footer>

<script src="<?= url('assets/vendor/bootstrap/bootstrap.bundle.min.js') ?>"></script>
</body>
</html>
