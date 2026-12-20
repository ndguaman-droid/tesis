<?php
declare(strict_types=1);

/**
 * FUNCIONES COMUNES (sesión, seguridad, validaciones, archivos, catálogos)
 */

require_once __DIR__ . '/conexion.php';

/* =========================================================
   SESIÓN Y SEGURIDAD
========================================================= */

function iniciarSesion(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    // Búfer de salida: permite redirigir aunque la página ya haya empezado a dibujarse
    if (ob_get_level() === 0) {
        ob_start();
    }
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    session_name('ISTMS_SESION');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => url(''),
        'secure'   => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

/** Escapar texto para HTML */
function e($valor): string
{
    return htmlspecialchars((string) ($valor ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function csrf(): string
{
    iniciarSesion();
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function campoCsrf(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf()) . '">';
}

function validarCsrf(): void
{
    $t = $_POST['csrf_token'] ?? '';
    if (!is_string($t) || !hash_equals(csrf(), $t)) {
        http_response_code(403);
        exit('La sesión expiró o la solicitud no es válida. Regrese, recargue la página e inténtelo de nuevo.');
    }
}

/** Mensajes que sobreviven a una redirección */
function flash(string $tipo, string $mensaje): void
{
    iniciarSesion();
    $_SESSION['flash'][] = ['tipo' => $tipo, 'mensaje' => $mensaje];
}

function mostrarFlash(): string
{
    iniciarSesion();
    $html = '';
    foreach ($_SESSION['flash'] ?? [] as $f) {
        $html .= '<div class="alert alert-' . e($f['tipo']) . ' alert-dismissible fade show" role="alert">'
            . $f['mensaje']
            . '<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button></div>';
    }
    unset($_SESSION['flash']);
    return $html;
}

function redirigir(string $ruta): never
{
    header('Location: ' . $ruta);
    exit;
}

/** Freno de intentos de ingreso: 5 intentos cada 5 minutos por formulario */
function intentosAgotados(string $clave): bool
{
    $i = $_SESSION['intentos'][$clave] ?? ['n' => 0, 't' => time()];
    if (time() - $i['t'] > 300) {
        $i = ['n' => 0, 't' => time()];
    }
    $_SESSION['intentos'][$clave] = $i;
    return $i['n'] >= 5;
}

function sumarIntento(string $clave): void
{
    $_SESSION['intentos'][$clave]['n'] = ($_SESSION['intentos'][$clave]['n'] ?? 0) + 1;
}

/* =========================================================
   RUTAS
========================================================= */

/** URL absoluta dentro del sistema (detecta la carpeta, p. ej. /tesis2) */
function url(string $ruta = ''): string
{
    static $base = null;
    if ($base === null) {
        $raiz = str_replace('\\', '/', (string) realpath(dirname(__DIR__)));
        $doc  = str_replace('\\', '/', (string) realpath($_SERVER['DOCUMENT_ROOT'] ?? ''));
        if ($doc !== '' && stripos($raiz, $doc) === 0) {
            $base = substr($raiz, strlen($doc));
        } else {
            $base = '/tesis2';
        }
        $base = '/' . trim($base, '/');
        if ($base === '/') {
            $base = '';
        }
    }
    return $base . '/' . ltrim($ruta, '/');
}

/* =========================================================
   VALIDACIONES
========================================================= */

/** Cédula ecuatoriana: 10 dígitos, provincia 01-24 (o 30), dígito verificador módulo 10 */
function cedulaValida(string $c): bool
{
    if (!preg_match('/^\d{10}$/', $c)) {
        return false;
    }
    $prov = (int) substr($c, 0, 2);
    if (!(($prov >= 1 && $prov <= 24) || $prov === 30) || (int) $c[2] >= 6) {
        return false;
    }
    $suma = 0;
    for ($i = 0; $i < 9; $i++) {
        $d = (int) $c[$i];
        if ($i % 2 === 0) {
            $d *= 2;
            if ($d > 9) {
                $d -= 9;
            }
        }
        $suma += $d;
    }
    $verificador = (10 - ($suma % 10)) % 10;
    return $verificador === (int) $c[9];
}

/** Solo letras (con tildes y ñ) y espacios simples */
function soloLetras(string $t): bool
{
    return (bool) preg_match('/^[A-ZÁÉÍÓÚÜÑ]+( [A-ZÁÉÍÓÚÜÑ]+)*$/u', $t);
}

function soloNumeros(string $t, int $min, int $max): bool
{
    return (bool) preg_match('/^\d{' . $min . ',' . $max . '}$/', $t);
}

/** Mayúsculas y espacios simples */
function mayus(?string $t): string
{
    $t = preg_replace('/\s+/u', ' ', trim((string) $t));
    return mb_strtoupper((string) $t, 'UTF-8');
}

function limpiar(?string $t, int $max = 250): string
{
    $t = preg_replace('/\s+/u', ' ', trim((string) $t));
    return mb_substr((string) $t, 0, $max, 'UTF-8');
}

function fechaValida(string $f): bool
{
    $d = DateTime::createFromFormat('Y-m-d', $f);
    return $d !== false && $d->format('Y-m-d') === $f;
}

function fechaLarga(?string $f): string
{
    if (!$f) {
        return '—';
    }
    $meses = ['', 'enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'];
    $t = strtotime($f);
    return date('j', $t) . ' de ' . $meses[(int) date('n', $t)] . ' de ' . date('Y', $t);
}

function fechaHora(?string $f): string
{
    return $f ? date('d/m/Y H:i', strtotime($f)) : '—';
}

/* =========================================================
   LISTAS CON OPCIÓN «OTRO / OTRA / OTROS» (se escribe y se guarda el texto)
========================================================= */

const OPCIONES_OTRO = ['OTRO', 'OTRA', 'OTROS'];

/** Devuelve la opción «otro» de una lista, si la tiene */
function opcionOtro(array $opciones): ?string
{
    foreach ($opciones as $o) {
        if (in_array($o, OPCIONES_OTRO, true)) {
            return $o;
        }
    }
    return null;
}

/**
 * Valor final de una lista con «otro»: la opción elegida o, si eligió «otro», el texto escrito.
 * Si eligió «otro» y no escribió nada, agrega un error y devuelve la palabra «otro».
 */
function valorConOtro(string $elegido, string $texto, array $opciones, int $max, string $etiqueta, array &$errores): string
{
    $otro = opcionOtro($opciones);
    if ($elegido === '' || !in_array($elegido, $opciones, true)) {
        return '';
    }
    if ($elegido !== $otro) {
        return $elegido;
    }
    $t = mb_substr(mayus($texto), 0, $max);
    if ($t === '') {
        $errores[] = "{$etiqueta}: escriba la opción «" . mb_strtolower($otro) . "».";
        return $otro;
    }
    return $t;
}

/** HTML del campo para escribir la opción «otro» (se muestra al elegirla) */
function campoOtro(string $nombreSelect, array $opciones, string $valor, int $max, string $clase = 'form-control'): string
{
    $otro = opcionOtro($opciones);
    if ($otro === null) {
        return '';
    }
    $nombre = str_ends_with($nombreSelect, '[]') ? substr($nombreSelect, 0, -2) . '_otro[]' : $nombreSelect . '_otro';
    $texto = ($valor !== '' && !in_array($valor, $opciones, true)) ? $valor : '';
    return '<input type="text" class="' . e($clase) . ' mt-1 campo-otro' . ($texto === '' ? ' d-none' : '') . '" name="' . e($nombre)
        . '" maxlength="' . $max . '" data-mayus placeholder="Especifique (' . e(mb_strtolower($otro)) . ')" value="' . e($texto) . '">';
}

/** Opción que debe aparecer seleccionada (si el valor guardado es un texto propio, es «otro») */
function seleccionConOtro(string $valor, array $opciones): string
{
    if ($valor === '' || in_array($valor, $opciones, true)) {
        return $valor;
    }
    return opcionOtro($opciones) ?? $valor;
}

/* =========================================================
   ARCHIVOS SUBIDOS
========================================================= */

const MIME_PERMITIDOS = [
    'image/jpeg'      => 'jpg',
    'image/png'       => 'png',
    'application/pdf' => 'pdf',
];

/**
 * Guarda un archivo subido en uploads/<carpeta>/ con nombre aleatorio.
 * Devuelve ['ruta' => 'carpeta/archivo.ext', 'mime' => ..., 'nombre' => ..., 'tamano' => ...]
 * Lanza RuntimeException con un mensaje para el usuario si no es válido.
 */
function guardarArchivo(array $f, string $carpeta, array $mimes, int $max, string $etiqueta): array
{
    $err = (int) ($f['error'] ?? UPLOAD_ERR_NO_FILE);
    if ($err === UPLOAD_ERR_NO_FILE) {
        throw new RuntimeException("Adjunte el archivo: {$etiqueta}.");
    }
    if ($err === UPLOAD_ERR_INI_SIZE || $err === UPLOAD_ERR_FORM_SIZE) {
        throw new RuntimeException("{$etiqueta}: el archivo supera el tamaño permitido.");
    }
    if ($err !== UPLOAD_ERR_OK || !is_uploaded_file($f['tmp_name'])) {
        throw new RuntimeException("{$etiqueta}: no se pudo recibir el archivo. Inténtelo de nuevo.");
    }
    if ($f['size'] > $max) {
        throw new RuntimeException("{$etiqueta}: el archivo pesa más de " . round($max / 1048576) . ' MB.');
    }

    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']) ?: '';
    if (!in_array($mime, $mimes, true) || !isset(MIME_PERMITIDOS[$mime])) {
        $permitidos = strtoupper(implode(', ', array_map(fn($m) => MIME_PERMITIDOS[$m], $mimes)));
        throw new RuntimeException("{$etiqueta}: formato no permitido. Use {$permitidos}.");
    }
    if (str_starts_with($mime, 'image/') && @getimagesize($f['tmp_name']) === false) {
        throw new RuntimeException("{$etiqueta}: la imagen está dañada.");
    }

    $dir = DIR_UPLOADS . '/' . $carpeta;
    if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
        throw new RuntimeException('No se pudo preparar la carpeta de archivos en el servidor.');
    }
    $nombre = bin2hex(random_bytes(12)) . '.' . MIME_PERMITIDOS[$mime];
    if (!move_uploaded_file($f['tmp_name'], $dir . '/' . $nombre)) {
        throw new RuntimeException("{$etiqueta}: no se pudo guardar el archivo.");
    }

    return [
        'ruta'   => $carpeta . '/' . $nombre,
        'mime'   => $mime,
        'nombre' => mb_substr(basename((string) $f['name']), 0, 200),
        'tamano' => (int) $f['size'],
    ];
}

function borrarArchivo(?string $ruta): void
{
    if ($ruta && !str_contains($ruta, '..')) {
        $p = DIR_UPLOADS . '/' . $ruta;
        if (is_file($p)) {
            @unlink($p);
        }
    }
}

function archivoSubido(string $campo): bool
{
    return isset($_FILES[$campo]) && (int) $_FILES[$campo]['error'] !== UPLOAD_ERR_NO_FILE;
}

/* =========================================================
   CATÁLOGOS
========================================================= */

function paises(): array
{
    return conexion()->query('SELECT id_pais, nombre_pais FROM pais ORDER BY id_pais')->fetchAll(PDO::FETCH_KEY_PAIR);
}

function provincias(): array
{
    return conexion()->query('SELECT id_provincia, nombre FROM provincia WHERE id_provincia BETWEEN 1 AND 24 ORDER BY nombre')
        ->fetchAll(PDO::FETCH_KEY_PAIR);
}

/** [id_provincia => [[id, canton], ...]] */
function cantonesPorProvincia(): array
{
    $r = [];
    foreach (conexion()->query('SELECT id_canton, canton, id_provincia FROM cantones ORDER BY canton') as $c) {
        $r[(int) $c['id_provincia']][] = [(int) $c['id_canton'], $c['canton']];
    }
    return $r;
}

function especialidadesVigentes(): array
{
    return conexion()->query("SELECT id_especialidad, nombre, titulo_otorga FROM especialidad
                              WHERE UPPER(TRIM(vigente)) = 'SI' ORDER BY nombre")->fetchAll();
}

/** Períodos académicos abiertos (activos y que aún no terminan) */
function periodosAbiertos(): array
{
    return conexion()->query("SELECT * FROM periodo_academico
        WHERE activo = 'ACTIVO'
          AND (f_fin IS NULL OR f_fin >= CURDATE())
        ORDER BY orden DESC, id_periodoac DESC")->fetchAll();
}

/** Niveles (tabla periodo) en orden: [id_periodo => nombre] */
function niveles(): array
{
    return conexion()->query('SELECT id_periodo, nombre_periodo FROM periodo ORDER BY id_periodo')->fetchAll(PDO::FETCH_KEY_PAIR);
}

/** Siguiente nivel que tiene asignaturas en la malla de la carrera (o null si ya es el último) */
function nivelSiguiente(int $nivelActual, int $idEspecialidad): ?int
{
    $q = conexion()->prepare('SELECT MIN(id_periodo) FROM asignatura WHERE id_especialidad = ? AND id_periodo > ?');
    $q->execute([$idEspecialidad, $nivelActual]);
    $n = $q->fetchColumn();
    return $n ? (int) $n : null;
}

function configuracion(string $clave, string $defecto = ''): string
{
    $q = conexion()->prepare('SELECT valor FROM configuracion WHERE clave = ?');
    $q->execute([$clave]);
    $v = $q->fetchColumn();
    return $v === false ? $defecto : (string) $v;
}

function guardarConfiguracion(string $clave, string $valor): void
{
    conexion()->prepare('INSERT INTO configuracion (clave, valor) VALUES (?, ?) ON DUPLICATE KEY UPDATE valor = VALUES(valor)')
        ->execute([$clave, $valor]);
}

/** Programación del examen de admisión (la registra Secretaría) */
function examenAdmision(): array
{
    $fecha = configuracion('examen_fecha', '');
    $hora = configuracion('examen_hora', '');
    return [
        'fecha'      => fechaValida($fecha) ? $fecha : '',
        'hora'       => preg_match('/^\d{2}:\d{2}$/', $hora) ? $hora : '',
        'habilitado' => configuracion('examen_habilitado', 'NO') === 'SI',
        'url'        => configuracion('examen_url', EXAMEN_URL_DEFECTO),
    ];
}

/** «lunes, 12 de abril de 2027 a las 09:00» */
function fechaExamenTexto(array $ex): string
{
    if ($ex['fecha'] === '') {
        return '';
    }
    $dias = ['domingo', 'lunes', 'martes', 'miércoles', 'jueves', 'viernes', 'sábado'];
    return $dias[(int) date('w', strtotime($ex['fecha']))] . ', ' . fechaLarga($ex['fecha']) . ($ex['hora'] ? ' a las ' . $ex['hora'] : '');
}

/* =========================================================
   UTILIDADES DE PRESENTACIÓN
========================================================= */

function nombreCompleto(array $p): string
{
    return trim(preg_replace('/\s+/', ' ', ($p['nombre_1'] ?? '') . ' ' . ($p['nombre_2'] ?? '') . ' '
        . ($p['apellido_1'] ?? '') . ' ' . ($p['apellido_2'] ?? '')));
}

function insignia(string $estado, array $catalogo): string
{
    [$texto, $color] = $catalogo[$estado] ?? [$estado, 'secondary'];
    $txt = in_array($color, ['warning', 'info', 'light'], true) ? ' text-dark' : '';
    return '<span class="badge bg-' . e($color) . $txt . '">' . e($texto) . '</span>';
}

function dinero($v): string
{
    return '$ ' . number_format((float) $v, 2, '.', ',');
}

/** Registra un evento en el historial del trámite */
function bitacora(string $accion, string $actor, ?int $idInscripcion = null, ?int $idEstudiante = null,
                  ?int $idSolicitud = null, ?string $detalle = null): void
{
    conexion()->prepare('INSERT INTO bitacora_tramite (id_inscripcion, id_estudiante, id_solicitud, accion, detalle, actor)
                         VALUES (?, ?, ?, ?, ?, ?)')
        ->execute([$idInscripcion, $idEstudiante, $idSolicitud, $accion, $detalle, $actor]);
}

/* =========================================================
   PLANTILLA DE PÁGINAS PÚBLICAS (postulantes y estudiantes)
========================================================= */

function inicioPagina(string $titulo, string $zona = '', ?string $usuario = null, string $salir = ''): void
{
    ?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($titulo) ?> | <?= INSTITUTO_CORTO ?></title>
    <link href="<?= url('assets/vendor/bootstrap/bootstrap.min.css') ?>" rel="stylesheet">
    <link href="<?= url('assets/css/app.css') ?>" rel="stylesheet">
    <script src="<?= url('assets/js/app.js') ?>"></script>
</head>
<body class="fondo-sistema">
<header class="barra-sistema no-print">
    <div class="container d-flex align-items-center justify-content-between py-2 gap-3 flex-wrap">
        <a href="<?= url('index.php') ?>" class="d-flex align-items-center gap-2 text-decoration-none">
            <img src="<?= url('assets/img/logo2.png') ?>" alt="Logo ISTMS" class="logo-barra">
            <span class="d-none d-sm-inline">
                <span class="d-block fw-bold text-white lh-sm"><?= INSTITUTO ?></span>
                <?php if ($zona !== ''): ?><small class="text-white-50"><?= e($zona) ?></small><?php endif; ?>
            </span>
        </a>
        <?php if ($usuario !== null): ?>
            <div class="d-flex align-items-center gap-3">
                <span class="text-white small d-none d-md-inline"><?= e($usuario) ?></span>
                <form method="post" action="<?= e($salir) ?>" class="m-0">
                    <?= campoCsrf() ?>
                    <button class="btn btn-sm btn-light">Cerrar sesión</button>
                </form>
            </div>
        <?php endif; ?>
    </div>
</header>
<main class="container py-4">
<?= mostrarFlash() ?>
<?php
}

function finPagina(array $scripts = []): void
{
    ?>
</main>
<footer class="pie-sistema no-print">
    <small><?= INSTITUTO ?> &copy; <?= date('Y') ?></small>
</footer>
<script src="<?= url('assets/vendor/bootstrap/bootstrap.bundle.min.js') ?>"></script>
<?php foreach ($scripts as $s): ?>
<script src="<?= e($s) ?>"></script>
<?php endforeach; ?>
</body>
</html>
<?php
}
