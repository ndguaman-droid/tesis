/* Registro de postulantes: validación y confirmación de datos */
(function () {
    const $ = (id) => document.getElementById(id);
    const doc = $('numero_documento');
    const letras = /^[A-ZÁÉÍÓÚÜÑ]+( [A-ZÁÉÍÓÚÜÑ]+)*$/;

    function cedulaValida(c) {
        if (!/^\d{10}$/.test(c)) return false;
        const prov = parseInt(c.substring(0, 2), 10);
        if (!((prov >= 1 && prov <= 24) || prov === 30) || parseInt(c[2], 10) >= 6) return false;
        let s = 0;
        for (let i = 0; i < 9; i++) { let d = parseInt(c[i], 10); if (i % 2 === 0) { d *= 2; if (d > 9) d -= 9; } s += d; }
        return (10 - (s % 10)) % 10 === parseInt(c[9], 10);
    }
    function ajustar() {
        const ced = $('tipo_documento').value === 'Cedula';
        document.querySelector('label[for="numero_documento"]').textContent = ced ? 'Número de cédula' : 'Número de pasaporte';
        if (ced) { doc.dataset.solo = 'numeros'; doc.maxLength = 10; doc.inputMode = 'numeric'; doc.value = doc.value.replace(/\D+/g, '').slice(0, 10); }
        else { delete doc.dataset.solo; doc.maxLength = 20; doc.inputMode = 'text'; }
        $('errorDocumento').textContent = ced ? 'Número de cédula no válido (10 dígitos).' : 'Pasaporte: 5 a 20 letras o números.';
    }
    $('tipo_documento').addEventListener('change', ajustar);
    doc.addEventListener('input', () => { if ($('tipo_documento').value !== 'Cedula') doc.value = doc.value.toUpperCase().replace(/[^A-Z0-9]/g, ''); });
    ajustar();

    const marcar = (el, ok) => { el.classList.toggle('is-invalid', !ok); return ok; };
    document.getElementById('formRegistro').addEventListener('input', (e) => e.target.classList.remove('is-invalid'));
    const modal = new bootstrap.Modal($('modalConfirmar'));

    $('btnRegistrar').addEventListener('click', () => {
        const v = (id) => $(id).value.trim();
        let ok = true;
        ok &= marcar(doc, $('tipo_documento').value === 'Cedula' ? cedulaValida(v('numero_documento')) : /^[A-Z0-9]{5,20}$/.test(v('numero_documento')));
        ok &= marcar($('nombre_1'), letras.test(v('nombre_1')));
        ok &= marcar($('apellido_1'), letras.test(v('apellido_1')));
        ok &= marcar($('nombre_2'), v('nombre_2') === '' || letras.test(v('nombre_2')));
        ok &= marcar($('apellido_2'), v('apellido_2') === '' || letras.test(v('apellido_2')));
        if (!ok) return;
        const tipo = $('tipo_documento').options[$('tipo_documento').selectedIndex].text;
        $('cDocumento').textContent = tipo + ': ' + v('numero_documento');
        $('cNombres').textContent = (v('nombre_1') + ' ' + v('nombre_2')).trim();
        $('cApellidos').textContent = (v('apellido_1') + ' ' + v('apellido_2')).trim();
        $('cUsuario').textContent = v('numero_documento');
        modal.show();
    });
    $('btnConfirmar').addEventListener('click', () => {
        $('btnConfirmar').disabled = true;
        $('confirmado').value = '1';
        $('formRegistro').submit();
    });
})();
