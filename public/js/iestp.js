/*
 * Interacciones comunes del sistema (sin dependencias, salvo Bootstrap que ya trae AdminLTE).
 *  1. Las notificaciones (toasts) se ocultan solas; se pausan mientras el mouse está encima.
 *  2. Al enviar un formulario POST, su botón muestra «Procesando…» y se bloquea: evita el doble
 *     envío (doble registro, error 419). No actúa si otro script canceló el envío (p. ej. confirm()).
 *  3. Mostrar/ocultar contraseña y aviso de Bloq Mayús en los campos marcados.
 */
(() => {
    'use strict';

    // ---------------------------------------------------------------- 1. Notificaciones
    const iniciarToasts = () => {
        document.querySelectorAll('.toast[data-autocierre]').forEach((el) => {
            const espera = Number(el.dataset.autocierre) || 6000;
            let temporizador = null;
            const ocultar = () => {
                if (window.bootstrap?.Toast) {
                    window.bootstrap.Toast.getOrCreateInstance(el, { autohide: false }).hide();
                } else {
                    el.remove();
                }
            };
            const programar = () => { temporizador = window.setTimeout(ocultar, espera); };
            el.addEventListener('mouseenter', () => window.clearTimeout(temporizador));
            el.addEventListener('mouseleave', programar);
            el.addEventListener('hidden.bs.toast', () => el.remove());
            programar();
        });
    };

    // ---------------------------------------------------------------- 2. Botones con estado de carga
    document.addEventListener('submit', (evento) => {
        const form = evento.target;
        if (evento.defaultPrevented || !(form instanceof HTMLFormElement)) return;
        if (form.method.toLowerCase() !== 'post' || form.target === '_blank' || form.hasAttribute('data-sin-carga')) return;

        const boton = evento.submitter || form.querySelector('[type="submit"]');
        if (!boton || boton.disabled) return;

        // Se bloquea en el siguiente ciclo: así el navegador aún envía el name/value del botón pulsado.
        window.setTimeout(() => {
            boton.dataset.htmlOriginal = boton.innerHTML;
            boton.disabled = true;
            boton.innerHTML = '<span class="spinner-border spinner-border-sm me-1" aria-hidden="true"></span>'
                + (boton.dataset.cargando || 'Procesando…');
        }, 0);
    });

    // Si el usuario vuelve con «Atrás», el navegador puede restaurar la página con el botón bloqueado.
    window.addEventListener('pageshow', (evento) => {
        if (!evento.persisted) return;
        document.querySelectorAll('button[data-html-original]').forEach((boton) => {
            boton.innerHTML = boton.dataset.htmlOriginal;
            boton.disabled = false;
            delete boton.dataset.htmlOriginal;
        });
    });

    // ---------------------------------------------------------------- 3. Campos de contraseña
    const iniciarContrasenas = () => {
        document.querySelectorAll('[data-ver-contrasena]').forEach((boton) => {
            const campo = document.getElementById(boton.dataset.verContrasena);
            if (!campo) return;
            boton.addEventListener('click', () => {
                const visible = campo.type === 'text';
                campo.type = visible ? 'password' : 'text';
                boton.setAttribute('aria-pressed', String(!visible));
                boton.setAttribute('aria-label', visible ? 'Mostrar contraseña' : 'Ocultar contraseña');
                boton.querySelector('.bi')?.classList.toggle('bi-eye', visible);
                boton.querySelector('.bi')?.classList.toggle('bi-eye-slash', !visible);
            });
        });

        document.querySelectorAll('[data-aviso-mayus]').forEach((campo) => {
            const aviso = document.getElementById(campo.dataset.avisoMayus);
            if (!aviso) return;
            const revisar = (e) => {
                if (typeof e.getModifierState === 'function') {
                    aviso.classList.toggle('visible', e.getModifierState('CapsLock'));
                }
            };
            campo.addEventListener('keydown', revisar);
            campo.addEventListener('keyup', revisar);
            campo.addEventListener('blur', () => aviso.classList.remove('visible'));
        });
    };

    const alCargar = () => { iniciarToasts(); iniciarContrasenas(); };
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', alCargar);
    } else {
        alCargar();
    }
})();
