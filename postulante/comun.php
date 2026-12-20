<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/funciones.php';

iniciarSesion();

/**
 * Cuenta del postulante con sesión iniciada (o lo envía al login).
 * Si ya llenó la inscripción, deja su id en la sesión para ver sus archivos.
 */
function exigirCuenta(): array
{
    $id = (int) ($_SESSION['cuenta_id'] ?? 0);
    if ($id > 0) {
        $q = conexion()->prepare('SELECT * FROM cuenta_postulante WHERE id_cuenta = ?');
        $q->execute([$id]);
        if ($c = $q->fetch()) {
            if ($c['id_inscripcion']) {
                $_SESSION['postulante_id'] = (int) $c['id_inscripcion'];
            } else {
                unset($_SESSION['postulante_id']);
            }
            return $c;
        }
    }
    unset($_SESSION['cuenta_id'], $_SESSION['postulante_id']);
    flash('warning', 'Ingrese con su número de documento para continuar.');
    redirigir(url('postulante/login.php'));
}

/** Inscripción del postulante con sesión iniciada; si aún no se inscribe, lo envía a su panel */
function exigirPostulante(): array
{
    $cuenta = exigirCuenta();
    if (!$cuenta['id_inscripcion']) {
        flash('info', 'Primero realice su inscripción.');
        redirigir(url('postulante/panel.php'));
    }
    $q = conexion()->prepare('SELECT i.*, i.id_inscipcion AS id_inscripcion, e.nombre AS carrera, e.titulo_otorga,
            p.nombre_pais, pr.nombre AS provincia, c.canton
        FROM inscripciones i
        LEFT JOIN especialidad e ON e.id_especialidad = i.id_especialidad
        LEFT JOIN pais p ON p.id_pais = i.id_pais
        LEFT JOIN provincia pr ON pr.id_provincia = i.id_provincia
        LEFT JOIN cantones c ON c.id_canton = i.id_canton
        WHERE i.id_inscipcion = ?');
    $q->execute([$cuenta['id_inscripcion']]);
    $ins = $q->fetch();
    if (!$ins) {
        redirigir(url('postulante/panel.php'));
    }
    $ins['clave'] = $cuenta['clave']; // la contraseña vive en la cuenta
    $ins['id_cuenta'] = (int) $cuenta['id_cuenta'];
    return $ins;
}

function inicioPostulante(string $titulo, array $persona): void
{
    inicioPagina($titulo, 'Panel de postulantes', nombreCompleto($persona), url('postulante/salir.php'));
}

/** Datos de la persona para la ficha socioeconómica */
function personaDeInscripcion(array $ins): array
{
    return [
        'nombre'     => nombreCompleto($ins),
        'documento'  => $ins['numero_documento'],
        'nacimiento' => date('d/m/Y', strtotime($ins['fecha_nacimento'])),
        'edad'       => (new DateTime($ins['fecha_nacimento']))->diff(new DateTime('today'))->y,
        'celular'    => $ins['telefono_celular'],
        'correo'     => $ins['correo'],
        'carrera'    => $ins['carrera'] ?? '',
        'direccion'  => $ins['direccion'],
    ];
}
