/* =========================================================
   Formulario de inscripción: validación, vista previa y envío
========================================================= */
(function () {
    'use strict';

    const form = document.getElementById('formInscripcion');
    if (!form) return;

    const $ = (id) => document.getElementById(id);
    const ECUADOR = '1';

    ISTMS.enlazarCantones(window.CANTONES || {});

    // ---------- Cédula ecuatoriana (módulo 10) ----------
    function cedulaValida(c) {
        if (!/^\d{10}$/.test(c)) return false;
        const prov = parseInt(c.substring(0, 2), 10);
        if (!((prov >= 1 && prov <= 24) || prov === 30) || parseInt(c[2], 10) >= 6) return false;
        let suma = 0;
        for (let i = 0; i < 9; i++) {
            let d = parseInt(c[i], 10);
            if (i % 2 === 0) { d *= 2; if (d > 9) d -= 9; }
            suma += d;
        }
        return (10 - (suma % 10)) % 10 === parseInt(c[9], 10);
    }

    // ---------- Tipo de documento ----------
    const doc = $('numero_documento');
    function ajustarDocumento() {
        const esCedula = $('tipo_documento').value === 'Cedula';
        if (esCedula) {
            doc.dataset.solo = 'numeros';
            doc.maxLength = 10;
            doc.inputMode = 'numeric';
            doc.value = doc.value.replace(/\D+/g, '').slice(0, 10);
            $('errorDocumento').textContent = 'Número de cédula no válido.';
        } else {
            delete doc.dataset.solo;
            doc.maxLength = 20;
            doc.inputMode = 'text';
            $('errorDocumento').textContent = 'Número de pasaporte no válido.';
        }
    }
    $('tipo_documento').addEventListener('change', ajustarDocumento);
    doc.addEventListener('input', () => {
        if ($('tipo_documento').value !== 'Cedula') doc.value = doc.value.toUpperCase().replace(/[^A-Z0-9]/g, '');
    });
    ajustarDocumento();

    // ---------- País: provincia y cantón solo para Ecuador ----------
    function ajustarPais() {
        const ec = $('id_pais').value === ECUADOR;
        document.querySelectorAll('.solo-ecuador').forEach((b) => b.classList.toggle('d-none', !ec));
        $('id_provincia').required = ec;
        $('id_canton').required = ec;
    }
    $('id_pais').addEventListener('change', ajustarPais);
    ajustarPais();

    // ---------- Miniatura de la foto ----------
    let fotoURL = null;
    $('imagen').addEventListener('change', () => {
        const f = $('imagen').files[0];
        if (fotoURL) URL.revokeObjectURL(fotoURL);
        fotoURL = f && /^image\/(jpeg|png)$/.test(f.type) ? URL.createObjectURL(f) : null;
        $('miniFoto').classList.toggle('d-none', !fotoURL);
        if (fotoURL) $('miniFoto').src = fotoURL;
    });

    // ---------- Validación ----------
    function marcar(el, ok) {
        el.classList.toggle('is-invalid', !ok);
        return ok;
    }

    function validar() {
        let ok = true;
        const ec = $('id_pais').value === ECUADOR;
        const v = (id) => $(id).value.trim();
        const letras = /^[A-ZÁÉÍÓÚÜÑ]+( [A-ZÁÉÍÓÚÜÑ]+)*$/;
        const celular = ec ? /^09\d{8}$/ : /^\d{7,15}$/;
        const fijo = /^\d{7,10}$/;

        // Documento
        const numero = v('numero_documento');
        ok &= marcar(doc, $('tipo_documento').value === 'Cedula' ? cedulaValida(numero) : /^[A-Z0-9]{5,20}$/.test(numero));

        // Nombres y apellidos
        ['nombre_1', 'apellido_1'].forEach((id) => { ok &= marcar($(id), letras.test(v(id))); });
        ['nombre_2', 'apellido_2'].forEach((id) => { ok &= marcar($(id), v(id) === '' || letras.test(v(id))); });
        ok &= marcar($('nombre_referencia'), letras.test(v('nombre_referencia')));

        // Fecha de nacimiento
        const fn = $('fecha_nacimento');
        ok &= marcar(fn, fn.value !== '' && fn.value >= fn.min && fn.value <= fn.max);

        // Listas
        ['genero', 'id_pais', 'parentesco'].forEach((id) => { ok &= marcar($(id), v(id) !== ''); });
        const parOtro = form.querySelector('input[name="parentesco_otro"]');
        if (parOtro && $('parentesco').value === $('parentesco').dataset.conOtro) {
            ok &= marcar(parOtro, parOtro.value.trim() !== '');
        }
        if (ec) {
            ok &= marcar($('id_provincia'), v('id_provincia') !== '');
            ok &= marcar($('id_canton'), v('id_canton') !== '');
        }
        ok &= marcar($('direccion'), v('direccion').length >= 5);

        // Teléfonos y correo
        ok &= marcar($('telefono_celular'), celular.test(v('telefono_celular')));
        ok &= marcar($('celular_referencia'), celular.test(v('celular_referencia')));
        ok &= marcar($('telefono_fijo'), v('telefono_fijo') === '' || fijo.test(v('telefono_fijo')));
        ok &= marcar($('telefono_referencia'), v('telefono_referencia') === '' || fijo.test(v('telefono_referencia')));
        ok &= marcar($('correo'), /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(v('correo')));

        // Archivos
        const foto = $('imagen').files[0];
        const fotoOk = !!foto && /^image\/(jpeg|png)$/.test(foto.type) && foto.size <= window.MAX_FOTO;
        $('errorImagen').textContent = foto && foto.size > window.MAX_FOTO ? 'La fotografía supera el tamaño máximo.' : 'Adjunte una fotografía JPG o PNG.';
        ok &= marcar($('imagen'), fotoOk);
        const pago = $('comprobante_pago').files[0];
        const pagoOk = !!pago && /^(image\/(jpeg|png)|application\/pdf)$/.test(pago.type) && pago.size <= window.MAX_DOC;
        $('errorPago').textContent = pago && pago.size > window.MAX_DOC ? 'El comprobante supera el tamaño máximo.' : 'Adjunte el comprobante (PDF, JPG o PNG).';
        ok &= marcar($('comprobante_pago'), pagoOk);

        ok &= marcar($('acepta_datos'), $('acepta_datos').checked);
        return !!ok;
    }

    // ---------- Vista previa ----------
    const texto = (id) => {
        const el = $(id);
        if (el.tagName === 'SELECT') return el.value ? el.options[el.selectedIndex].text.trim() : '';
        return el.value.trim();
    };
    const poner = (id, valor) => { $(id).textContent = valor || '—'; };
    const unir = (...xs) => xs.filter((x) => x && x !== '—').join(' / ') || '—';

    function llenarHoja() {
        poner('hNombre', [texto('nombre_1'), texto('nombre_2'), texto('apellido_1'), texto('apellido_2')].filter(Boolean).join(' '));
        poner('hDocumento', texto('tipo_documento') + ': ' + texto('numero_documento'));
        const [a, m, d] = $('fecha_nacimento').value.split('-');
        poner('hNacimiento', d + '/' + m + '/' + a);
        poner('hGenero', texto('genero'));
        const ec = $('id_pais').value === ECUADOR;
        poner('hUbicacion', ec ? unir(texto('id_pais'), texto('id_provincia'), texto('id_canton')) : texto('id_pais'));
        poner('hDireccion', texto('direccion'));
        poner('hTelefonos', unir(texto('telefono_celular'), texto('telefono_fijo')));
        poner('hCorreo', texto('correo'));
        poner('hRefNombre', texto('nombre_referencia'));
        const po = form.querySelector('input[name="parentesco_otro"]');
        poner('hRefParentesco', $('parentesco').value === $('parentesco').dataset.conOtro && po ? po.value.trim().toUpperCase() : texto('parentesco'));
        poner('hRefTelefonos', unir(texto('celular_referencia'), texto('telefono_referencia')));
        poner('hRefDireccion', texto('referencia_direccion'));
        poner('hArchivoFoto', $('imagen').files[0].name);
        poner('hArchivoPago', $('comprobante_pago').files[0].name);
        $('hFoto').src = fotoURL || '';
    }

    const modal = new bootstrap.Modal($('modalHoja'));

    $('btnRevisar').addEventListener('click', () => {
        if (!validar()) {
            const primero = form.querySelector('.is-invalid');
            if (primero) { primero.scrollIntoView({ behavior: 'smooth', block: 'center' }); primero.focus({ preventScroll: true }); }
            return;
        }
        llenarHoja();
        $('declaro').checked = false;
        $('btnEnviar').disabled = true;
        modal.show();
    });

    // Quita la marca de error al corregir
    form.addEventListener('input', (e) => e.target.classList.remove('is-invalid'));
    form.addEventListener('change', (e) => e.target.classList.remove('is-invalid'));

    $('declaro').addEventListener('change', () => { $('btnEnviar').disabled = !$('declaro').checked; });

    $('btnEnviar').addEventListener('click', () => {
        $('btnEnviar').disabled = true;
        $('btnEnviar').textContent = 'Enviando…';
        $('confirmado').value = '1';
        form.submit();
    });

    // Evita el envío con Enter sin pasar por la vista previa
    form.addEventListener('submit', (e) => { if ($('confirmado').value !== '1') { e.preventDefault(); $('btnRevisar').click(); } });
})();
