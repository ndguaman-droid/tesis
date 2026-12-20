<?php
declare(strict_types=1);

/**
 * FICHA SOCIOECONÓMICA (formato institucional ISTMS)
 * La usan el panel de postulantes (pre-matrícula) y el de estudiantes (matrícula).
 * Dueño de la ficha: ['id_inscripcion', N] o ['id_estudiante', N].
 */

require_once __DIR__ . '/../config/funciones.php';

const FICHA_OPC = [
    'estado_civil'        => ['SOLTERO/A', 'CASADO/A', 'UNIÓN DE HECHO', 'DIVORCIADO/A', 'VIUDO/A'],
    'tipo_sangre'         => ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-', 'NO SABE'],
    'operadora'           => ['CLARO', 'MOVISTAR', 'CNT', 'TUENTI', 'OTRA'],
    'tipo_colegio'        => ['FISCAL', 'FISCOMISIONAL', 'PARTICULAR', 'MUNICIPAL'],
    'vivienda_es'         => ['PROPIA', 'ARRENDADA', 'PRESTADA', 'ANTICRESIS', 'DE FAMILIARES'],
    'tipo_vivienda'       => ['CASA', 'DEPARTAMENTO', 'CUARTO', 'MEDIAGUA', 'OTRO'],
    'estructura_vivienda' => ['LADRILLO', 'BLOQUE', 'HORMIGÓN', 'MADERA', 'ADOBE', 'MIXTA', 'OTRO'],
    'zona'                => ['URBANA', 'RURAL'],
    'piso_vivienda'       => ['CEMENTO', 'CERÁMICA / BALDOSA', 'MADERA', 'TIERRA', 'OTRO'],
    'cubre_gastos'        => ['MEDIOS PROPIOS', 'PADRES', 'CÓNYUGE', 'FAMILIARES', 'BECA', 'OTROS'],
    'tipo_discapacidad'   => ['FÍSICA', 'VISUAL', 'AUDITIVA', 'INTELECTUAL', 'PSICOSOCIAL', 'DEL LENGUAJE', 'MÚLTIPLE'],
    'fam_parentesco'      => ['ESTUDIANTE', 'PADRE', 'MADRE', 'CÓNYUGE', 'CONVIVIENTE', 'HIJO/A', 'HERMANO/A', 'ABUELO/A', 'TÍO/A', 'OTRO'],
    'fam_instruccion'     => ['NINGUNO', 'JARDÍN DE INFANTES', 'EDUCACIÓN BÁSICA', 'BACHILLERATO', 'SUPERIOR NO UNIVERSITARIA',
                              'SUPERIOR UNIVERSITARIA', 'POSGRADO'],
    'fam_ocupacion'       => ['ESTUDIA', 'TRABAJA', 'ESTUDIA Y TRABAJA', 'NINGUNA'],
];

const FICHA_GASTOS = [
    'gasto_vivienda'     => 'Vivienda (arriendo o préstamo)',
    'gasto_alimentacion' => 'Alimentación',
    'gasto_educacion'    => 'Educación (de los familiares)',
    'gasto_movilidad'    => 'Movilidad',
    'gasto_salud'        => 'Salud',
    'gasto_vestimenta'   => 'Vestimenta',
    'gasto_servicios'    => 'Pago de servicios',
    'gasto_otros'        => 'Otros gastos',
];

const FICHA_SERVICIOS = [
    'serv_agua' => 'Agua potable', 'serv_alcantarillado' => 'Alcantarillado', 'serv_luz' => 'Energía eléctrica',
    'serv_telefono' => 'Teléfono fijo', 'serv_internet' => 'Internet', 'serv_cable' => 'Cable',
];

function fichaObtener(string $campo, int $id): ?array
{
    if (!in_array($campo, ['id_inscripcion', 'id_estudiante'], true)) {
        throw new InvalidArgumentException('Campo de ficha no válido');
    }
    $q = conexion()->prepare("SELECT * FROM ficha_socioeconomica WHERE {$campo} = ? LIMIT 1");
    $q->execute([$id]);
    $f = $q->fetch();
    if (!$f) {
        return null;
    }
    $q = conexion()->prepare('SELECT * FROM ficha_familiar WHERE id_ficha = ? ORDER BY id_familiar');
    $q->execute([$f['id_ficha']]);
    $f['familiares'] = $q->fetchAll();
    return $f;
}

/** ¿La ficha existe y fue actualizada dentro de la vigencia? */
function fichaVigente(?array $f): bool
{
    if (!$f || !$f['fecha_actualizacion']) {
        return false;
    }
    return strtotime($f['fecha_actualizacion']) >= strtotime('-' . FICHA_VIGENCIA_DIAS . ' days');
}

