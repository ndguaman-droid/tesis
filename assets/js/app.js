/* =========================================================
   Comportamientos comunes de los formularios ISTMS
   - data-solo="numeros"  : solo admite dígitos
   - data-solo="letras"   : solo letras (con tildes/ñ) y espacios, en mayúsculas
   - data-solo="decimal"  : números con punto decimal
   - data-mayus           : convierte a mayúsculas
   - data-confirmar="..." : pide confirmación antes de enviar un formulario
========================================================= */
(function () {
    'use strict';

    const filtros = {
        numeros: (v) => v.replace(/\D+/g, ''),
        letras: (v) => v.toUpperCase().replace(/[^A-ZÁÉÍÓÚÜÑ ]+/g, '').replace(/\s{2,}/g, ' ').replace(/^\s+/, ''),
        decimal: (v) => {
            v = v.replace(',', '.').replace(/[^\d.]+/g, '');
            const p = v.split('.');
            return p.length > 2 ? p[0] + '.' + p.slice(1).join('') : v;
        },
    };

    document.addEventListener('input', (ev) => {
        const el = ev.target;
        if (!(el instanceof HTMLInputElement || el instanceof HTMLTextAreaElement)) return;
        const tipo = el.dataset.solo;
        let v = el.value;
        if (tipo && filtros[tipo]) v = filtros[tipo](v);
        if (el.hasAttribute('data-mayus')) v = v.toUpperCase();
        if (v !== el.value) {
            const pos = el.selectionStart - (el.value.length - v.length);
            el.value = v;
            try { el.setSelectionRange(pos, pos); } catch (e) { /* type=email/number */ }
        }
    });

    // Evita pegar texto no válido en campos numéricos
    document.addEventListener('keypress', (ev) => {
        const el = ev.target;
        if (el instanceof HTMLInputElement && el.dataset.solo === 'numeros' && ev.key.length === 1 && !/\d/.test(ev.key)) {
            ev.preventDefault();
        }
    });

    document.addEventListener('submit', (ev) => {
        const f = ev.target;
        if (f.dataset.confirmar && !window.confirm(f.dataset.confirmar)) {
            ev.preventDefault();
        }
    });

    // Campos que se muestran solo si otro tiene cierto valor: data-mostrar-si="nombre=valor"
    function actualizarCondicionales() {
        document.querySelectorAll('[data-mostrar-si]').forEach((bloque) => {
            const [nombre, valor] = bloque.dataset.mostrarSi.split('=');
            const campo = document.querySelector('[name="' + nombre + '"]:checked, select[name="' + nombre + '"]');
            const visible = campo && campo.value === valor;
            bloque.classList.toggle('d-none', !visible);
            bloque.querySelectorAll('input, select, textarea').forEach((c) => {
                if (c.dataset.requeridoSi !== undefined) c.required = visible;
            });
        });
    }
    document.addEventListener('change', actualizarCondicionales);
    document.addEventListener('DOMContentLoaded', actualizarCondicionales);

    // Listas con «OTRO/OTRA/OTROS»: <select data-con-otro="OTRO"> + <input class="campo-otro">
    function actualizarOtro(sel) {
        const campo = sel.parentElement.querySelector('.campo-otro');
        if (!campo) return;
        const visible = sel.value !== '' && sel.value === sel.dataset.conOtro;
        campo.classList.toggle('d-none', !visible);
        campo.required = visible;
        if (!visible) campo.value = '';
    }
    document.addEventListener('change', (ev) => {
        if (ev.target.matches && ev.target.matches('select[data-con-otro]')) {
            actualizarOtro(ev.target);
            if (ev.target.value === ev.target.dataset.conOtro) {
                const c = ev.target.parentElement.querySelector('.campo-otro');
                if (c) c.focus();
            }
        }
    });
    document.addEventListener('DOMContentLoaded', () => {
        document.querySelectorAll('select[data-con-otro]').forEach((s) => {
            const c = s.parentElement.querySelector('.campo-otro');
            if (c && s.value === s.dataset.conOtro) { c.classList.remove('d-none'); c.required = true; }
        });
    });

    // Cantones dependientes de la provincia: <select data-cantones-de="id_select_provincia">
    window.ISTMS = window.ISTMS || {};
    window.ISTMS.enlazarCantones = function (cantones) {
        document.querySelectorAll('select[data-cantones-de]').forEach((selCanton) => {
            const selProv = document.getElementById(selCanton.dataset.cantonesDe);
            if (!selProv) return;
            const llenar = () => {
                const actual = selCanton.dataset.valor || selCanton.value;
                const lista = cantones[selProv.value] || [];
                selCanton.innerHTML = '<option value="">' + (lista.length ? 'Seleccione' : 'Primero elija la provincia') + '</option>';
                lista.forEach(([id, nombre]) => {
                    const o = new Option(nombre, id);
                    if (String(id) === String(actual)) o.selected = true;
                    selCanton.add(o);
                });
                selCanton.dataset.valor = '';
            };
            selProv.addEventListener('change', llenar);
            llenar();
        });
    };
})();
