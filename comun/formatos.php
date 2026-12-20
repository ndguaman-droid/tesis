<?php
declare(strict_types=1);

/**
 * FORMATOS INSTITUCIONALES LLENADOS AUTOMÁTICAMENTE
 *  - Formulario de matrícula (FormularioMatricula_*.docx)
 *  - Solicitud de ingreso (solicitud_ingreso.doc)
 * Datos: carrera, período académico y asignaturas de la solicitud; el resto, de lo ya registrado
 * (inscripción del postulante o registro del estudiante).
 */

require_once __DIR__ . '/../config/funciones.php';
require_once __DIR__ . '/tramite.php';

const FORMATOS = [
    'matricula' => 'Formulario de matrícula',
    'solicitud' => 'Solicitud de ingreso',
];

/** "1er PERIODO" → 1 */
function numeroNivel(string $nombre): int
{
    return preg_match('/(\d+)/', $nombre, $m) ? (int) $m[1] : 1;
}

/** Ciclo como lo escribe el formulario: PRIMERO, SEGUNDO… / PRIMER, SEGUNDO… (apócope) */
function cicloTexto(int $n, bool $apocope = false): string
{
    $o = [1 => 'PRIMERO', 2 => 'SEGUNDO', 3 => 'TERCERO', 4 => 'CUARTO', 5 => 'QUINTO', 6 => 'SEXTO', 7 => 'SÉPTIMO', 8 => 'OCTAVO'];
    $t = $o[$n] ?? (string) $n;
    if ($apocope) {
        $t = ['PRIMERO' => 'PRIMER', 'TERCERO' => 'TERCER'][$t] ?? $t;
    }
    return $t;
}

