<?php
declare(strict_types=1);

/**
 * CONFIGURACIÓN GENERAL DEL SISTEMA
 * Instituto Superior Tecnológico Mariano Samaniego (ISTMS)
 *
 * Cambie aquí los datos de conexión y los parámetros del proceso.
 */

// ---------------- Base de datos (MariaDB / MySQL) ----------------
const DB_HOST = 'localhost';
const DB_NAME = 'smistms';
const DB_USER = 'root';
const DB_PASS = '';

// ---------------- Institución ----------------
const INSTITUTO        = 'Instituto Superior Tecnológico Mariano Samaniego';
const INSTITUTO_CORTO  = 'ISTMS';
const DOMINIO_CORREO   = 'marianosamiego.edu.ec'; // correo institucional: estudianteNNNN@dominio
date_default_timezone_set('America/Guayaquil');

// Autoridades que firman el Formulario de matrícula y la Solicitud de ingreso
const RECTOR_FIRMA      = 'Lic. P. Segundo Pardo Rojas, Mgtr';
const RECTOR_SOLICITUD  = ['P. Mag.', 'Segundo Pardo Rojas', 'RECTOR'];
const SECRETARIA_FIRMA  = 'Lic. Alexandra Jiménez Sánchez';
const CIUDAD_INSTITUTO  = 'Cariamanga';

// Plataforma donde se rinde el examen de admisión (se puede cambiar desde el panel: Examen de admisión)
const EXAMEN_URL_DEFECTO = 'http://www.marianosamaniego.edu.ec/eva/login/index.php';

// ---------------- Archivos ----------------
const MAX_FOTO_BYTES      = 2 * 1024 * 1024;   // 2 MB
const MAX_DOCUMENTO_BYTES = 5 * 1024 * 1024;   // 5 MB
define('DIR_UPLOADS', dirname(__DIR__) . '/uploads');

// Días que una ficha socioeconómica se considera vigente para matricularse
const FICHA_VIGENCIA_DIAS = 180;

// ---------------- Catálogos del formulario ----------------
const TIPOS_DOC = ['Cedula' => 'Cédula de identidad', 'Pasaporte' => 'Pasaporte'];
const GENEROS   = ['Hombre' => 'Hombre', 'Mujer' => 'Mujer'];
const PARENTESCOS = [
    'PADRE', 'MADRE', 'HERMANO/A', 'CÓNYUGE', 'CONVIVIENTE', 'HIJO/A', 'TÍO/A',
    'ABUELO/A', 'PRIMO/A', 'SOBRINO/A', 'AMIGO/A', 'OTRO',
];

// Documentos que se suben en cada trámite: clave => [nombre, obligatorio]
const DOCS_PREMATRICULA = [
    'cedula'           => ['Copia de cédula (a color, ambos lados)', true],
    'titulo_bachiller' => ['Título de bachiller o acta de grado', true],
    'votacion'         => ['Certificado de votación (si aplica)', false],
    'pago_matricula'   => ['Comprobante de pago de matrícula', true],
];
const DOCS_MATRICULA = [
    'pago_matricula'   => ['Comprobante de pago de matrícula', true],
    'cedula'           => ['Copia de cédula actualizada (si cambió)', false],
];

// Estados con su texto y color (Bootstrap)
const ESTADOS_INSCRIPCION = [
    'REGISTRADA'       => ['Enviada, en revisión', 'primary'],
    'OBSERVADA'        => ['Observada: requiere corrección', 'warning'],
    'RECHAZADA'        => ['Rechazada', 'danger'],
    'PENDIENTE_EXAMEN' => ['Verificada: pendiente del examen', 'info'],
    'APROBADA'         => ['Aprobó el examen de admisión', 'success'],
    'NO_APROBADA'      => ['No alcanzó la nota mínima', 'secondary'],
];
const ESTADOS_SOLICITUD = [
    'BORRADOR'           => ['Borrador (no enviada)', 'secondary'],
    'PENDIENTE_REVISION' => ['Enviada, en revisión', 'primary'],
    'OBSERVADA'          => ['Observada: requiere corrección', 'warning'],
    'APROBADA'           => ['Aprobada', 'success'],
    'RECHAZADA'          => ['Rechazada', 'danger'],
];
const RESULTADOS_CICLO = [
    'PENDIENTE' => ['Pendiente', 'secondary'],
    'APROBADO'  => ['Aprobó el ciclo', 'success'],
    'REPROBADO' => ['No aprobó el ciclo', 'danger'],
];
