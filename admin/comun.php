<?php
declare(strict_types=1);

/**
 * BASE DEL PANEL ADMINISTRATIVO (ADMIN / SECRETARIA)
 */

require_once __DIR__ . '/../config/funciones.php';

iniciarSesion();

/** Roles del personal: el ADMINISTRADOR tiene todo; SECRETARIA, todo excepto «Sistema» */
const ROLES = ['ADMIN' => 'ADMINISTRADOR', 'SECRETARIA' => 'SECRETARIA'];

function puede(array $cuenta, string $seccion): bool
{
    return $cuenta['rol'] === 'ADMIN' || ($cuenta['rol'] === 'SECRETARIA' && $seccion !== 'sistema');
}

function exigirAdmin(?string $seccion = null): array
{
    $id = (int) ($_SESSION['admin_id'] ?? 0);
    $cuenta = null;
    if ($id > 0) {
        $q = conexion()->prepare("SELECT id_usuario, usuario, nombre, correo, rol FROM usuarios WHERE id_usuario = ? AND estado = 'ACTIVO'");
        $q->execute([$id]);
        $cuenta = $q->fetch() ?: null;
    }
    if (!$cuenta) {
        unset($_SESSION['admin_id']);
        redirigir(url('admin/ingreso_admin.php'));
    }
    if ($seccion !== null && !puede($cuenta, $seccion)) {
        http_response_code(403);
        exit('No tiene permisos para esta sección.');
    }
    return $cuenta;
}

function actorAdmin(array $cuenta): string
{
    return ($cuenta['rol'] === 'ADMIN' ? 'Administrador' : 'Secretaría') . ' (' . $cuenta['nombre'] . ')';
}

function contarPendientes(): array
{
    $pdo = conexion();
    return [
        'inscripciones' => (int) $pdo->query("SELECT COUNT(*) FROM inscripciones WHERE estado = 'REGISTRADA'")->fetchColumn(),
        'examen'        => (int) $pdo->query("SELECT COUNT(*) FROM inscripciones WHERE estado = 'PENDIENTE_EXAMEN'")->fetchColumn(),
        'prematriculas' => (int) $pdo->query("SELECT COUNT(*) FROM solicitud_matricula WHERE tipo = 'PREMATRICULA' AND estado = 'PENDIENTE_REVISION'")->fetchColumn(),
        'matriculas'    => (int) $pdo->query("SELECT COUNT(*) FROM solicitud_matricula WHERE tipo = 'MATRICULA' AND estado = 'PENDIENTE_REVISION'")->fetchColumn(),
    ];
}

function inicioAdmin(string $titulo, array $cuenta, string $activo): void
{
    $p = contarPendientes();
    $menu = [
        'Inicio' => [
            ['panel', 'panel.php', 'Resumen', 0],
        ],
        'Configuración' => [
            ['periodos', 'periodos.php', 'Períodos académicos', 0],
            ['oferta', 'oferta.php', 'Asignaturas por período', 0],
        ],
        'Admisión' => [
            ['inscripciones', 'inscripciones.php', 'Revisar inscripciones', $p['inscripciones']],
            ['examen', 'examen.php', 'Examen de admisión', $p['examen']],
            ['prematriculas', 'solicitudes.php?tipo=PREMATRICULA', 'Pre-matrículas', $p['prematriculas']],
        ],
        'Estudiantes que continúan' => [
            ['resultados', 'resultados.php', 'Resultado del ciclo', 0],
            ['matriculas', 'solicitudes.php?tipo=MATRICULA', 'Matrículas', $p['matriculas']],
        ],
    ];
    if (puede($cuenta, 'sistema')) {
        $menu['Sistema'] = [['usuarios', 'usuarios.php', 'Usuarios del sistema', 0]];
    }
    ?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($titulo) ?> | Administración <?= INSTITUTO_CORTO ?></title>
    <link href="<?= url('assets/vendor/bootstrap/bootstrap.min.css') ?>" rel="stylesheet">
    <link href="<?= url('assets/css/app.css') ?>" rel="stylesheet">
    <script src="<?= url('assets/js/app.js') ?>"></script>
</head>
<body>
<div class="admin-layout">
    <nav class="admin-menu no-print">
        <div class="marca">
            <img src="<?= url('assets/img/logo2.png') ?>" alt="">
            <div><div class="fw-bold text-white"><?= INSTITUTO_CORTO ?></div><small>Inscripción y matrícula</small></div>
        </div>
        <?php foreach ($menu as $grupo => $items): ?>
            <div class="grupo"><?= e($grupo) ?></div>
            <?php foreach ($items as [$clave, $ruta, $texto, $n]): ?>
                <a href="<?= e($ruta) ?>" class="<?= $clave === $activo ? 'activo' : '' ?> d-flex justify-content-between align-items-center">
                    <span><?= e($texto) ?></span>
                    <?php if ($n > 0): ?><span class="badge rounded-pill bg-warning text-dark"><?= $n ?></span><?php endif; ?>
                </a>
            <?php endforeach; ?>
        <?php endforeach; ?>
        <div class="grupo">Portal</div>
        <a href="<?= url('index.php') ?>" target="_blank">Ver página principal &nearr;</a>
    </nav>
    <div class="admin-contenido">
        <div class="admin-top no-print">
            <h1 class="h5 fw-bold mb-0"><?= e($titulo) ?></h1>
            <div class="d-flex align-items-center gap-3">
                <span class="small text-secondary"><?= e($cuenta['nombre']) ?> · <span class="badge bg-secondary"><?= e(ROLES[$cuenta['rol']] ?? $cuenta['rol']) ?></span></span>
                <form method="post" action="cerrar_sesion.php" class="m-0"><?= campoCsrf() ?>
                    <button class="btn btn-sm btn-outline-secondary">Salir</button></form>
            </div>
        </div>
        <div class="admin-cuerpo">
            <?= mostrarFlash() ?>
<?php
}

function finAdmin(): void
{
    ?>
        </div>
    </div>
</div>
<script src="<?= url('assets/vendor/bootstrap/bootstrap.bundle.min.js') ?>"></script>
</body>
</html>
<?php
}

/** Paginación simple: devuelve [offset, html de navegación] */
function paginar(int $total, int $porPagina = 25): array
{
    $pag = max(1, (int) ($_GET['pag'] ?? 1));
    $paginas = max(1, (int) ceil($total / $porPagina));
    $pag = min($pag, $paginas);
    $html = '';
    if ($paginas > 1) {
        $q = $_GET;
        $html = '<nav><ul class="pagination pagination-sm mb-0">';
        for ($i = 1; $i <= $paginas; $i++) {
            $q['pag'] = $i;
            $html .= '<li class="page-item' . ($i === $pag ? ' active' : '') . '"><a class="page-link" href="?' . e(http_build_query($q)) . '">' . $i . '</a></li>';
        }
        $html .= '</ul></nav>';
    }
    return [($pag - 1) * $porPagina, $html];
}