/** Reúne todos los datos de una solicitud para llenar los formatos */
function datosFormatos(int $idSolicitud): ?array
{
    $pdo = conexion();
    $q = $pdo->prepare('SELECT s.*, pa.nombre_periac, e.nombre AS carrera, p.nombre_periodo
        FROM solicitud_matricula s
        JOIN periodo_academico pa ON pa.id_periodoac = s.id_periodoac
        JOIN especialidad e ON e.id_especialidad = s.id_especialidad
        LEFT JOIN periodo p ON p.id_periodo = s.nivel
        WHERE s.id_solicitud = ?');
    $q->execute([$idSolicitud]);
    $s = $q->fetch();
    if (!$s) {
        return null;
    }

    // Persona: el postulante usa su inscripción; el estudiante, su registro
    if ($s['tipo'] === 'PREMATRICULA') {
        $q = $pdo->prepare('SELECT * FROM inscripciones WHERE id_inscipcion = ?');
        $q->execute([$s['id_inscripcion']]);
        $p = $q->fetch();
        $idFoto = (int) $s['id_inscripcion'];
    } else {
        $q = $pdo->prepare('SELECT * FROM estudiante WHERE id_estudiante = ?');
        $q->execute([$s['id_estudiante']]);
        $p = $q->fetch();
        $q = $pdo->prepare('SELECT id_inscipcion FROM inscripciones WHERE id_estudiante = ? LIMIT 1');
        $q->execute([$s['id_estudiante']]);
        $idFoto = (int) ($q->fetchColumn() ?: 0);
    }
    if (!$p) {
        return null;
    }

    return armarDatosFormato($p, $idFoto, (string) $s['carrera'], (string) ($s['nombre_periodo'] ?? '1'), (string) $s['nombre_periac'],
        solicitudAsignaturas((int) $s['id_solicitud']), $s['fecha_envio'] ?: date('Y-m-d'), '?id=' . (int) $s['id_solicitud'], $s['tipo']);
}

/**
 * Formatos de un estudiante que continúa ANTES de iniciar la matrícula:
 * período académico elegido, siguiente ciclo y asignaturas que ofrece ese ciclo.
 */
function datosFormatosEstudiante(int $idEstudiante, int $idPeriodoac, int $idEspecialidad, int $nivel): ?array
{
    $pdo = conexion();
    $q = $pdo->prepare('SELECT * FROM estudiante WHERE id_estudiante = ?');
    $q->execute([$idEstudiante]);
    $p = $q->fetch();
    $q = $pdo->prepare('SELECT nombre_periac FROM periodo_academico WHERE id_periodoac = ?');
    $q->execute([$idPeriodoac]);
    $per = $q->fetchColumn();
    $q = $pdo->prepare('SELECT nombre FROM especialidad WHERE id_especialidad = ?');
    $q->execute([$idEspecialidad]);
    $car = $q->fetchColumn();
    if (!$p || !$per || !$car) {
        return null;
    }
    $q = $pdo->prepare('SELECT id_inscipcion FROM inscripciones WHERE id_estudiante = ? LIMIT 1');
    $q->execute([$idEstudiante]);
    $idFoto = (int) ($q->fetchColumn() ?: 0);
    $asig = array_values(array_filter(ofertaPeriodo($idPeriodoac, $idEspecialidad), fn($a) => (int) $a['id_periodo'] === $nivel));
    return armarDatosFormato($p, $idFoto, (string) $car, (string) (niveles()[$nivel] ?? '1'), (string) $per, $asig, date('Y-m-d'),
        '?periodo=' . $idPeriodoac, 'MATRICULA');
}

function armarDatosFormato(array $p, int $idFoto, string $carrera, string $nombreNivel, string $nombrePeriodo, array $asignaturas,
                           string $fecha, string $consulta, string $tipo): array
{
    $n = numeroNivel($nombreNivel);
    return [
        'consulta'      => $consulta,
        'tipo'          => $tipo,
        'carrera'       => mb_strtoupper($carrera, 'UTF-8'),
        'ciclo'         => cicloTexto($n),
        'ciclo_solicit' => cicloTexto($n, true) . ' CICLO',
        'periodo'       => mb_strtoupper($nombrePeriodo, 'UTF-8'),
        'apellidos'     => trim($p['apellido_1'] . ' ' . $p['apellido_2']),
        'nombres'       => trim($p['nombre_1'] . ' ' . $p['nombre_2']),
        'nombre'        => nombreCompleto($p),
        'cedula'        => $p['numero_documento'],
        'telefono'      => $p['telefono_fijo'],
        'celular'       => $p['telefono_celular'],
        'domicilio'     => $p['direccion'],
        'correo'        => $p['correo'],
        'nacimiento'    => $p['fecha_nacimento'] ? date('d/m/Y', strtotime($p['fecha_nacimento'])) : '',
        'foto'          => $idFoto ? url('archivo.php?tipo=foto&id=' . $idFoto) : null,
        'asignaturas'   => $asignaturas,
        'fecha'         => $fecha,
        'fecha_larga'   => fechaLarga($fecha),
    ];
}

/** Página completa, lista para imprimir o guardar como PDF */
function paginaFormato(array $d, string $doc, string $volver): void
{
    ?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e(FORMATOS[$doc]) ?> — <?= e($d['nombre']) ?></title>
    <link href="<?= url('assets/vendor/bootstrap/bootstrap.min.css') ?>" rel="stylesheet">
    <style>
        body { background: #e9edf1; }
        .barra { position: sticky; top: 0; z-index: 5; background: #164d76; color: #fff; }
        .hoja-a4 { width: 210mm; min-height: 297mm; margin: 20px auto; background: #fff; padding: 16mm 15mm 14mm;
                   box-shadow: 0 2px 10px rgba(0,0,0,.15); font-family: Arial, Helvetica, sans-serif; color: #111; font-size: 10.5pt; }
        .fm-cab { display: flex; align-items: center; gap: 18px; justify-content: center; margin-bottom: 18px; }
        .fm-cab img { width: 86px; }
        .fm-cab .t1 { color: #1f6fb2; font-size: 21pt; line-height: 1.15; text-align: center; }
        .fm-cab .t2 { font-family: 'Times New Roman', serif; font-weight: bold; font-style: italic; font-size: 8.5pt; text-align: center; margin-top: 6px; }
        .fm-cab .t3 { font-style: italic; font-size: 10pt; text-align: center; }
        .fm-datos { display: flex; gap: 12px; align-items: flex-start; }
        table.fm { border-collapse: collapse; width: 100%; }
        table.fm td, table.fm th { border: 1px solid #000; padding: 4px 6px; vertical-align: middle; }
        table.fm .et { text-align: right; width: 22%; font-size: 9.5pt; }
        table.fm .val { font-size: 9.5pt; }
        .fm-foto { width: 34mm; height: 40mm; border: 1px solid #000; display: flex; align-items: center; justify-content: center; flex-shrink: 0; overflow: hidden; font-size: 9pt; }
        .fm-foto img { width: 100%; height: 100%; object-fit: cover; }
        table.fm-asig th { text-align: center; font-weight: bold; font-size: 10pt; }
        table.fm-asig td.nro { text-align: center; font-weight: bold; font-size: 15pt; width: 12%; }
        table.fm-asig td.mat, table.fm-asig td.cod { text-align: center; width: 15%; }
        .firma-linea { text-align: center; margin-top: 42px; font-family: 'Times New Roman', serif; }
        .autoridades { display: flex; justify-content: space-around; margin-top: 56px; text-align: center; font-size: 9.5pt; }
        .si-cab { display: flex; justify-content: space-between; align-items: flex-start; }
        .si-cab img { width: 92px; margin: 10px 0 0 30px; }
        .si-caja { border: 1.5px solid #000; width: 82mm; height: 40mm; text-align: center; padding-top: 8px; font-size: 11pt; }
        .si-titulo { font-family: Cambria, Georgia, serif; font-style: italic; font-weight: bold; font-size: 12.5pt; margin: 6px 0 24px 32px; }
        .si-cuerpo { font-family: Cambria, Georgia, serif; font-size: 11pt; line-height: 1.45; }
        .si-cuerpo p { margin-bottom: 14px; text-align: justify; }
        .lleno { font-weight: bold; text-decoration: underline; text-underline-offset: 3px; }
        @media print {
            @page { size: A4; margin: 0; }
            body { background: #fff; }
            .barra { display: none !important; }
            .hoja-a4 { margin: 0; box-shadow: none; width: auto; min-height: auto; }
        }
    </style>
</head>
<body>
<div class="barra py-2 px-3 d-flex flex-wrap gap-2 align-items-center justify-content-between">
    <div class="fw-semibold"><?= e(FORMATOS[$doc]) ?> · vista previa con sus datos</div>
    <div class="d-flex gap-2">
        <?php foreach (FORMATOS as $k => $t): if ($k === $doc) continue; ?>
            <a class="btn btn-sm btn-outline-light" href="<?= e($d['consulta']) ?>&doc=<?= $k ?>"
               onclick="location.replace(this.href); return false;">Ver <?= e(mb_strtolower($t)) ?></a>
        <?php endforeach; ?>
        <button class="btn btn-sm btn-light" onclick="window.print()">Imprimir / guardar PDF</button>
        <button type="button" class="btn btn-sm btn-outline-light" id="btnCerrar">Cerrar</button>
    </div>
</div>
<?php $doc === 'matricula' ? formularioMatricula($d) : solicitudIngreso($d); ?>
<script>
    // Cierra la pestaña de la vista previa y deja al usuario en la página desde la que la abrió.
    // Si el navegador no permite cerrarla (se abrió directamente), vuelve al panel en esta misma pestaña.
    document.getElementById('btnCerrar').addEventListener('click', () => {
        try { if (window.opener && !window.opener.closed) window.opener.focus(); } catch (e) { /* otra ventana */ }
        window.close();
        setTimeout(() => { if (!window.closed) location.replace(<?= json_encode($volver) ?>); }, 300);
    });
</script>
</body>
</html>
<?php
}

function formularioMatricula(array $d): void
{
    ?>
<div class="hoja-a4">
    <div class="fm-cab">
        <img src="<?= url('assets/img/logo2.png') ?>" alt="">
        <div>
            <div class="t1">Instituto Superior Tecnológico<br>“Mariano Samaniego”</div>
            <div class="t2">CARIAMANGA – LOJA –ECUADOR</div>
            <div class="t3">Instituto Católico de la Frontera Sur</div>
        </div>
    </div>

    <div class="fm-datos">
        <table class="fm">
            <tr><td class="et">Especialidad</td><td class="val text-center fw-bold" colspan="3"><?= e($d['carrera']) ?></td></tr>
            <tr><td class="et">Ciclo:</td><td class="val" colspan="3"><?= e($d['ciclo']) ?></td></tr>
            <tr><td class="et">Período académico:</td><td class="val" colspan="3"><?= e($d['periodo']) ?></td></tr>
            <tr><td class="et">Apellidos:</td><td class="val"><?= e($d['apellidos']) ?></td><td class="et">Nombre:</td><td class="val"><?= e($d['nombres']) ?></td></tr>
            <tr><td class="et">Cédula:</td><td class="val"><?= e($d['cedula']) ?></td><td class="et">Teléfono:</td><td class="val"><?= e($d['telefono']) ?></td></tr>
            <tr><td class="et">Domicilio:</td><td class="val"><?= e($d['domicilio']) ?></td><td class="et">Celular:</td><td class="val"><?= e($d['celular']) ?></td></tr>
            <tr><td class="et">Correo:</td><td class="val text-break"><?= e($d['correo']) ?></td><td class="et">Fecha de Nacimiento:</td><td class="val"><?= e($d['nacimiento']) ?></td></tr>
        </table>
        <div class="fm-foto"><?php if ($d['foto']): ?><img src="<?= e($d['foto']) ?>" alt="" onerror="this.replaceWith('Foto')"><?php else: ?>Foto<?php endif; ?></div>
    </div>

    <div class="mt-4 mb-1" style="font-size:9.5pt">Matrícula:</div>
    <table class="fm fm-asig">
        <thead><tr><th>Nro. Ord.</th><th>MATRÍCULA</th><th>CÓDIGO</th><th>ASIGNATURA</th></tr></thead>
        <tbody>
        <?php foreach ($d['asignaturas'] as $i => $a): ?>
            <tr><td class="nro"><?= $i + 1 ?></td><td class="mat">X</td><td class="cod"><?= e($a['codigo']) ?></td><td><?= e($a['nombre_asig']) ?></td></tr>
        <?php endforeach; ?>
        <?php if (!$d['asignaturas']): ?><tr><td colspan="4" class="text-center text-secondary">Sin asignaturas seleccionadas</td></tr><?php endif; ?>
        </tbody>
    </table>

    <div class="firma-linea">--------------------------------------<br>Firma<br><small><?= e($d['nombre']) ?></small></div>

    <p class="mt-4 mb-1" style="font-size:9.5pt">Concédase matrícula a <span class="lleno"><?= e($d['nombre']) ?></span> conforme a las respectivas materias anteriores, por cumplir los requisitos.</p>
    <p class="text-end" style="font-size:9.5pt"><?= CIUDAD_INSTITUTO ?>, <span class="lleno"><?= e($d['fecha_larga']) ?></span></p>

    <div class="autoridades">
        <div>_ _ _ _ _ _ _ _ _ _ _ _ _ _ _ _ _ _<br><?= e(RECTOR_FIRMA) ?><br>Rector</div>
        <div>_ _ _ _ _ _ _ _ _ _ _ _ _ _ _ _ _ _<br><?= e(SECRETARIA_FIRMA) ?><br>Secretaria</div>
    </div>
</div>
<?php
}

function solicitudIngreso(array $d): void
{
    $t = strtotime($d['fecha']);
    $meses = ['', 'enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'];
    ?>
<div class="hoja-a4">
    <div class="si-cab">
        <div>
            <img src="<?= url('assets/img/logo2.png') ?>" alt="">
            <div class="si-titulo">SOLICITUD DE INGRESO</div>
        </div>
        <div class="si-caja">INSTITUTO SUPERIOR TECNOLÓGICO<br><br><strong>MARIANO SAMANIEGO</strong><br><br>El instituto católico de la frontera sur</div>
    </div>

    <div class="si-cuerpo">
        <p><?= CIUDAD_INSTITUTO ?>, <span class="lleno"><?= date('j', $t) ?></span> de <span class="lleno"><?= $meses[(int) date('n', $t)] ?></span> de <span class="lleno"><?= date('Y', $t) ?></span></p>
        <p class="mt-5 mb-4" style="line-height:1.25"><?= implode('<br>', array_map('e', RECTOR_SOLICITUD)) ?><br>En su Despacho</p>
        <p class="mb-1"><strong>Señor Rector:</strong></p>
        <p>Quien suscribe <span class="lleno"><?= e($d['nombre']) ?></span> en la forma más comedida expongo y solicito.</p>
        <p>Que con pleno conocimiento que las leyes, reglamentos, principios y más normas educativas, me comprometo a respetar y cumplir
            con las normas de la Institución, por lo que solicito matrícula en el: <span class="lleno"><?= e($d['ciclo_solicit']) ?></span>
            de la especialización <span class="lleno"><?= e($d['carrera']) ?></span> del Instituto Tecnológico Superior “Mariano Samaniego”,
            período académico <span class="lleno"><?= e($d['periodo']) ?></span>.</p>
        <p>Por la atención que se digne dar a la presente, le anticipo el testimonio de mi gratitud.</p>
        <p>Muy atentamente</p>
        <p class="mt-5 mb-0">_ _ _ _ _ _ _ _ _ _ _ _ _ _ _ _ _ _<br><?= e($d['nombre']) ?><br>C.I.: <span class="lleno"><?= e($d['cedula']) ?></span></p>
    </div>
</div>
<?php
}
