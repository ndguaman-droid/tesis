<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/funciones.php';

iniciarSesion();

function exigirEstudiante(): array
{
    $id = (int) ($_SESSION['estudiante_id'] ?? 0);
    if ($id > 0) {
        $q = conexion()->prepare('SELECT * FROM estudiante WHERE id_estudiante = ?');
        $q->execute([$id]);
        if ($est = $q->fetch()) {
            return $est;
        }
    }
    unset($_SESSION['estudiante_id']);
    flash('warning', 'Ingrese con su usuario y contraseña para continuar.');
    redirigir(url('estudiante/login.php'));
}

function inicioEstudiante(string $titulo, array $est): void
{
    inicioPagina($titulo, 'Panel de estudiantes', nombreCompleto($est), url('estudiante/salir.php'));
}

/** Matrículas del estudiante, la más reciente primero, con nivel cursado */
function matriculasEstudiante(int $id): array
{
    $q = conexion()->prepare('SELECT m.*, pa.nombre_periac, pa.orden, e.nombre AS carrera,
            (SELECT MAX(d.id_periodo) FROM detalle_matricula d WHERE d.id_matricula = m.id_matricula) AS nivel,
            (SELECT COUNT(*) FROM detalle_matricula d WHERE d.id_matricula = m.id_matricula) AS num_asignaturas
        FROM matricula m
        JOIN periodo_academico pa ON pa.id_periodoac = m.id_periodoac
        JOIN especialidad e ON e.id_especialidad = m.id_especialidad
        WHERE m.id_estudiante = ?
        ORDER BY pa.orden DESC, m.id_matricula DESC');
    $q->execute([$id]);
    return $q->fetchAll();
}

/**
 * ¿Puede matricularse en un nuevo período?
 * Devuelve ['bloqueo' => ?string, 'nivel' => int, 'id_especialidad' => int, 'carrera' => string, 'ultima' => ?array]
 */
function habilitacionEstudiante(int $id): array
{
    $mats = matriculasEstudiante($id);
    $niveles = niveles();
    $r = ['bloqueo' => null, 'nivel' => (int) array_key_first($niveles), 'id_especialidad' => 0, 'carrera' => '', 'ultima' => $mats[0] ?? null];

    if (!$mats) {
        $r['bloqueo'] = 'No registra matrículas anteriores en el sistema. Acérquese a Secretaría.';
        return $r;
    }
    $u = $mats[0];
    $r['id_especialidad'] = (int) $u['id_especialidad'];
    $r['carrera'] = $u['carrera'];
    $nivel = (int) ($u['nivel'] ?: array_key_first($niveles));
    $r['nivel'] = $nivel;

    switch ($u['resultado_ciclo']) {
        case 'APROBADO':
            $sig = nivelSiguiente($nivel, (int) $u['id_especialidad']);
            if ($sig === null) {
                $r['bloqueo'] = 'Según el registro, ya cursó el último nivel de su carrera. Consulte en Secretaría su proceso de titulación.';
            } else {
                $r['nivel'] = $sig;
            }
            break;
        case 'REPROBADO':
            $r['bloqueo'] = 'Secretaría registró que no aprobó el ciclo <strong>' . e($u['nombre_periac'])
                . '</strong>. Acérquese a Secretaría para conocer cómo continuar.';
            break;
        default:
            $r['bloqueo'] = 'Secretaría aún no registra el resultado de su ciclo anterior (<strong>' . e($u['nombre_periac'])
                . '</strong>). La matrícula se habilita cuando conste que lo aprobó.';
    }
    return $r;
}

/** Períodos académicos abiertos en los que el estudiante aún no tiene matrícula ni solicitud */
function periodosParaMatricula(int $idEstudiante): array
{
    $q = conexion()->prepare('SELECT id_periodoac FROM matricula WHERE id_estudiante = ?
                              UNION SELECT id_periodoac FROM solicitud_matricula WHERE id_estudiante = ?');
    $q->execute([$idEstudiante, $idEstudiante]);
    $usados = array_map('intval', $q->fetchAll(PDO::FETCH_COLUMN));
    return array_map(function ($p) {
        $p['id_periodoac'] = (int) $p['id_periodoac'];
        return $p;
    }, array_values(array_filter(periodosAbiertos(), fn($p) => !in_array((int) $p['id_periodoac'], $usados, true))));
}

function personaDeEstudiante(array $est, string $carrera): array
{
    return [
        'nombre'     => nombreCompleto($est),
        'documento'  => $est['numero_documento'],
        'nacimiento' => date('d/m/Y', strtotime($est['fecha_nacimento'])),
        'edad'       => (new DateTime($est['fecha_nacimento']))->diff(new DateTime('today'))->y,
        'celular'    => $est['telefono_celular'],
        'correo'     => $est['correo'],
        'carrera'    => $carrera,
        'direccion'  => $est['direccion'],
    ];
}
