<?php
declare(strict_types=1);

/**
 * ASIGNATURAS POR PERÍODO (NIVEL)
 * - Cada período de la tabla `periodo` (1er PERIODO, 2do PERIODO…) se habilita o deshabilita.
 * - Dentro de cada período se marcan las asignaturas vigentes (columna asignatura.vigente).
 * En la pre-matrícula y la matrícula solo aparecen las asignaturas vigentes de períodos habilitados.
 */

require_once __DIR__ . '/comun.php';

$cuenta = exigirAdmin();
$pdo = conexion();

$especialidades = $pdo->query("SELECT id_especialidad, nombre FROM especialidad WHERE UPPER(TRIM(vigente)) = 'SI' ORDER BY nombre")->fetchAll();
$idEsp = (int) ($_GET['id_especialidad'] ?? ($especialidades[0]['id_especialidad'] ?? 0));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validarCsrf();
    $accion = (string) ($_POST['accion'] ?? '');

    if ($accion === 'estado_nivel') {
        $idNivel = (int) ($_POST['id_periodo'] ?? 0);
        $nuevo = ($_POST['habilitado'] ?? '') === 'SI' ? 'SI' : 'NO';
        $pdo->prepare('UPDATE periodo SET habilitado = ? WHERE id_periodo = ?')->execute([$nuevo, $idNivel]);
        $q = $pdo->prepare('SELECT nombre_periodo FROM periodo WHERE id_periodo = ?');
        $q->execute([$idNivel]);
        $nom = (string) $q->fetchColumn();
        flash('success', $nuevo === 'SI'
            ? 'Período «' . e($nom) . '» habilitado: sus asignaturas vigentes están disponibles para pre-matrícula y matrícula.'
            : 'Período «' . e($nom) . '» deshabilitado: sus asignaturas no estarán disponibles.');
    }

    if ($accion === 'guardar' && $idEsp > 0) {
        // Se actualizan solo las asignaturas de períodos habilitados de esta especialidad
        $q = $pdo->prepare("SELECT a.id_asignatura FROM asignatura a JOIN periodo p ON p.id_periodo = a.id_periodo
            WHERE a.id_especialidad = ? AND p.habilitado = 'SI'");
        $q->execute([$idEsp]);
        $editables = array_map('intval', $q->fetchAll(PDO::FETCH_COLUMN));
        $marcadas = array_map('intval', (array) ($_POST['asignaturas'] ?? []));
        $up = $pdo->prepare('UPDATE asignatura SET vigente = ? WHERE id_asignatura = ?');
        $vigentes = 0;
        $pdo->beginTransaction();
        foreach ($editables as $idA) {
            $v = in_array($idA, $marcadas, true) ? 'SI' : 'NO';
            $vigentes += $v === 'SI' ? 1 : 0;
            $up->execute([$v, $idA]);
        }
        $pdo->commit();
        flash('success', "Asignaturas guardadas: {$vigentes} vigente(s) de " . count($editables) . ' en los períodos habilitados.');
    }
    redirigir('oferta.php?id_especialidad=' . $idEsp);
}

$niveles = $pdo->query('SELECT id_periodo, nombre_periodo, habilitado FROM periodo ORDER BY id_periodo')->fetchAll();
$q = $pdo->prepare('SELECT id_asignatura, id_periodo, nombre_asig, vigente FROM asignatura WHERE id_especialidad = ? ORDER BY id_periodo, nombre_asig');
$q->execute([$idEsp]);
$porNivel = [];
foreach ($q as $a) {
    $porNivel[(int) $a['id_periodo']][] = $a;
}

inicioAdmin('Asignaturas por período', $cuenta, 'oferta');
?>
<form method="get" class="tarjeta p-3 mb-3 row g-2 align-items-end mx-0">
    <div class="col-md-6"><label class="form-label small" for="id_especialidad">Especialidad</label>
        <select class="form-select" id="id_especialidad" name="id_especialidad" onchange="this.form.submit()">
            <?php foreach ($especialidades as $es): ?>
                <option value="<?= (int) $es['id_especialidad'] ?>" <?= (int) $es['id_especialidad'] === $idEsp ? 'selected' : '' ?>><?= e($es['nombre']) ?></option>
            <?php endforeach; ?>
        </select></div>
    <div class="col-md-6 small text-secondary">
        Habilite cada período y marque las asignaturas que estarán vigentes. Pulse <strong>Guardar</strong> para aplicar.
        En la pre-matrícula y la matrícula solo aparecen las asignaturas vigentes de los períodos habilitados.
    </div>
