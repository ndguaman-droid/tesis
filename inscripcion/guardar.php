<?php
declare(strict_types=1);

/**
 * GUARDA LA INSCRIPCIÓN Y CREA LA CUENTA DEL POSTULANTE
 * Usuario y contraseña = número de documento.
 * Al terminar redirige al ingreso de postulantes.
 */

require_once __DIR__ . '/../postulante/comun.php';

$cuenta = exigirCuenta();
if ($cuenta['id_inscripcion']) {
    redirigir(url('postulante/panel.php'));
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirigir('index.php');
}

// Si el archivo enviado supera post_max_size, PHP deja $_POST vacío
if (empty($_POST) && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
    $_SESSION['errores_inscripcion'] = ['Los archivos adjuntos son demasiado grandes. Reduzca su tamaño e inténtelo de nuevo.'];
    redirigir('index.php');
}

validarCsrf();

$pdo = conexion();
$errores = [];

$d = [
    // El documento es el de la cuenta: no se puede cambiar desde el formulario
    'tipo_documento'       => (string) $cuenta['tipo_documento'],
    'numero_documento'     => (string) $cuenta['numero_documento'],
    'nombre_1'             => mayus($_POST['nombre_1'] ?? ''),
    'nombre_2'             => mayus($_POST['nombre_2'] ?? ''),
    'apellido_1'           => mayus($_POST['apellido_1'] ?? ''),
    'apellido_2'           => mayus($_POST['apellido_2'] ?? ''),
    'genero'               => (string) ($_POST['genero'] ?? ''),
    'fecha_nacimento'      => (string) ($_POST['fecha_nacimento'] ?? ''),
    'id_pais'              => (int) ($_POST['id_pais'] ?? 0),
    'id_provincia'         => (int) ($_POST['id_provincia'] ?? 0),
    'id_canton'            => (int) ($_POST['id_canton'] ?? 0),
    'direccion'            => mb_substr(mayus($_POST['direccion'] ?? ''), 0, 250),
    'telefono_fijo'        => trim((string) ($_POST['telefono_fijo'] ?? '')),
    'telefono_celular'     => trim((string) ($_POST['telefono_celular'] ?? '')),
    'correo'               => mb_strtolower(trim((string) ($_POST['correo'] ?? ''))),
    'nombre_referencia'    => mayus($_POST['nombre_referencia'] ?? ''),
    'parentesco'           => (string) ($_POST['parentesco'] ?? ''),
    'telefono_referencia'  => trim((string) ($_POST['telefono_referencia'] ?? '')),
    'celular_referencia'   => trim((string) ($_POST['celular_referencia'] ?? '')),
    'referencia_direccion' => mb_substr(mayus($_POST['referencia_direccion'] ?? ''), 0, 64),
];

// ---------- Validaciones ----------
if (($_POST['confirmado'] ?? '') !== '1') {
    $errores[] = 'Revise la hoja de inscripción y confirme que sus datos son correctos antes de enviar.';
}
if (($_POST['acepta_datos'] ?? '') !== '1') {
    $errores[] = 'Debe aceptar que el Instituto emplee sus datos personales.';
}

if (!isset(TIPOS_DOC[$d['tipo_documento']])) {
    $errores[] = 'Seleccione el tipo de documento.';
} elseif ($d['tipo_documento'] === 'Cedula' && !cedulaValida($d['numero_documento'])) {
    $errores[] = 'El número de cédula no es válido (10 dígitos, solo números).';
} elseif ($d['tipo_documento'] === 'Pasaporte' && !preg_match('/^[A-Z0-9]{5,20}$/', $d['numero_documento'])) {
    $errores[] = 'El número de pasaporte debe tener entre 5 y 20 letras o números.';
}

