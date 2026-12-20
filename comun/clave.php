<?php
declare(strict_types=1);

/**
 * Cambio de contraseña (postulantes y estudiantes)
 * $tabla: inscripciones | estudiante
 */

require_once __DIR__ . '/../config/funciones.php';

function paginaCambioClave(string $tabla, string $pk, int $id, string $hashActual, string $documento, string $volver, string $actor,
                           ?int $idInscripcion = null, ?int $idEstudiante = null): void
{
    if (!in_array($tabla . '.' . $pk, ['cuenta_postulante.id_cuenta', 'estudiante.id_estudiante'], true)) {
        throw new InvalidArgumentException('Tabla no permitida');
    }
    $errores = [];
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        validarCsrf();
        $actual = (string) ($_POST['actual'] ?? '');
        $nueva = (string) ($_POST['nueva'] ?? '');
        $repite = (string) ($_POST['repite'] ?? '');
        if (!password_verify($actual, $hashActual)) {
            $errores[] = 'La contraseña actual no es correcta.';
        }
        if (mb_strlen($nueva) < 8 || !preg_match('/[A-Za-z]/', $nueva) || !preg_match('/\d/', $nueva)) {
            $errores[] = 'La nueva contraseña debe tener al menos 8 caracteres, con letras y números.';
        }
        if ($nueva === $documento) {
            $errores[] = 'La nueva contraseña no puede ser su número de documento.';
        }
        if ($nueva !== $repite) {
            $errores[] = 'La confirmación no coincide con la nueva contraseña.';
        }
        if (!$errores) {
            $hash = password_hash($nueva, PASSWORD_DEFAULT);
            conexion()->prepare("UPDATE {$tabla} SET clave = ? WHERE {$pk} = ?")->execute([$hash, $id]);
            if ($tabla === 'cuenta_postulante') {
                // La inscripción guarda la misma contraseña (se usa al crear el registro de estudiante)
                conexion()->prepare('UPDATE inscripciones i JOIN cuenta_postulante c ON c.id_inscripcion = i.id_inscipcion
                                     SET i.clave = ? WHERE c.id_cuenta = ?')->execute([$hash, $id]);
            }
            bitacora('Contraseña cambiada', $actor, $idInscripcion, $idEstudiante);
            session_regenerate_id(true);
            flash('success', 'Su contraseña fue actualizada.');
            redirigir($volver);
        }
    }
    ?>
<div class="tarjeta tarjeta-login p-4 mx-auto">
    <h1 class="h5 fw-bold text-istms">Cambiar contraseña</h1>
    <?php if ($errores): ?>
        <div class="alert alert-danger"><ul class="mb-0"><?php foreach ($errores as $x): ?><li><?= e($x) ?></li><?php endforeach; ?></ul></div>
    <?php endif; ?>
    <form method="post">
        <?= campoCsrf() ?>
        <div class="mb-3"><label class="form-label" for="actual">Contraseña actual</label>
            <input type="password" class="form-control" id="actual" name="actual" autocomplete="current-password" required></div>
        <div class="mb-3"><label class="form-label" for="nueva">Nueva contraseña</label>
            <input type="password" class="form-control" id="nueva" name="nueva" minlength="8" maxlength="72" autocomplete="new-password" required>
            <div class="form-text">Mínimo 8 caracteres, con letras y números.</div></div>
        <div class="mb-4"><label class="form-label" for="repite">Repita la nueva contraseña</label>
            <input type="password" class="form-control" id="repite" name="repite" minlength="8" maxlength="72" autocomplete="new-password" required></div>
        <div class="d-flex gap-2">
            <a href="<?= e($volver) ?>" class="btn btn-outline-secondary">Cancelar</a>
            <button class="btn btn-primary flex-fill">Guardar</button>
        </div>
    </form>
</div>
<?php
}