</form>

<form method="post" id="formAsignaturas">
    <?= campoCsrf() ?><input type="hidden" name="accion" value="guardar">
    <?php foreach ($niveles as $n):
        $idN = (int) $n['id_periodo'];
        $hab = $n['habilitado'] === 'SI';
        $lista = $porNivel[$idN] ?? [];
        $gid = 'n' . $idN; ?>
        <div class="tarjeta mb-3 <?= $hab ? '' : 'opacity-75' ?>">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 px-3 py-2 border-bottom <?= $hab ? '' : 'bg-light' ?>">
                <div>
                    <strong><?= e($n['nombre_periodo']) ?></strong>
                    <span class="badge bg-<?= $hab ? 'success' : 'secondary' ?> ms-2"><?= $hab ? 'HABILITADO' : 'DESHABILITADO' ?></span>
                </div>
                <div class="d-flex align-items-center gap-3">
                    <?php if ($hab && $lista): ?>
                        <div class="form-check mb-0">
                            <input class="form-check-input marcar-grupo" type="checkbox" id="<?= $gid ?>" data-grupo="<?= $gid ?>">
                            <label class="form-check-label small" for="<?= $gid ?>">Marcar todas</label>
                        </div>
                    <?php endif; ?>
                    <button form="fNivel<?= $idN ?>" id="nivel<?= $idN ?>" class="btn btn-sm <?= $hab ? 'btn-outline-danger' : 'btn-success' ?>">
                        <?= $hab ? 'Deshabilitar período' : 'Habilitar período' ?></button>
                </div>
            </div>
            <?php if (!$lista): ?>
                <div class="px-3 py-2 small text-secondary">Esta especialidad no tiene asignaturas en este período.</div>
            <?php else: ?>
                <?php if (!$hab): ?>
                    <div class="px-3 py-2 small text-secondary border-bottom">Período deshabilitado: habilítelo para cambiar sus asignaturas vigentes.</div>
                <?php endif; ?>
                <table class="table table-sm align-middle mb-0">
                    <?php foreach ($lista as $a): $idA = (int) $a['id_asignatura']; ?>
                        <tr>
                            <td style="width:40px" class="ps-3">
                                <input class="form-check-input <?= $gid ?>" type="checkbox" name="asignaturas[]" value="<?= $idA ?>" id="a<?= $idA ?>"
                                    <?= $a['vigente'] === 'SI' ? 'checked' : '' ?> <?= $hab ? '' : 'disabled' ?>></td>
                            <td><label for="a<?= $idA ?>" class="<?= $hab ? '' : 'text-secondary' ?>"><?= e($a['nombre_asig']) ?></label></td>
                        </tr>
                    <?php endforeach; ?>
                </table>
            <?php endif; ?>
        </div>
    <?php endforeach; ?>
    <div class="tarjeta p-3 d-flex flex-wrap gap-2 align-items-center position-sticky bottom-0">
        <button class="btn btn-primary" id="btnGuardarAsignaturas">Guardar asignaturas vigentes</button>
        <span class="small text-secondary">Los cambios en las casillas se aplican al guardar.</span>
    </div>
</form>

<?php foreach ($niveles as $n): $hab = $n['habilitado'] === 'SI'; ?>
    <form method="post" id="fNivel<?= (int) $n['id_periodo'] ?>" class="d-none" data-confirmar="<?= $hab
        ? '¿Deshabilitar «' . e($n['nombre_periodo']) . '»? Sus asignaturas no estarán disponibles en ninguna carrera.'
        : '¿Habilitar «' . e($n['nombre_periodo']) . '»?' ?>">
        <?= campoCsrf() ?><input type="hidden" name="accion" value="estado_nivel">
        <input type="hidden" name="id_periodo" value="<?= (int) $n['id_periodo'] ?>">
        <input type="hidden" name="habilitado" value="<?= $hab ? 'NO' : 'SI' ?>">
    </form>
<?php endforeach; ?>

<script>
    document.querySelectorAll('.marcar-grupo').forEach((m) => {
        const items = document.querySelectorAll('input.' + m.dataset.grupo);
        const sync = () => { m.checked = items.length > 0 && [...items].every((i) => i.checked); };
        sync();
        m.addEventListener('change', () => items.forEach((i) => (i.checked = m.checked)));
        items.forEach((i) => i.addEventListener('change', sync));
    });
</script>
<?php finAdmin(); ?>
