<?php
declare(strict_types=1);

/**
 * USUARIOS DEL PANEL ADMINISTRATIVO (solo ADMIN)
 */

require_once __DIR__ . '/comun.php';

$cuenta = exigirAdmin('sistema');
$pdo = conexion();
$errores = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validarCsrf();
    $accion = (string) ($_POST['accion'] ?? '');
    $idU = (int) ($_POST['id_usuario'] ?? 0);

    if ($accion === 'crear') {
        $usuario = trim((string) ($_POST['usuario'] ?? ''));
        $nombre = mayus($_POST['nombre'] ?? '');
        $correo = mb_strtolower(trim((string) ($_POST['correo'] ?? '')));
        $rol = ($_POST['rol'] ?? '') === 'ADMIN' ? 'ADMIN' : 'SECRETARIA';
        $clave = (string) ($_POST['clave'] ?? '');
        if (!preg_match('/^[a-zA-Z0-9._-]{4,30}$/', $usuario)) {
            $errores[] = 'Usuario: de 4 a 30 caracteres (letras, números, punto o guion).';
        }
        if ($nombre === '') {
            $errores[] = 'Escriba el nombre.';
        }
        if ($correo !== '' && !filter_var($correo, FILTER_VALIDATE_EMAIL)) {
            $errores[] = 'Correo no válido.';
        }
        if (mb_strlen($clave) < 8 || !preg_match('/[A-Za-z]/', $clave) || !preg_match('/\d/', $clave)) {
            $errores[] = 'La contraseña debe tener al menos 8 caracteres, con letras y números.';
        }
        $q = $pdo->prepare('SELECT 1 FROM usuarios WHERE usuario = ?');
        $q->execute([$usuario]);
        if ($q->fetchColumn()) {
            $errores[] = 'Ese nombre de usuario ya existe.';
        }
        if (!$errores) {
            $pdo->prepare('INSERT INTO usuarios (usuario, clave, nombre, correo, rol) VALUES (?, ?, ?, ?, ?)')
                ->execute([$usuario, password_hash($clave, PASSWORD_DEFAULT), $nombre, $correo ?: null, $rol]);
            flash('success', 'Usuario creado.');
            redirigir('usuarios.php');
        }
    }

    if ($accion === 'estado' && $idU !== (int) $cuenta['id_usuario']) {
        $pdo->prepare("UPDATE usuarios SET estado = IF(estado = 'ACTIVO', 'INACTIVO', 'ACTIVO') WHERE id_usuario = ?")->execute([$idU]);
        flash('success', 'Estado del usuario actualizado.');
        redirigir('usuarios.php');
    }

    if ($accion === 'clave') {
        $clave = (string) ($_POST['clave'] ?? '');
        if (mb_strlen($clave) < 8 || !preg_match('/[A-Za-z]/', $clave) || !preg_match('/\d/', $clave)) {
            flash('danger', 'La contraseña debe tener al menos 8 caracteres, con letras y números.');
        } else {
            $pdo->prepare('UPDATE usuarios SET clave = ? WHERE id_usuario = ?')->execute([password_hash($clave, PASSWORD_DEFAULT), $idU]);
            flash('success', 'Contraseña actualizada.');
        }
        redirigir('usuarios.php');
    }

    if ($accion === 'clave_postulante' || $accion === 'clave_estudiante') {
        // Restablece la contraseña de un postulante o estudiante a su número de documento
        $doc = strtoupper(trim((string) ($_POST['documento'] ?? '')));
        $tabla = $accion === 'clave_postulante' ? 'cuenta_postulante' : 'estudiante';
        $hash = password_hash($doc, PASSWORD_DEFAULT);
        $q = $pdo->prepare("UPDATE {$tabla} SET clave = ? WHERE numero_documento = ?");
        $q->execute([$hash, $doc]);
        if ($tabla === 'cuenta_postulante') {
            $pdo->prepare('UPDATE inscripciones SET clave = ? WHERE numero_documento = ?')->execute([$hash, $doc]);
        }
        flash($q->rowCount() ? 'success' : 'warning', $q->rowCount()
            ? 'Contraseña restablecida: ahora es el número de documento ' . e($doc) . '.'
            : 'No se encontró ese número de documento.');
        redirigir('usuarios.php');
    }
}

$usuarios = $pdo->query('SELECT * FROM usuarios ORDER BY rol, nombre')->fetchAll();