foreach (['nombre_1' => 'primer nombre', 'apellido_1' => 'primer apellido', 'nombre_referencia' => 'nombre de la referencia'] as $c => $t) {
    if (!soloLetras($d[$c])) {
        $errores[] = "Escriba el {$t} solo con letras.";
    }
}
foreach (['nombre_2' => 'segundo nombre', 'apellido_2' => 'segundo apellido'] as $c => $t) {
    if ($d[$c] !== '' && !soloLetras($d[$c])) {
        $errores[] = "El {$t} solo puede contener letras.";
    }
}

if (!isset(GENEROS[$d['genero']])) {
    $errores[] = 'Seleccione el género.';
}

if (!fechaValida($d['fecha_nacimento'])) {
    $errores[] = 'Ingrese una fecha de nacimiento válida.';
} else {
    $edad = (new DateTime($d['fecha_nacimento']))->diff(new DateTime('today'))->y;
    if ($edad < 15 || $edad > 80) {
        $errores[] = 'La edad del aspirante debe estar entre 15 y 80 años.';
    }
}

if (!isset(paises()[$d['id_pais']])) {
    $errores[] = 'Seleccione el país.';
}
$esEcuador = $d['id_pais'] === 1;
if ($esEcuador) {
    $q = $pdo->prepare('SELECT 1 FROM cantones WHERE id_canton = ? AND id_provincia = ?');
    $q->execute([$d['id_canton'], $d['id_provincia']]);
    if (!isset(provincias()[$d['id_provincia']]) || !$q->fetchColumn()) {
        $errores[] = 'Seleccione la provincia y el cantón de residencia.';
    }
} else {
    $d['id_provincia'] = null;
    $d['id_canton'] = null;
}

if (mb_strlen($d['direccion']) < 5) {
    $errores[] = 'Escriba la dirección domiciliaria completa.';
}

$reCelular = $esEcuador ? '/^09\d{8}$/' : '/^\d{7,15}$/';
if (!preg_match($reCelular, $d['telefono_celular'])) {
    $errores[] = $esEcuador ? 'El celular debe tener 10 dígitos y empezar con 09.' : 'El celular debe tener solo números (7 a 15).';
}
if (!preg_match($reCelular, $d['celular_referencia'])) {
    $errores[] = 'El celular de la referencia no es válido (solo números).';
}
foreach (['telefono_fijo' => 'teléfono fijo', 'telefono_referencia' => 'teléfono de la referencia'] as $c => $t) {
    if ($d[$c] !== '' && !soloNumeros($d[$c], 7, 10)) {
        $errores[] = "El {$t} debe tener entre 7 y 10 dígitos.";
    }
}
if (!filter_var($d['correo'], FILTER_VALIDATE_EMAIL) || mb_strlen($d['correo']) > 64) {
    $errores[] = 'Escriba un correo electrónico válido.';
}
$d['parentesco'] = valorConOtro($d['parentesco'], (string) ($_POST['parentesco_otro'] ?? ''), PARENTESCOS, 50, 'Parentesco de la referencia', $errores);
if ($d['parentesco'] === '') {
    $errores[] = 'Seleccione el parentesco de la referencia.';
}

// ¿Ya inscrito o ya estudiante?
if (!$errores) {
    $q = $pdo->prepare('SELECT 1 FROM inscripciones WHERE numero_documento = ?');
    $q->execute([$d['numero_documento']]);
    if ($q->fetchColumn()) {
        flash('warning', 'Ya existe una inscripción con el documento <strong>' . e($d['numero_documento']) . '</strong>. Consulte en Secretaría.');
        redirigir(url('postulante/panel.php'));
    }
    $q = $pdo->prepare('SELECT 1 FROM estudiante WHERE numero_documento = ?');
    $q->execute([$d['numero_documento']]);
    if ($q->fetchColumn()) {
        flash('info', 'Usted ya es estudiante del Instituto. Ingrese por <strong>Estudiantes que continúan</strong> para matricularse.');
        redirigir(url('estudiante/login.php'));
    }
}

