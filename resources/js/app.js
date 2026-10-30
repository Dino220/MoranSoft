

import Alpine from 'alpinejs';

window.Alpine = Alpine;

Alpine.start();

// Evita envíos dobles: al enviar un formulario se desactivan sus botones y se avisa que está guardando.
document.addEventListener('submit', (evento) => {
    const formulario = evento.target;

    if (evento.defaultPrevented || !(formulario instanceof HTMLFormElement)) {
        return;
    }

    setTimeout(() => {
        formulario.querySelectorAll('button:not([type="button"])').forEach((boton) => {
            boton.disabled = true;
            boton.setAttribute('aria-busy', 'true');
        });
    }, 0);
});

// Si el usuario vuelve con "atrás", los botones deben quedar activos otra vez.
window.addEventListener('pageshow', (evento) => {
    if (evento.persisted) {
        document.querySelectorAll('button[aria-busy="true"]').forEach((boton) => {
            boton.disabled = false;
            boton.removeAttribute('aria-busy');
        });
    }
});