inicioAdmin('Usuarios del sistema', $cuenta, 'usuarios');
?>
<div class="row g-4">
    <div class="col-xl-8">
        <div class="tarjeta">
            <table class="table tabla-admin align-middle mb-0">
                <thead><tr><th>Nombre</th><th>Usuario</th><th>Rol</th><th>Estado</th><th>Último acceso</th><th></th></tr></thead>
                <?php foreach ($usuarios as $u): ?>
                    <tr>
                        <td class="fw-semibold"><?= e($u['nombre']) ?><div class="small text-secondary"><?= e($u['correo']) ?></div></td>
                        <td><?= e($u['usuario']) ?></td>
                        <td><span class="badge bg-<?= $u['rol'] === 'ADMIN' ? 'dark' : 'primary' ?>"><?= e(ROLES[$u['rol']] ?? $u['rol']) ?></span></td>
                        <td><span class="badge bg-<?= $u['estado'] === 'ACTIVO' ? 'success' : 'secondary' ?>"><?= e($u['estado']) ?></span></td>
                        <td class="small"><?= e(fechaHora($u['ultimo_acceso'])) ?></td>
                        <td class="text-end text-nowrap">
                            <?php if ((int) $u['id_usuario'] !== (int) $cuenta['id_usuario']): ?>
                                <form method="post" class="d-inline"><?= campoCsrf() ?><input type="hidden" name="accion" value="estado">
                                    <input type="hidden" name="id_usuario" value="<?= (int) $u['id_usuario'] ?>">
                                    <button class="btn btn-sm btn-outline-secondary"><?= $u['estado'] === 'ACTIVO' ? 'Desactivar' : 'Activar' ?></button></form>
                            <?php endif; ?>
                            <form method="post" class="d-inline-flex gap-1"><?= campoCsrf() ?><input type="hidden" name="accion" value="clave">
                                <input type="hidden" name="id_usuario" value="<?= (int) $u['id_usuario'] ?>">
                                <input type="password" name="clave" class="form-control form-control-sm" style="width:130px" placeholder="Nueva clave" autocomplete="new-password" required>
                                <button class="btn btn-sm btn-outline-primary">Cambiar</button></form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </table>
        </div>

        <div class="tarjeta p-3 mt-4">
            <h2 class="h6 fw-bold">Restablecer contraseña de un postulante o estudiante</h2>
            <p class="small text-secondary">La contraseña vuelve a ser su número de documento. Verifique antes la identidad de la persona.</p>
            <form method="post" class="d-flex flex-wrap gap-2"><?= campoCsrf() ?>
                <input name="documento" class="form-control" style="max-width:220px" placeholder="Número de documento" required>
                <button name="accion" value="clave_postulante" class="btn btn-outline-primary">Postulante</button>
                <button name="accion" value="clave_estudiante" class="btn btn-outline-primary">Estudiante</button>
            </form>
        </div>
    </div>
    <div class="col-xl-4">
        <form method="post" class="tarjeta p-3">
            <?= campoCsrf() ?><input type="hidden" name="accion" value="crear">
            <h2 class="h6 fw-bold">Nuevo usuario</h2>
            <?php if ($errores): ?><div class="alert alert-danger small"><ul class="mb-0"><?php foreach ($errores as $x): ?><li><?= e($x) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
            <div class="mb-2"><label class="form-label small" for="nombre">Nombre completo</label><input class="form-control" id="nombre" name="nombre" data-mayus required></div>
            <div class="mb-2"><label class="form-label small" for="usuario">Usuario</label><input class="form-control" id="usuario" name="usuario" autocomplete="off" required></div>
            <div class="mb-2"><label class="form-label small" for="correo">Correo</label><input type="email" class="form-control" id="correo" name="correo"></div>
            <div class="mb-2"><label class="form-label small" for="rol">Rol</label>
                <select class="form-select" id="rol" name="rol"><option value="SECRETARIA">SECRETARIA (todo excepto Sistema)</option><option value="ADMIN">ADMINISTRADOR (todos los permisos)</option></select></div>
            <div class="mb-3"><label class="form-label small" for="clave">Contraseña</label><input type="password" class="form-control" id="clave" name="clave" autocomplete="new-password" required></div>
            <button class="btn btn-primary w-100">Crear usuario</button>
        </form>
    </div>
</div>
<?php finAdmin(); ?>