// ---------- Archivos ----------
$foto = $pago = null;
if (!$errores) {
    $carpeta = 'inscripciones/' . preg_replace('/[^A-Z0-9]/', '', $d['numero_documento']);
    try {
        $foto = guardarArchivo($_FILES['imagen'] ?? [], $carpeta, ['image/jpeg', 'image/png'], MAX_FOTO_BYTES, 'Fotografía');
        $pago = guardarArchivo($_FILES['comprobante_pago'] ?? [], $carpeta, ['application/pdf', 'image/jpeg', 'image/png'],
            MAX_DOCUMENTO_BYTES, 'Comprobante de pago');
    } catch (RuntimeException $ex) {
        $errores[] = $ex->getMessage();
        borrarArchivo($foto['ruta'] ?? null);
    }
}

if ($errores) {
    $_SESSION['errores_inscripcion'] = $errores;
    $_SESSION['old_inscripcion'] = array_map(fn($v) => $v ?? '', $d);
    redirigir('index.php');
}

// ---------- Guardar ----------
try {
    $pdo->beginTransaction();
    $sql = 'INSERT INTO inscripciones
        (nombre_1, nombre_2, apellido_1, apellido_2, genero, tipo_documento, numero_documento, clave, fecha_nacimento,
         id_pais, id_provincia, id_canton, direccion, telefono_fijo, telefono_celular, correo, correo_institucional,
         telefono_referencia, nombre_referencia, parentesco, referencia_direccion, celular_referencia,
         imagen, comprobante_pago, estado, acepta_datos, fecha_acepta)
        VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,\'\',?,?,?,?,?,?,?,\'REGISTRADA\',1,NOW())';
    $pdo->prepare($sql)->execute([
        $d['nombre_1'], $d['nombre_2'], $d['apellido_1'], $d['apellido_2'], $d['genero'], $d['tipo_documento'],
        $d['numero_documento'], $cuenta['clave'], $d['fecha_nacimento'],
        $d['id_pais'], $d['id_provincia'], $d['id_canton'], $d['direccion'], $d['telefono_fijo'], $d['telefono_celular'],
        $d['correo'], $d['telefono_referencia'], $d['nombre_referencia'], $d['parentesco'], $d['referencia_direccion'],
        $d['celular_referencia'], $foto['ruta'], $pago['ruta'],
    ]);
    $id = (int) $pdo->lastInsertId();
    $pdo->prepare('UPDATE cuenta_postulante SET id_inscripcion = ?, nombre_1 = ?, nombre_2 = ?, apellido_1 = ?, apellido_2 = ? WHERE id_cuenta = ?')
        ->execute([$id, $d['nombre_1'], $d['nombre_2'], $d['apellido_1'], $d['apellido_2'], $cuenta['id_cuenta']]);
    $pdo->prepare('INSERT INTO bitacora_tramite (id_inscripcion, accion, detalle, actor, fecha) VALUES (?, ?, ?, ?, ?)')
        ->execute([$id, 'Cuenta de postulante registrada', 'Usuario: ' . $d['numero_documento'], 'Postulante', $cuenta['fecha_registro']]);
    bitacora('Inscripción enviada', 'Postulante', $id, null, null, 'Aceptó el uso de datos personales y confirmó la hoja de inscripción.');
    $pdo->commit();
} catch (PDOException $ex) {
    $pdo->rollBack();
    borrarArchivo($foto['ruta']);
    borrarArchivo($pago['ruta']);
    error_log('[Inscripción] ' . $ex->getMessage());
    if ((int) ($ex->errorInfo[1] ?? 0) === 1062) {
        flash('warning', 'Ya existe una inscripción con ese documento. Consulte en Secretaría.');
        redirigir(url('postulante/panel.php'));
    }
    $_SESSION['errores_inscripcion'] = ['No se pudo guardar la inscripción. Inténtelo nuevamente.'];
    $_SESSION['old_inscripcion'] = array_map(fn($v) => $v ?? '', $d);
    redirigir('index.php');
}

$_SESSION['postulante_id'] = $id;
flash('success', '<strong>¡Inscripción enviada!</strong> Secretaría revisará sus datos y documentos. Siga el avance de su trámite en este panel.');
redirigir(url('postulante/panel.php'));
