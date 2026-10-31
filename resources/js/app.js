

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

// Aparición suave al hacer scroll
try {
    const items = document.querySelectorAll('[data-revela]');
    if ('IntersectionObserver' in window && items.length) {
        document.documentElement.classList.add('js');
        const obs = new IntersectionObserver((es) => es.forEach((e) => {
            if (e.isIntersecting) { e.target.classList.add('visto'); obs.unobserve(e.target); }
        }), { threshold: 0.12 });
        items.forEach((el) => obs.observe(el));
    }
} catch (e) { /* sin animación de scroll */ }
