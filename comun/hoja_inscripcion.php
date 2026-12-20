<?php
declare(strict_types=1);

/**
 * Hoja de inscripción (la ve el postulante y la Secretaría)
 * $ins debe traer carrera, nombre_pais, provincia y canton (ver exigirPostulante / admin).
 */

function hojaInscripcion(array $ins): void
{
    $id = (int) ($ins['id_inscripcion'] ?? $ins['id_inscipcion']);
    $fila = fn(string $t, $v) => '<tr><th>' . e($t) . '</th><td>' . e(($v === null || $v === '') ? '—' : $v) . '</td></tr>';
    $ubic = implode(' / ', array_filter([mb_strtoupper((string) $ins['nombre_pais']), mb_strtoupper((string) ($ins['provincia'] ?? '')), $ins['canton'] ?? '']));
    ?>
<section class="hoja">
    <div class="hoja-cabecera">
        <img src="<?= url('assets/img/logo2.png') ?>" alt="" class="hoja-logo">
        <div>
            <div class="hoja-inst"><?= INSTITUTO ?></div>
            <div class="hoja-titulo">HOJA DE INSCRIPCIÓN — ASPIRANTE NUEVO</div>
            <div class="hoja-sub">N.º <?= str_pad((string) $id, 6, '0', STR_PAD_LEFT) ?> · Registrada: <?= e(fechaHora($ins['dt'])) ?></div>
        </div>
    </div>
    <div class="hoja-cuerpo">
        <img src="<?= url('archivo.php?tipo=foto&id=' . $id) ?>" class="hoja-foto" alt="Fotografía">
        <div class="flex-grow-1">
            <div class="hoja-nombre"><?= e(nombreCompleto($ins)) ?></div>
            <table class="hoja-tabla">
                <?= $fila('Documento', (TIPOS_DOC[$ins['tipo_documento']] ?? $ins['tipo_documento']) . ': ' . $ins['numero_documento']) ?>
                <?= $fila('Fecha de nacimiento', date('d/m/Y', strtotime($ins['fecha_nacimento']))) ?>
                <?= $fila('Género', $ins['genero']) ?>
                <?php if (!empty($ins['carrera'])): ?><?= $fila('Carrera', $ins['carrera']) ?><?php endif; ?>
                <?= $fila('Estado', ESTADOS_INSCRIPCION[$ins['estado']][0] ?? $ins['estado']) ?>
            </table>
        </div>
    </div>
    <h3 class="hoja-seccion">Residencia y contacto</h3>
    <table class="hoja-tabla">
        <?= $fila('País / Provincia / Cantón', $ubic) ?>
        <?= $fila('Dirección', $ins['direccion']) ?>
        <?= $fila('Celular / Teléfono fijo', $ins['telefono_celular'] . ($ins['telefono_fijo'] ? ' / ' . $ins['telefono_fijo'] : '')) ?>
        <?= $fila('Correo electrónico', $ins['correo']) ?>
    </table>
    <h3 class="hoja-seccion">Persona de referencia</h3>
    <table class="hoja-tabla">
        <?= $fila('Nombre', $ins['nombre_referencia']) ?>
        <?= $fila('Parentesco', $ins['parentesco']) ?>
        <?= $fila('Celular / Teléfono', $ins['celular_referencia'] . ($ins['telefono_referencia'] ? ' / ' . $ins['telefono_referencia'] : '')) ?>
        <?= $fila('Dirección', $ins['referencia_direccion']) ?>
    </table>
    <h3 class="hoja-seccion">Documentos y autorización</h3>
    <table class="hoja-tabla">
        <tr><th>Comprobante de pago</th><td><a href="<?= url('archivo.php?tipo=comprobante&id=' . $id) ?>" target="_blank" rel="noopener">Ver comprobante</a></td></tr>
        <?= $fila('Uso de datos personales', $ins['acepta_datos'] ? 'Autorizado el ' . fechaHora($ins['fecha_acepta']) : 'No registrado') ?>
        <?php if ($ins['nota_examen'] !== null): ?><?= $fila('Nota del examen de admisión', number_format((float) $ins['nota_examen'], 2)) ?><?php endif; ?>
    </table>
    <div class="hoja-firma"><div>______________________________<br>Firma del aspirante</div></div>
</section>
<?php
}
