# Sistema de Inscripción y Matriculación — ISTMS

Instituto Superior Tecnológico Mariano Samaniego. PHP 8.1+ y MariaDB 10.4+ (por ejemplo, XAMPP).

## Instalación

1. Copie la carpeta `tesis2` dentro de `htdocs` (XAMPP): `C:\xampp\htdocs\tesis2`.
2. Revise los datos de conexión en `config/config.php` (`DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASS`).
3. Abra `http://localhost/tesis2/` en el navegador.
   - Si la base `smistms` **no existe**, el sistema la crea con sus catálogos (países, provincias, 221 cantones, especialidades, niveles y asignaturas).
   - Si la base **ya existe**, solo agrega lo que falta (tablas y columnas nuevas) sin borrar datos.
   - También puede importar `database/smistms.sql` desde phpMyAdmin; se puede ejecutar varias veces.
4. Entre a **Administración** (`/tesis2/admin/ingreso_admin.php`). La primera vez pide crear la cuenta del administrador.
5. En el panel: registre o active un **período académico**, y en **Asignaturas por período** habilite los períodos (1er PERIODO, 2do PERIODO…) y marque las asignaturas vigentes de cada uno; luego pulse Guardar.

La carpeta `uploads/` debe tener permiso de escritura. Ahí se guardan fotos, comprobantes y documentos; no se sirven directamente (lo bloquea `.htaccess`), solo a través de `archivo.php` para su dueño o el personal.

Bootstrap 5.3.3 está incluido en `assets/vendor/`, así que el sistema funciona sin internet.

## Flujo

| Paso | Quién | Dónde |
|---|---|---|
| 1. Pulsa «Registrarse», escribe cédula, nombres y apellidos y confirma | Aspirante | Postulantes → Registrarse |
| 2. Ingresa con usuario = cédula y contraseña = cédula y, desde su panel, llena la inscripción (cédula y nombres ya cargados) | Postulante | Panel de postulantes |
| 3. Revisa datos y comprobante: aprueba, observa o rechaza | Secretaría | Revisar inscripciones |
| 4. Registra la nota del examen (con la nota mínima configurable) | Secretaría | Examen de admisión |
| 5. Elige carrera y período, revisa asignaturas, sube documentos y llena la ficha socioeconómica | Postulante | Pre-matrícula |
| 6. Revisa y aprueba: se crea el estudiante, la matrícula y el detalle de asignaturas | Secretaría | Pre-matrículas |
| 7. Al terminar el ciclo registra quién lo aprobó | Secretaría | Resultado del ciclo |
| 8. Elige período, asignaturas del siguiente nivel, sube documentos y actualiza la ficha | Estudiante | Estudiantes que continúan |
| 9. Revisa y aprueba la matrícula | Secretaría | Matrículas |

## Cambios en la base `smistms`

- `cantones`: lista completa de los 221 cantones con el `id_provincia` correcto (la lista anterior tenía 28 filas y algunas en provincias equivocadas; ningún estudiante tenía cantón asignado).
- `inscripciones`: nuevas columnas `id_especialidad`, `comprobante_pago`, `estado`, `observacion`, `nota_examen`, `fecha_examen`, `acepta_datos`, `fecha_acepta`, revisión y `id_estudiante`. Se conserva la clave primaria original `id_inscipcion`.
- `periodo`: columna `habilitado` (SI/NO) y `asignatura`: columna `vigente` (SI/NO). Ambas se cambian desde «Asignaturas por período». En la pre-matrícula y la matrícula solo aparecen las asignaturas vigentes de los períodos habilitados. (La tabla `oferta_asignatura` queda creada pero ya no se usa.)
- `ficha_socioeconomica`: columna `tiene_vehiculo` (SI/NO). En las listas con «OTRO/OTRA», lo que escribe la persona se guarda en lugar de esa palabra.
- `matricula`: `resultado_ciclo` (PENDIENTE / APROBADO / REPROBADO), fecha y usuario que lo registró, `id_solicitud`.
- Tablas nuevas: `cuenta_postulante` (registro previo a la inscripción; las inscripciones anteriores reciben su cuenta automáticamente), `usuarios`, `oferta_asignatura`, `solicitud_matricula`, `solicitud_asignatura`, `solicitud_documento`, `ficha_socioeconomica`, `ficha_familiar`, `bitacora_tramite`, `configuracion`.
- `provincia` no se modifica; los registros 25 a 28 (Sullana, Orellana duplicada, Sin provincia, EL ORO duplicado) simplemente no se muestran en los formularios.

## Formulario de matrícula y Solicitud de ingreso

En la pre-matrícula (postulantes) y en la matrícula (estudiantes que continúan) los dos formatos institucionales se llenan solos:
carrera, ciclo, período académico y asignaturas salen de la solicitud; nombres, cédula, teléfonos, domicilio, correo, fecha de
nacimiento y foto, de lo ya registrado. Se previsualizan en su formato original, se imprimen o se guardan como PDF, y el solicitante
debe confirmar que los revisó antes de enviar. Secretaría los ve desde la revisión de cada solicitud.
Los nombres del Rector y de la Secretaria están en `config/config.php` (`RECTOR_FIRMA`, `RECTOR_SOLICITUD`, `SECRETARIA_FIRMA`).

## Roles del panel administrativo

- **ADMINISTRADOR**: todos los permisos, incluida la sección «Sistema» (usuarios y restablecer contraseñas).
- **SECRETARIA**: todas las funciones excepto «Sistema».

## Parámetros que puede cambiar

- `config/config.php`: documentos requeridos en pre-matrícula y matrícula, tamaños máximos, dominio del correo institucional, vigencia de la ficha (180 días).
- Panel → Examen de admisión: nota mínima y nota máxima.

## Estructura

```
index.php                 Página principal
inscripcion/              Formulario de inscripción y guardado
postulante/               Login, estado del trámite, pre-matrícula, ficha, corrección
estudiante/               Login, matrícula, ficha (estudiantes que continúan)
admin/                    Panel administrativo
comun/                    Ficha socioeconómica, trámite de matrícula, hoja de inscripción, cambio de clave
config/                   Configuración, conexión (con instalación automática) y funciones
database/smistms.sql      Estructura + catálogos (idempotente)
database/cantones.sql     Solo los 221 cantones
archivo.php               Entrega protegida de archivos subidos
```