/* ---------------------------------------------------------
   GUARDAR
--------------------------------------------------------- */
function fichaGuardar(string $campo, int $id, string $actor): array
{
    $pdo = conexion();
    $actual = fichaObtener($campo, $id);
    $errores = [];
    $P = $_POST;

    $txt = fn(string $k, int $max = 150) => mayus(mb_substr((string) ($P[$k] ?? ''), 0, $max));
    $sino = fn(string $k) => ($P[$k] ?? '') === 'SI' ? 'SI' : 'NO';
    $etiquetasOtro = ['operadora' => 'Operadora', 'tipo_vivienda' => 'Tipo de vivienda', 'estructura_vivienda' => 'Estructura de la vivienda',
                      'piso_vivienda' => 'Piso de la vivienda'];
    $opc = function (string $k) use ($P, &$errores, $etiquetasOtro) {
        $v = (string) ($P[$k] ?? '');
        if (isset($etiquetasOtro[$k])) {
            return valorConOtro($v, (string) ($P[$k . '_otro'] ?? ''), FICHA_OPC[$k], 30, $etiquetasOtro[$k], $errores);
        }
        return in_array($v, FICHA_OPC[$k], true) ? $v : '';
    };
    $num = function (string $k, string $etiqueta) use ($P, &$errores): float {
        $v = str_replace(',', '.', trim((string) ($P[$k] ?? '0')));
        if ($v === '') {
            $v = '0';
        }
        if (!is_numeric($v) || (float) $v < 0 || (float) $v > 99999999) {
            $errores[] = "{$etiqueta}: escriba un valor numérico válido.";
            return 0.0;
        }
        return round((float) $v, 2);
    };
    $tel = function (string $k, string $etiqueta, bool $req = false) use ($P, &$errores): string {
        $v = trim((string) ($P[$k] ?? ''));
        if ($v === '' && !$req) {
            return '';
        }
        if (!preg_match('/^\d{7,10}$/', $v)) {
            $errores[] = "{$etiqueta}: solo números (7 a 10 dígitos).";
        }
        return mb_substr($v, 0, 10);
    };

    $d = [
        'lugar_nacimiento'      => $txt('lugar_nacimiento', 100),
        'estado_civil'          => $opc('estado_civil'),
        'tipo_sangre'           => $opc('tipo_sangre'),
        'operadora'             => $opc('operadora'),
        'emergencia_nombre'     => $txt('emergencia_nombre'),
        'emergencia_parentesco' => valorConOtro((string) ($P['emergencia_parentesco'] ?? ''), (string) ($P['emergencia_parentesco_otro'] ?? ''),
            PARENTESCOS, 50, 'Parentesco del contacto de emergencia', $errores),
        'emergencia_celular'    => $tel('emergencia_celular', 'Celular de emergencia', true),
        'emergencia_direccion'  => $txt('emergencia_direccion', 250),
        'emergencia_trabajo'    => $txt('emergencia_trabajo'),
        'emergencia_telefono'   => $tel('emergencia_telefono', 'Teléfono del trabajo (emergencia)'),
        'tipo_colegio'          => $opc('tipo_colegio'),
        'nombre_colegio'        => $txt('nombre_colegio', 200),
        'estudia_otra_carrera'  => $sino('estudia_otra_carrera'),
        'institucion_otra'      => $txt('institucion_otra', 200),
        'direccion_vive'        => $txt('direccion_vive', 250),
        'barrio_sector'         => $txt('barrio_sector'),
        'referencia_ubicacion'  => $txt('referencia_ubicacion', 250),
        'calle_principal'       => $txt('calle_principal'),
        'calle_secundaria'      => $txt('calle_secundaria'),
        'direccion_otro_formato'=> $txt('direccion_otro_formato', 250),
        'procede_otra_ciudad'   => $sino('procede_otra_ciudad'),
        'origen_id_provincia'   => null,
        'origen_id_canton'      => null,
        'origen_parroquia'      => '',
        'origen_direccion'      => '',
        'origen_telefono'       => '',
        'cabeza_familia'        => $sino('cabeza_familia'),
        'depende_economicamente'=> $sino('depende_economicamente'),
        'problema_salud'        => $sino('problema_salud'),
        'enfermedad'            => '',
        'parentesco_enfermo'    => '',
        'recibe_bono'           => $sino('recibe_bono'),
        'bono_detalle'          => '',
        'discapacidad'          => $sino('discapacidad'),
        'tipo_discapacidad'     => '',
        'porcentaje_discapacidad' => null,
        'carnet_conadis'        => 'NO',
        'numero_conadis'        => '',
        'vivienda_es'           => $opc('vivienda_es'),
        'tipo_vivienda'         => $opc('tipo_vivienda'),
        'estructura_vivienda'   => $opc('estructura_vivienda'),
        'num_pisos'             => null,
        'num_habitaciones'      => null,
        'zona'                  => $opc('zona'),
        'piso_vivienda'         => $opc('piso_vivienda'),
        'cubre_gastos'          => $opc('cubre_gastos'),
        'cubre_gastos_detalle'  => $txt('cubre_gastos_detalle'),
        'posee_propiedades'     => $sino('posee_propiedades'),
        'propiedades_detalle'   => '',
        'vehiculo_anio'         => '',
        'vehiculo_modelo'       => $txt('vehiculo_modelo', 80),
        'vehiculo_uso'          => $txt('vehiculo_uso', 80),
        'ingresos_familiares'   => $num('ingresos_familiares', 'Ingresos del grupo familiar'),
    ];
    foreach (FICHA_SERVICIOS as $k => $t) {
        $d[$k] = $sino($k);
    }
    $total = 0.0;
    foreach (FICHA_GASTOS as $k => $t) {
        $d[$k] = $num($k, $t);
        $total += $d[$k];
    }
    $d['total_egresos'] = round($total, 2);

    // Obligatorios
    $obligatorios = [
        'lugar_nacimiento' => 'Lugar de nacimiento', 'estado_civil' => 'Estado civil', 'tipo_sangre' => 'Tipo de sangre',
        'operadora' => 'Operadora del celular', 'emergencia_nombre' => 'Contacto de emergencia',
        'emergencia_parentesco' => 'Parentesco del contacto de emergencia', 'tipo_colegio' => 'Tipo de colegio',
        'nombre_colegio' => 'Nombre del colegio de procedencia', 'direccion_vive' => 'Dirección donde vive',
        'barrio_sector' => 'Barrio o sector', 'calle_principal' => 'Calle principal', 'vivienda_es' => 'Su vivienda es',
        'tipo_vivienda' => 'Tipo de vivienda', 'estructura_vivienda' => 'Estructura de la vivienda', 'zona' => 'Zona',
        'piso_vivienda' => 'Piso de la vivienda', 'cubre_gastos' => 'Quién cubre los gastos',
    ];
    foreach ($obligatorios as $k => $t) {
        if ($d[$k] === '') {
            $errores[] = "Complete: {$t}.";
        }
    }
    if ($d['emergencia_nombre'] !== '' && !soloLetras($d['emergencia_nombre'])) {
        $errores[] = 'El nombre del contacto de emergencia solo puede tener letras.';
    }
    if ($d['estudia_otra_carrera'] === 'SI') {
        if ($d['institucion_otra'] === '') {
            $errores[] = 'Indique la institución donde estudia la otra carrera.';
        }
    } else {
        $d['institucion_otra'] = '';
    }

    foreach (['num_pisos' => 'Número de pisos', 'num_habitaciones' => 'Número de habitaciones'] as $k => $t) {
        $v = trim((string) ($P[$k] ?? ''));
        if (!preg_match('/^\d{1,2}$/', $v) || (int) $v < 1) {
            $errores[] = "{$t}: escriba un número (1 a 99).";
        } else {
            $d[$k] = (int) $v;
        }
    }

    if ($d['procede_otra_ciudad'] === 'SI') {
        $prov = (int) ($P['origen_id_provincia'] ?? 0);
        $can = (int) ($P['origen_id_canton'] ?? 0);
        $q = $pdo->prepare('SELECT 1 FROM cantones WHERE id_canton = ? AND id_provincia = ?');
        $q->execute([$can, $prov]);
        if (!$q->fetchColumn()) {
            $errores[] = 'Seleccione la provincia y el cantón de origen.';
        } else {
            $d['origen_id_provincia'] = $prov;
            $d['origen_id_canton'] = $can;
        }
        $d['origen_parroquia'] = $txt('origen_parroquia', 100);
        $d['origen_direccion'] = $txt('origen_direccion', 250);
        $d['origen_telefono']  = $tel('origen_telefono', 'Teléfono del domicilio de origen');
        if ($d['origen_direccion'] === '') {
            $errores[] = 'Escriba la dirección de su vivienda de origen.';
        }
    }

    if ($d['problema_salud'] === 'SI') {
        $d['enfermedad'] = $txt('enfermedad', 250);
        $d['parentesco_enfermo'] = $txt('parentesco_enfermo', 100);
        if ($d['enfermedad'] === '' || $d['parentesco_enfermo'] === '') {
            $errores[] = 'Especifique la enfermedad y el parentesco de quien la padece.';
        }
    }
    if ($d['recibe_bono'] === 'SI') {
        $d['bono_detalle'] = $txt('bono_detalle');
        if ($d['bono_detalle'] === '') {
            $errores[] = 'Especifique qué bono recibe la familia.';
        }
    }

    $archivoConadis = $actual['archivo_conadis'] ?? null;
    $nuevoConadis = null;
    if ($d['discapacidad'] === 'SI') {
        $d['tipo_discapacidad'] = $opc('tipo_discapacidad');
        if ($d['tipo_discapacidad'] === '') {
            $errores[] = 'Seleccione el tipo de discapacidad.';
        }
        $pc = trim((string) ($P['porcentaje_discapacidad'] ?? ''));
        if ($pc !== '') {
            if (!preg_match('/^\d{1,3}$/', $pc) || (int) $pc > 100) {
                $errores[] = 'Porcentaje de discapacidad: número de 0 a 100.';
            } else {
                $d['porcentaje_discapacidad'] = (int) $pc;
            }
        }
        $d['carnet_conadis'] = $sino('carnet_conadis');
        if ($d['carnet_conadis'] === 'SI') {
            $d['numero_conadis'] = mb_substr(preg_replace('/[^0-9A-Za-z.\-]/', '', (string) ($P['numero_conadis'] ?? '')), 0, 30);
            if ($d['numero_conadis'] === '') {
                $errores[] = 'Escriba el número del carnet CONADIS.';
            }
            if (archivoSubido('archivo_conadis') && !$errores) {
                try {
                    $nuevoConadis = guardarArchivo($_FILES['archivo_conadis'], 'fichas', ['application/pdf', 'image/jpeg', 'image/png'],
                        MAX_DOCUMENTO_BYTES, 'Copia del carnet CONADIS')['ruta'];
                } catch (RuntimeException $ex) {
                    $errores[] = $ex->getMessage();
                }
            } elseif (!$archivoConadis) {
                $errores[] = 'Adjunte la copia a color del carnet CONADIS.';
            }
        }
    }

    if ($d['posee_propiedades'] === 'SI') {
        $d['propiedades_detalle'] = $txt('propiedades_detalle', 250);
        if ($d['propiedades_detalle'] === '') {
            $errores[] = 'Describa las otras propiedades que posee.';
        }
    }
    if ($d['cubre_gastos'] === 'OTROS' && $d['cubre_gastos_detalle'] === '') {
        $errores[] = '¿Quién cubre los gastos?: especifique quién (eligió «OTROS»).';
    }

    // Vehículo: solo si respondió que tiene
    $d['tiene_vehiculo'] = $sino('tiene_vehiculo');
    if ($d['tiene_vehiculo'] === 'NO') {
        $d['vehiculo_modelo'] = '';
        $d['vehiculo_uso'] = '';
    } elseif ($d['vehiculo_modelo'] === '' || $d['vehiculo_uso'] === '') {
        $errores[] = 'Vehículo: escriba el modelo y el uso (respondió que tiene vehículo).';
    }
    $anio = trim((string) ($P['vehiculo_anio'] ?? ''));
    if ($d['tiene_vehiculo'] === 'SI' && $anio === '') {
        $errores[] = 'Vehículo: escriba el año de fabricación.';
    }
    if ($d['tiene_vehiculo'] === 'SI' && $anio !== '') {
        if (!preg_match('/^\d{4}$/', $anio) || (int) $anio < 1950 || (int) $anio > (int) date('Y') + 1) {
            $errores[] = 'Año de fabricación del vehículo no válido.';
        } else {
            $d['vehiculo_anio'] = $anio;
        }
    }

    // Grupo familiar
    $familia = [];
    $nombres = (array) ($P['fam_nombres'] ?? []);
    foreach ($nombres as $i => $n) {
        $n = mayus(mb_substr((string) $n, 0, 150));
        if ($n === '') {
            continue;
        }
        $edad = trim((string) ($P['fam_edad'][$i] ?? ''));
        $fila = [
            'nombres'           => $n,
            'edad'              => preg_match('/^\d{1,3}$/', $edad) && (int) $edad <= 120 ? (int) $edad : -1,
            'estado_civil'      => in_array($P['fam_estado_civil'][$i] ?? '', FICHA_OPC['estado_civil'], true) ? $P['fam_estado_civil'][$i] : '',
            'parentesco'        => valorConOtro((string) ($P['fam_parentesco'][$i] ?? ''), (string) ($P['fam_parentesco_otro'][$i] ?? ''),
                FICHA_OPC['fam_parentesco'], 50, "Parentesco de «{$n}»", $errores),
            'nivel_instruccion' => in_array($P['fam_instruccion'][$i] ?? '', FICHA_OPC['fam_instruccion'], true) ? $P['fam_instruccion'][$i] : '',
            'ocupacion'         => in_array($P['fam_ocupacion'][$i] ?? '', FICHA_OPC['fam_ocupacion'], true) ? $P['fam_ocupacion'][$i] : '',
        ];
        if (!soloLetras($n) || $fila['edad'] < 0 || in_array('', [$fila['estado_civil'], $fila['parentesco'], $fila['nivel_instruccion'], $fila['ocupacion']], true)) {
            $errores[] = "Grupo familiar: complete todos los datos de «{$n}» (nombre solo con letras y edad en números).";
        }
        $familia[] = $fila;
    }
    if (!$familia) {
        $errores[] = 'Registre la composición familiar (inclúyase usted).';
    }

    if ($errores) {
        if ($nuevoConadis) {
            borrarArchivo($nuevoConadis);
        }
        return array_values(array_unique($errores));
    }

    if ($d['carnet_conadis'] !== 'SI') {
        $d['archivo_conadis'] = null;
    } else {
        $d['archivo_conadis'] = $nuevoConadis ?? $archivoConadis;
    }

    try {
        $pdo->beginTransaction();
        if ($actual) {
            $sets = implode(', ', array_map(fn($k) => "`{$k}` = ?", array_keys($d)));
            $pdo->prepare("UPDATE ficha_socioeconomica SET {$sets}, fecha_actualizacion = NOW() WHERE id_ficha = ?")
                ->execute([...array_values($d), $actual['id_ficha']]);
            $idFicha = (int) $actual['id_ficha'];
            $pdo->prepare('DELETE FROM ficha_familiar WHERE id_ficha = ?')->execute([$idFicha]);
        } else {
            $d[$campo] = $id;
            $cols = '`' . implode('`, `', array_keys($d)) . '`';
            $marcas = implode(', ', array_fill(0, count($d), '?'));
            $pdo->prepare("INSERT INTO ficha_socioeconomica ({$cols}, fecha_actualizacion) VALUES ({$marcas}, NOW())")
                ->execute(array_values($d));
            $idFicha = (int) $pdo->lastInsertId();
        }
        $ins = $pdo->prepare('INSERT INTO ficha_familiar (id_ficha, nombres, edad, estado_civil, parentesco, nivel_instruccion, ocupacion)
                              VALUES (?, ?, ?, ?, ?, ?, ?)');
        foreach ($familia as $f) {
            $ins->execute([$idFicha, $f['nombres'], $f['edad'], $f['estado_civil'], $f['parentesco'], $f['nivel_instruccion'], $f['ocupacion']]);
        }
        $pdo->commit();
    } catch (PDOException $ex) {
        $pdo->rollBack();
        if ($nuevoConadis) {
            borrarArchivo($nuevoConadis);
        }
        error_log('[Ficha] ' . $ex->getMessage());
        return ['No se pudo guardar la ficha. Inténtelo nuevamente.'];
    }

    if ($nuevoConadis && $archivoConadis && $archivoConadis !== $nuevoConadis) {
        borrarArchivo($archivoConadis);
    }
    bitacora($actual ? 'Ficha socioeconómica actualizada' : 'Ficha socioeconómica registrada', $actor,
        $campo === 'id_inscripcion' ? $id : null, $campo === 'id_estudiante' ? $id : null);
    return [];
}

/* ---------------------------------------------------------
   FORMULARIO
--------------------------------------------------------- */

function fichaSelect(string $nombre, array $opciones, $valor, bool $req = true, string $extra = '', bool $conOtro = true, int $maxOtro = 30): string
{
    $valor = (string) ($valor ?? '');
    $otro = $conOtro ? opcionOtro($opciones) : null;
    $sel = $otro ? seleccionConOtro($valor, $opciones) : $valor;
    $h = '<select class="form-select" name="' . e($nombre) . '" id="' . e($nombre) . '"' . ($req ? ' required' : '')
        . ($otro ? ' data-con-otro="' . e($otro) . '"' : '') . " {$extra}>";
    $h .= '<option value="">Seleccione</option>';
    foreach ($opciones as $o) {
        $h .= '<option value="' . e($o) . '"' . ($sel === (string) $o ? ' selected' : '') . '>' . e($o) . '</option>';
    }
    $h .= '</select>';
    if ($otro) {
        $h .= campoOtro($nombre, $opciones, $valor, $maxOtro, str_ends_with($nombre, '[]') ? 'form-control form-control-sm' : 'form-control');
    }
    return $h;
}

function fichaSiNo(string $nombre, $valor): string
{
    $valor = $valor ?: 'NO';
    $h = '<div class="btn-group" role="group">';
    foreach (['SI' => 'Sí', 'NO' => 'No'] as $v => $t) {
        $id = $nombre . '_' . $v;
        $h .= '<input type="radio" class="btn-check" name="' . e($nombre) . '" id="' . e($id) . '" value="' . $v . '"'
            . ($valor === $v ? ' checked' : '') . '>'
            . '<label class="btn btn-outline-primary btn-sm px-3" for="' . e($id) . '">' . $t . '</label>';
    }
    return $h . '</div>';
}

/**
 * $f       ficha actual (o valores enviados), puede ser null
 * $persona datos personales del postulante/estudiante (solo lectura)
 */
function fichaFormulario(?array $f, array $persona, string $accion, string $volver): void
{
    $f = $f ?? [];
    $v = fn(string $k, $def = '') => e($f[$k] ?? $def);
    $familia = $f['familiares'] ?? [];
    if (!$familia) {
        $familia = [['nombres' => $persona['nombre'], 'edad' => $persona['edad'], 'estado_civil' => '', 'parentesco' => 'ESTUDIANTE',
                     'nivel_instruccion' => 'BACHILLERATO', 'ocupacion' => 'ESTUDIA']];
    }
    $provincias = provincias();
    ?>
<form method="post" action="<?= e($accion) ?>" enctype="multipart/form-data" id="formFicha" novalidate>
    <?= campoCsrf() ?>

    <h2 class="seccion-form">1. Datos personales</h2>
    <div class="row g-3">
        <div class="col-md-6"><label class="form-label">Nombres y apellidos</label>
            <input class="form-control" value="<?= e($persona['nombre']) ?>" disabled></div>
        <div class="col-md-3"><label class="form-label">Cédula / documento</label>
            <input class="form-control" value="<?= e($persona['documento']) ?>" disabled></div>
        <div class="col-md-3"><label class="form-label">Fecha de nacimiento</label>
            <input class="form-control" value="<?= e($persona['nacimiento']) ?>" disabled></div>
        <div class="col-md-4"><label class="form-label requerido" for="lugar_nacimiento">Lugar de nacimiento</label>
            <input class="form-control" name="lugar_nacimiento" id="lugar_nacimiento" maxlength="100" data-mayus required value="<?= $v('lugar_nacimiento') ?>"></div>
        <div class="col-md-4"><label class="form-label requerido" for="estado_civil">Estado civil</label>
            <?= fichaSelect('estado_civil', FICHA_OPC['estado_civil'], $f['estado_civil'] ?? '') ?></div>
        <div class="col-md-4"><label class="form-label requerido" for="tipo_sangre">Tipo de sangre</label>
            <?= fichaSelect('tipo_sangre', FICHA_OPC['tipo_sangre'], $f['tipo_sangre'] ?? '') ?></div>
        <div class="col-md-4"><label class="form-label">Teléfono celular</label>
            <input class="form-control" value="<?= e($persona['celular']) ?>" disabled></div>
        <div class="col-md-4"><label class="form-label requerido" for="operadora">Operadora</label>
            <?= fichaSelect('operadora', FICHA_OPC['operadora'], $f['operadora'] ?? '') ?></div>
        <div class="col-md-4"><label class="form-label">Correo electrónico</label>
            <input class="form-control" value="<?= e($persona['correo']) ?>" disabled></div>
    </div>
    <p class="small text-secondary mt-2 mb-0">Los datos en gris vienen de su inscripción; si alguno está mal, comuníquelo a Secretaría.</p>

    <h3 class="h6 fw-bold mt-4">En caso de emergencia comunicarse con:</h3>
    <div class="row g-3">
        <div class="col-md-6"><label class="form-label requerido" for="emergencia_nombre">Nombres y apellidos</label>
            <input class="form-control" name="emergencia_nombre" id="emergencia_nombre" maxlength="150" data-solo="letras" required value="<?= $v('emergencia_nombre') ?>"></div>
        <div class="col-md-3"><label class="form-label requerido" for="emergencia_parentesco">Parentesco</label>
            <?= fichaSelect('emergencia_parentesco', PARENTESCOS, $f['emergencia_parentesco'] ?? '', true, '', true, 50) ?></div>
        <div class="col-md-3"><label class="form-label requerido" for="emergencia_celular">Celular</label>
            <input class="form-control" name="emergencia_celular" id="emergencia_celular" maxlength="10" inputmode="numeric" data-solo="numeros" required value="<?= $v('emergencia_celular') ?>"></div>
        <div class="col-md-6"><label class="form-label" for="emergencia_direccion">Dirección</label>
            <input class="form-control" name="emergencia_direccion" id="emergencia_direccion" maxlength="250" data-mayus value="<?= $v('emergencia_direccion') ?>"></div>
        <div class="col-md-3"><label class="form-label" for="emergencia_trabajo">Lugar de trabajo</label>
            <input class="form-control" name="emergencia_trabajo" id="emergencia_trabajo" maxlength="150" data-mayus value="<?= $v('emergencia_trabajo') ?>"></div>
        <div class="col-md-3"><label class="form-label" for="emergencia_telefono">Teléfono del trabajo</label>
            <input class="form-control" name="emergencia_telefono" id="emergencia_telefono" maxlength="10" inputmode="numeric" data-solo="numeros" value="<?= $v('emergencia_telefono') ?>"></div>
    </div>

    <h2 class="seccion-form">2. Datos académicos</h2>
    <div class="row g-3">
        <div class="col-md-6"><label class="form-label">Carrera profesional</label>
            <input class="form-control" value="<?= e($persona['carrera']) ?>" disabled></div>
        <div class="col-md-6"><label class="form-label requerido" for="tipo_colegio">Tipo de colegio</label>
            <?= fichaSelect('tipo_colegio', FICHA_OPC['tipo_colegio'], $f['tipo_colegio'] ?? '') ?></div>
        <div class="col-md-12"><label class="form-label requerido" for="nombre_colegio">Nombre del colegio de procedencia</label>
            <input class="form-control" name="nombre_colegio" id="nombre_colegio" maxlength="200" data-mayus required value="<?= $v('nombre_colegio') ?>"></div>
        <div class="col-md-6"><label class="form-label d-block">¿Estudia otra carrera fuera del Instituto?</label>
            <?= fichaSiNo('estudia_otra_carrera', $f['estudia_otra_carrera'] ?? 'NO') ?></div>
        <div class="col-md-6" data-mostrar-si="estudia_otra_carrera=SI"><label class="form-label requerido" for="institucion_otra">Nombre de la institución</label>
            <input class="form-control" name="institucion_otra" id="institucion_otra" maxlength="200" data-mayus data-requerido-si value="<?= $v('institucion_otra') ?>"></div>
    </div>

    <h2 class="seccion-form">3. Datos de domicilio</h2>
    <div class="row g-3">
        <div class="col-md-12"><label class="form-label requerido" for="direccion_vive">Dirección donde vive el estudiante</label>
            <input class="form-control" name="direccion_vive" id="direccion_vive" maxlength="250" data-mayus required value="<?= $v('direccion_vive', $persona['direccion']) ?>"></div>
        <div class="col-md-4"><label class="form-label requerido" for="barrio_sector">Barrio (sector)</label>
            <input class="form-control" name="barrio_sector" id="barrio_sector" maxlength="150" data-mayus required value="<?= $v('barrio_sector') ?>"></div>
        <div class="col-md-4"><label class="form-label requerido" for="calle_principal">Calle principal</label>
            <input class="form-control" name="calle_principal" id="calle_principal" maxlength="150" data-mayus required value="<?= $v('calle_principal') ?>"></div>
        <div class="col-md-4"><label class="form-label" for="calle_secundaria">Calle secundaria</label>
            <input class="form-control" name="calle_secundaria" id="calle_secundaria" maxlength="150" data-mayus value="<?= $v('calle_secundaria') ?>"></div>
        <div class="col-md-12"><label class="form-label" for="referencia_ubicacion">Referencia de ubicación</label>
            <input class="form-control" name="referencia_ubicacion" id="referencia_ubicacion" maxlength="250" data-mayus placeholder="Ej.: casa de dos pisos, puerta gris, junto a la escuela" value="<?= $v('referencia_ubicacion') ?>"></div>
        <div class="col-md-12"><label class="form-label" for="direccion_otro_formato">Si su dirección no encaja en el formato anterior, indíquela aquí</label>
            <input class="form-control" name="direccion_otro_formato" id="direccion_otro_formato" maxlength="250" data-mayus value="<?= $v('direccion_otro_formato') ?>"></div>
        <div class="col-md-12"><label class="form-label d-block">¿Procede de otra ciudad?</label>
            <?= fichaSiNo('procede_otra_ciudad', $f['procede_otra_ciudad'] ?? 'NO') ?></div>
    </div>
    <div class="row g-3 mt-0" data-mostrar-si="procede_otra_ciudad=SI">
        <div class="col-md-4"><label class="form-label requerido" for="origen_id_provincia">Provincia</label>
            <select class="form-select" name="origen_id_provincia" id="origen_id_provincia" data-requerido-si>
                <option value="">Seleccione</option>
                <?php foreach ($provincias as $id => $n): ?>
                    <option value="<?= (int) $id ?>" <?= (int) ($f['origen_id_provincia'] ?? 0) === (int) $id ? 'selected' : '' ?>><?= e(mb_strtoupper($n)) ?></option>
                <?php endforeach; ?>
            </select></div>
        <div class="col-md-4"><label class="form-label requerido" for="origen_id_canton">Cantón</label>
            <select class="form-select" name="origen_id_canton" id="origen_id_canton" data-cantones-de="origen_id_provincia"
                    data-valor="<?= $v('origen_id_canton') ?>" data-requerido-si></select></div>
        <div class="col-md-4"><label class="form-label" for="origen_parroquia">Parroquia</label>
            <input class="form-control" name="origen_parroquia" id="origen_parroquia" maxlength="100" data-mayus value="<?= $v('origen_parroquia') ?>"></div>
        <div class="col-md-8"><label class="form-label requerido" for="origen_direccion">Dirección de su vivienda de origen</label>
            <input class="form-control" name="origen_direccion" id="origen_direccion" maxlength="250" data-mayus data-requerido-si value="<?= $v('origen_direccion') ?>"></div>
        <div class="col-md-4"><label class="form-label" for="origen_telefono">Teléfono del domicilio</label>
            <input class="form-control" name="origen_telefono" id="origen_telefono" maxlength="10" inputmode="numeric" data-solo="numeros" value="<?= $v('origen_telefono') ?>"></div>
    </div>

    <h2 class="seccion-form">4. Datos del grupo familiar (inclúyase usted)</h2>
    <div class="row g-3 mb-3">
        <div class="col-md-6"><label class="form-label d-block">¿El estudiante es cabeza de familia?</label>
            <?= fichaSiNo('cabeza_familia', $f['cabeza_familia'] ?? 'NO') ?></div>
        <div class="col-md-6"><label class="form-label d-block">¿Depende económicamente de sus padres u otras personas?</label>
            <?= fichaSiNo('depende_economicamente', $f['depende_economicamente'] ?? 'NO') ?></div>
    </div>
    <div class="table-responsive">
        <table class="table table-sm align-middle tabla-familia" id="tablaFamilia">
            <thead><tr><th>Nombres y apellidos</th><th style="width:80px">Edad</th><th>Estado civil</th><th>Parentesco</th>
                <th>Nivel de instrucción</th><th>Estudia / Trabaja</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($familia as $m): ?>
                <tr>
                    <td><input class="form-control form-control-sm" name="fam_nombres[]" maxlength="150" data-solo="letras" value="<?= e($m['nombres']) ?>"></td>
                    <td><input class="form-control form-control-sm" name="fam_edad[]" maxlength="3" inputmode="numeric" data-solo="numeros" value="<?= e($m['edad']) ?>"></td>
                    <td><?= str_replace('class="form-select"', 'class="form-select form-select-sm"', fichaSelect('fam_estado_civil[]', FICHA_OPC['estado_civil'], $m['estado_civil'], false)) ?></td>
                    <td><?= str_replace('class="form-select"', 'class="form-select form-select-sm"', fichaSelect('fam_parentesco[]', FICHA_OPC['fam_parentesco'], $m['parentesco'], false, '', true, 50)) ?></td>
                    <td><?= str_replace('class="form-select"', 'class="form-select form-select-sm"', fichaSelect('fam_instruccion[]', FICHA_OPC['fam_instruccion'], $m['nivel_instruccion'], false)) ?></td>
                    <td><?= str_replace('class="form-select"', 'class="form-select form-select-sm"', fichaSelect('fam_ocupacion[]', FICHA_OPC['fam_ocupacion'], $m['ocupacion'], false)) ?></td>
                    <td><button type="button" class="btn btn-sm btn-outline-danger quitar-fila" title="Quitar">&times;</button></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <button type="button" class="btn btn-sm btn-outline-primary" id="agregarFamiliar">+ Agregar familiar</button>

    <h2 class="seccion-form">5. Situación de salud del grupo familiar</h2>
    <div class="row g-3">
        <div class="col-md-6"><label class="form-label d-block">¿Existe algún problema de salud grave en el grupo familiar?</label>
            <?= fichaSiNo('problema_salud', $f['problema_salud'] ?? 'NO') ?></div>
        <div class="col-md-6"><label class="form-label d-block">¿Alguien de la familia recibe el bono?</label>
            <?= fichaSiNo('recibe_bono', $f['recibe_bono'] ?? 'NO') ?></div>
        <div class="col-md-6" data-mostrar-si="problema_salud=SI">
            <label class="form-label requerido" for="enfermedad">Enfermedad (especifique)</label>
            <input class="form-control mb-2" name="enfermedad" id="enfermedad" maxlength="250" data-mayus data-requerido-si value="<?= $v('enfermedad') ?>">
            <label class="form-label requerido" for="parentesco_enfermo">Parentesco de quien la padece</label>
            <input class="form-control" name="parentesco_enfermo" id="parentesco_enfermo" maxlength="100" data-mayus data-requerido-si value="<?= $v('parentesco_enfermo') ?>">
        </div>
        <div class="col-md-6 ms-auto" data-mostrar-si="recibe_bono=SI">
            <label class="form-label requerido" for="bono_detalle">Especifique el bono</label>
            <input class="form-control" name="bono_detalle" id="bono_detalle" maxlength="150" data-mayus data-requerido-si
                   placeholder="Ej.: Bono de Desarrollo Humano" value="<?= $v('bono_detalle') ?>">
        </div>
        <div class="col-md-12"><label class="form-label d-block">¿El estudiante tiene discapacidad?</label>
            <?= fichaSiNo('discapacidad', $f['discapacidad'] ?? 'NO') ?></div>
    </div>
    <div class="row g-3 mt-0" data-mostrar-si="discapacidad=SI">
        <div class="col-md-4"><label class="form-label requerido" for="tipo_discapacidad">Tipo de discapacidad</label>
            <?= fichaSelect('tipo_discapacidad', FICHA_OPC['tipo_discapacidad'], $f['tipo_discapacidad'] ?? '', false, 'data-requerido-si') ?></div>
        <div class="col-md-2"><label class="form-label" for="porcentaje_discapacidad">Porcentaje</label>
            <input class="form-control" name="porcentaje_discapacidad" id="porcentaje_discapacidad" maxlength="3" inputmode="numeric" data-solo="numeros" value="<?= $v('porcentaje_discapacidad') ?>"></div>
        <div class="col-md-6"><label class="form-label d-block">¿Cuenta con carnet CONADIS?</label>
            <?= fichaSiNo('carnet_conadis', $f['carnet_conadis'] ?? 'NO') ?></div>
        <div class="col-md-12" data-mostrar-si="carnet_conadis=SI">
            <div class="row g-3">
                <div class="col-md-4"><label class="form-label requerido" for="numero_conadis">Número de carnet CONADIS</label>
                    <input class="form-control" name="numero_conadis" id="numero_conadis" maxlength="30" data-requerido-si value="<?= $v('numero_conadis') ?>"></div>
                <div class="col-md-8"><label class="form-label <?= empty($f['archivo_conadis']) ? 'requerido' : '' ?>" for="archivo_conadis">Copia a color del carnet CONADIS</label>
                    <input type="file" class="form-control" name="archivo_conadis" id="archivo_conadis" accept=".pdf,.jpg,.jpeg,.png">
                    <div class="form-text"><?= !empty($f['archivo_conadis']) ? 'Ya adjuntó una copia; suba otra solo si quiere reemplazarla.' : 'PDF, JPG o PNG, máximo 5 MB.' ?></div></div>
            </div>
        </div>
    </div>

    <h2 class="seccion-form">6. Situación habitacional (donde vive el grupo familiar)</h2>
    <div class="row g-3">
        <div class="col-md-4"><label class="form-label requerido" for="vivienda_es">Su vivienda es</label>
            <?= fichaSelect('vivienda_es', FICHA_OPC['vivienda_es'], $f['vivienda_es'] ?? '') ?></div>
        <div class="col-md-4"><label class="form-label requerido" for="tipo_vivienda">Tipo de vivienda</label>
            <?= fichaSelect('tipo_vivienda', FICHA_OPC['tipo_vivienda'], $f['tipo_vivienda'] ?? '') ?></div>
        <div class="col-md-4"><label class="form-label requerido" for="estructura_vivienda">Estructura de la vivienda</label>
            <?= fichaSelect('estructura_vivienda', FICHA_OPC['estructura_vivienda'], $f['estructura_vivienda'] ?? '') ?></div>
        <div class="col-md-3"><label class="form-label requerido" for="num_pisos">N.º de pisos</label>
            <input class="form-control" name="num_pisos" id="num_pisos" maxlength="2" inputmode="numeric" data-solo="numeros" required value="<?= $v('num_pisos') ?>"></div>
        <div class="col-md-3"><label class="form-label requerido" for="num_habitaciones">N.º de habitaciones</label>
            <input class="form-control" name="num_habitaciones" id="num_habitaciones" maxlength="2" inputmode="numeric" data-solo="numeros" required value="<?= $v('num_habitaciones') ?>"></div>
        <div class="col-md-3"><label class="form-label requerido" for="zona">Zona construida</label>
            <?= fichaSelect('zona', FICHA_OPC['zona'], $f['zona'] ?? '') ?></div>
        <div class="col-md-3"><label class="form-label requerido" for="piso_vivienda">El piso de su casa es de</label>
            <?= fichaSelect('piso_vivienda', FICHA_OPC['piso_vivienda'], $f['piso_vivienda'] ?? '') ?></div>
    </div>

    <h2 class="seccion-form">7. Servicios disponibles</h2>
    <div class="row g-3">
        <?php foreach (FICHA_SERVICIOS as $k => $t): ?>
            <div class="col-6 col-md-4 col-lg-2"><label class="form-label d-block"><?= e($t) ?></label><?= fichaSiNo($k, $f[$k] ?? 'NO') ?></div>
        <?php endforeach; ?>
    </div>

    <h2 class="seccion-form">8. Datos económicos</h2>
    <div class="row g-3">
        <div class="col-md-4"><label class="form-label requerido" for="cubre_gastos">¿Quién cubre los gastos del estudiante?</label>
            <?= fichaSelect('cubre_gastos', FICHA_OPC['cubre_gastos'], $f['cubre_gastos'] ?? '', true, '', false) ?></div>
        <div class="col-md-8"><label class="form-label" for="cubre_gastos_detalle">Especifique</label>
            <input class="form-control" name="cubre_gastos_detalle" id="cubre_gastos_detalle" maxlength="150" data-mayus value="<?= $v('cubre_gastos_detalle') ?>"></div>
        <div class="col-md-12"><label class="form-label d-block">¿Posee otras propiedades? (no incluya la vivienda que usa el grupo familiar)</label>
            <?= fichaSiNo('posee_propiedades', $f['posee_propiedades'] ?? 'NO') ?></div>
        <div class="col-md-12" data-mostrar-si="posee_propiedades=SI"><label class="form-label requerido" for="propiedades_detalle">Describa las propiedades</label>
            <input class="form-control" name="propiedades_detalle" id="propiedades_detalle" maxlength="250" data-mayus data-requerido-si value="<?= $v('propiedades_detalle') ?>"></div>
        <div class="col-md-12"><label class="form-label d-block">¿Posee vehículo?</label>
            <?= fichaSiNo('tiene_vehiculo', $f['tiene_vehiculo'] ?? 'NO') ?></div>
        <div class="col-12" data-mostrar-si="tiene_vehiculo=SI">
            <div class="row g-3">
                <div class="col-md-3"><label class="form-label requerido" for="vehiculo_anio">Año de fabricación</label>
                    <input class="form-control" name="vehiculo_anio" id="vehiculo_anio" maxlength="4" inputmode="numeric" data-solo="numeros" data-requerido-si value="<?= $v('vehiculo_anio') ?>"></div>
                <div class="col-md-5"><label class="form-label requerido" for="vehiculo_modelo">Modelo</label>
                    <input class="form-control" name="vehiculo_modelo" id="vehiculo_modelo" maxlength="80" data-mayus data-requerido-si value="<?= $v('vehiculo_modelo') ?>"></div>
                <div class="col-md-4"><label class="form-label requerido" for="vehiculo_uso">Usos</label>
                    <input class="form-control" name="vehiculo_uso" id="vehiculo_uso" maxlength="80" data-mayus data-requerido-si placeholder="Particular, trabajo, taxi…" value="<?= $v('vehiculo_uso') ?>"></div>
            </div>
        </div>
    </div>

    <h2 class="seccion-form">9. Gastos mensuales (en dólares)</h2>
    <div class="row g-3">
        <div class="col-md-5"><label class="form-label requerido" for="ingresos_familiares">Ingresos mensuales del grupo familiar</label>
            <div class="input-group"><span class="input-group-text">$</span>
                <input class="form-control" name="ingresos_familiares" id="ingresos_familiares" inputmode="decimal" data-solo="decimal" required value="<?= $v('ingresos_familiares') ?>"></div></div>
    </div>
    <div class="table-responsive mt-3" style="max-width: 620px">
        <table class="table table-sm align-middle">
            <thead class="table-light"><tr><th>Resumen de gastos mensuales del grupo familiar</th><th style="width:200px">Valor</th></tr></thead>
            <tbody>
            <?php foreach (FICHA_GASTOS as $k => $t): ?>
                <tr><td><?= e($t) ?></td><td><div class="input-group input-group-sm"><span class="input-group-text">$</span>
                    <input class="form-control gasto" name="<?= e($k) ?>" inputmode="decimal" data-solo="decimal" value="<?= $v($k, '0') ?>"></div></td></tr>
            <?php endforeach; ?>
            <tr class="table-light fw-bold"><td>Total de egresos</td><td id="totalEgresos">$ 0.00</td></tr>
            </tbody>
        </table>
    </div>

    <div class="d-flex flex-column flex-md-row gap-2 mt-4">
        <a href="<?= e($volver) ?>" class="btn btn-outline-secondary">&larr; Volver sin guardar</a>
        <button class="btn btn-primary flex-md-fill">Guardar ficha socioeconómica</button>
    </div>
</form>

<template id="filaFamiliar">
    <tr>
        <td><input class="form-control form-control-sm" name="fam_nombres[]" maxlength="150" data-solo="letras"></td>
        <td><input class="form-control form-control-sm" name="fam_edad[]" maxlength="3" inputmode="numeric" data-solo="numeros"></td>
        <td><?= str_replace('class="form-select"', 'class="form-select form-select-sm"', fichaSelect('fam_estado_civil[]', FICHA_OPC['estado_civil'], '', false)) ?></td>
        <td><?= str_replace('class="form-select"', 'class="form-select form-select-sm"', fichaSelect('fam_parentesco[]', FICHA_OPC['fam_parentesco'], '', false, '', true, 50)) ?></td>
        <td><?= str_replace('class="form-select"', 'class="form-select form-select-sm"', fichaSelect('fam_instruccion[]', FICHA_OPC['fam_instruccion'], '', false)) ?></td>
        <td><?= str_replace('class="form-select"', 'class="form-select form-select-sm"', fichaSelect('fam_ocupacion[]', FICHA_OPC['fam_ocupacion'], '', false)) ?></td>
        <td><button type="button" class="btn btn-sm btn-outline-danger quitar-fila" title="Quitar">&times;</button></td>
    </tr>
</template>
<script>window.CANTONES = <?= json_encode(cantonesPorProvincia(), JSON_UNESCAPED_UNICODE) ?>;</script>
<?php
}

/* ---------------------------------------------------------
   HOJA IMPRIMIBLE (para el estudiante y para Secretaría)
--------------------------------------------------------- */
function fichaHoja(array $f, array $persona): void
{
    $pdo = conexion();
    $origen = '—';
    if ($f['procede_otra_ciudad'] === 'SI' && $f['origen_id_canton']) {
        $q = $pdo->prepare('SELECT p.nombre, c.canton FROM cantones c JOIN provincia p ON p.id_provincia = c.id_provincia WHERE c.id_canton = ?');
        $q->execute([$f['origen_id_canton']]);
        $o = $q->fetch();
        $origen = $o ? mb_strtoupper($o['nombre']) . ' / ' . $o['canton'] . ($f['origen_parroquia'] ? ' / ' . $f['origen_parroquia'] : '') : '—';
    }
    $fila = fn(string $t, $v) => '<tr><th>' . e($t) . '</th><td>' . e(($v === null || $v === '') ? '—' : $v) . '</td></tr>';
    ?>
<section class="hoja">
    <div class="hoja-cabecera">
        <img src="<?= url('assets/img/logo2.png') ?>" alt="" class="hoja-logo">
        <div>
            <div class="hoja-inst"><?= INSTITUTO ?></div>
            <div class="hoja-titulo">FICHA SOCIOECONÓMICA</div>
            <div class="hoja-sub">Actualizada: <?= e(fechaHora($f['fecha_actualizacion'])) ?></div>
        </div>
    </div>

    <h3 class="hoja-seccion">1. Datos personales</h3>
    <div class="hoja-grid">
        <table class="hoja-tabla"><?= $fila('Nombres y apellidos', $persona['nombre']) ?><?= $fila('Lugar de nacimiento', $f['lugar_nacimiento']) ?>
            <?= $fila('Fecha de nacimiento', $persona['nacimiento']) ?><?= $fila('Cédula', $persona['documento']) ?><?= $fila('Estado civil', $f['estado_civil']) ?></table>
        <table class="hoja-tabla"><?= $fila('Tipo de sangre', $f['tipo_sangre']) ?><?= $fila('Celular', $persona['celular'] . ' · ' . $f['operadora']) ?>
            <?= $fila('Correo electrónico', $persona['correo']) ?></table>
    </div>
    <table class="hoja-tabla mt-2">
        <?= $fila('Emergencia: comunicarse con', $f['emergencia_nombre'] . ' (' . $f['emergencia_parentesco'] . ')') ?>
        <?= $fila('Celular / dirección', $f['emergencia_celular'] . ' · ' . ($f['emergencia_direccion'] ?: '—')) ?>
        <?= $fila('Trabajo / teléfono', ($f['emergencia_trabajo'] ?: '—') . ' · ' . ($f['emergencia_telefono'] ?: '—')) ?>
    </table>

    <h3 class="hoja-seccion">2. Datos académicos</h3>
    <table class="hoja-tabla"><?= $fila('Carrera profesional', $persona['carrera']) ?><?= $fila('Tipo de colegio', $f['tipo_colegio']) ?>
        <?= $fila('Colegio de procedencia', $f['nombre_colegio']) ?>
        <?= $fila('¿Estudia otra carrera fuera del Instituto?', $f['estudia_otra_carrera'] . ($f['institucion_otra'] ? ' — ' . $f['institucion_otra'] : '')) ?></table>

    <h3 class="hoja-seccion">3. Datos de domicilio</h3>
    <table class="hoja-tabla"><?= $fila('Dirección donde vive', $f['direccion_vive']) ?><?= $fila('Barrio (sector)', $f['barrio_sector']) ?>
        <?= $fila('Calle principal / secundaria', $f['calle_principal'] . ' y ' . ($f['calle_secundaria'] ?: '—')) ?>
        <?= $fila('Referencia de ubicación', $f['referencia_ubicacion']) ?><?= $fila('Otro formato de dirección', $f['direccion_otro_formato']) ?>
        <?= $fila('Procede de otra ciudad', $f['procede_otra_ciudad'] === 'SI' ? 'SÍ — ' . $origen : 'NO') ?>
        <?php if ($f['procede_otra_ciudad'] === 'SI'): ?>
            <?= $fila('Dirección / teléfono de origen', $f['origen_direccion'] . ' · ' . ($f['origen_telefono'] ?: '—')) ?>
        <?php endif; ?></table>

    <h3 class="hoja-seccion">4. Grupo familiar</h3>
    <table class="hoja-tabla"><?= $fila('¿Es cabeza de familia?', $f['cabeza_familia']) ?>
        <?= $fila('¿Depende económicamente de sus padres u otras personas?', $f['depende_economicamente']) ?></table>
    <table class="table table-sm table-bordered mt-2 mb-0" style="font-size: 13px">
        <thead class="table-light"><tr><th>Nombres y apellidos</th><th>Edad</th><th>Estado civil</th><th>Parentesco</th><th>Nivel de instrucción</th><th>Estudia/Trabaja</th></tr></thead>
        <tbody>
        <?php foreach ($f['familiares'] as $m): ?>
            <tr><td><?= e($m['nombres']) ?></td><td><?= (int) $m['edad'] ?></td><td><?= e($m['estado_civil']) ?></td>
                <td><?= e($m['parentesco']) ?></td><td><?= e($m['nivel_instruccion']) ?></td><td><?= e($m['ocupacion']) ?></td></tr>
        <?php endforeach; ?>
        </tbody>
    </table>

    <h3 class="hoja-seccion">5. Salud</h3>
    <table class="hoja-tabla">
        <?= $fila('Problema de salud grave en la familia', $f['problema_salud'] === 'SI' ? 'SÍ — ' . $f['enfermedad'] . ' (' . $f['parentesco_enfermo'] . ')' : 'NO') ?>
        <?= $fila('Alguien recibe el bono', $f['recibe_bono'] === 'SI' ? 'SÍ — ' . $f['bono_detalle'] : 'NO') ?>
        <?= $fila('El estudiante tiene discapacidad', $f['discapacidad'] === 'SI'
            ? 'SÍ — ' . $f['tipo_discapacidad'] . ($f['porcentaje_discapacidad'] !== null ? ' (' . $f['porcentaje_discapacidad'] . ' %)' : '') : 'NO') ?>
        <?= $fila('Carnet CONADIS', $f['carnet_conadis'] === 'SI' ? 'SÍ — N.º ' . $f['numero_conadis'] : 'NO') ?>
    </table>

    <h3 class="hoja-seccion">6. Situación habitacional y 7. servicios</h3>
    <div class="hoja-grid">
        <table class="hoja-tabla"><?= $fila('Su vivienda es', $f['vivienda_es']) ?><?= $fila('Tipo de vivienda', $f['tipo_vivienda']) ?>
            <?= $fila('Estructura', $f['estructura_vivienda']) ?><?= $fila('Pisos / habitaciones', $f['num_pisos'] . ' / ' . $f['num_habitaciones']) ?>
            <?= $fila('Zona', $f['zona']) ?><?= $fila('Piso', $f['piso_vivienda']) ?></table>
        <table class="hoja-tabla"><?php foreach (FICHA_SERVICIOS as $k => $t): ?><?= $fila($t, $f[$k]) ?><?php endforeach; ?></table>
    </div>

    <h3 class="hoja-seccion">8. Datos económicos y 9. gastos mensuales</h3>
    <div class="hoja-grid">
        <table class="hoja-tabla">
            <?= $fila('¿Quién cubre los gastos?', $f['cubre_gastos'] . ($f['cubre_gastos_detalle'] ? ' — ' . $f['cubre_gastos_detalle'] : '')) ?>
            <?= $fila('Otras propiedades', $f['posee_propiedades'] === 'SI' ? 'SÍ — ' . $f['propiedades_detalle'] : 'NO') ?>
            <?= $fila('¿Posee vehículo? (año / modelo / uso)', ($f['tiene_vehiculo'] ?? 'NO') === 'SI'
                ? 'SÍ — ' . ($f['vehiculo_anio'] ?: '—') . ' / ' . ($f['vehiculo_modelo'] ?: '—') . ' / ' . ($f['vehiculo_uso'] ?: '—') : 'NO') ?>
            <?= $fila('Ingresos del grupo familiar', dinero($f['ingresos_familiares'])) ?>
        </table>
        <table class="hoja-tabla">
            <?php foreach (FICHA_GASTOS as $k => $t): ?><?= $fila($t, dinero($f[$k])) ?><?php endforeach; ?>
            <tr><th>Total de egresos</th><td class="fw-bold"><?= e(dinero($f['total_egresos'])) ?></td></tr>
        </table>
    </div>

    <div class="hoja-firma"><div>______________________________<br><?= e($persona['nombre']) ?><br>ESTUDIANTE</div></div>
</section>
<?php
}

/** Script del formulario (familiares dinámicos y total de egresos) */
function fichaScript(): string
{
    return <<<'JS'
<script>
(function () {
    ISTMS.enlazarCantones(window.CANTONES || {});
    const tabla = document.querySelector('#tablaFamilia tbody');
    document.getElementById('agregarFamiliar').addEventListener('click', () => {
        tabla.appendChild(document.getElementById('filaFamiliar').content.cloneNode(true));
    });
    tabla.addEventListener('click', (e) => {
        if (e.target.classList.contains('quitar-fila')) {
            if (tabla.rows.length > 1) e.target.closest('tr').remove();
            else e.target.closest('tr').querySelectorAll('input, select').forEach((c) => (c.value = ''));
        }
    });
    const total = () => {
        let t = 0;
        document.querySelectorAll('.gasto').forEach((g) => { t += parseFloat(g.value) || 0; });
        document.getElementById('totalEgresos').textContent = '$ ' + t.toFixed(2);
    };
    document.addEventListener('input', (e) => { if (e.target.classList.contains('gasto')) total(); });
    total();
})();
</script>
JS;
}
