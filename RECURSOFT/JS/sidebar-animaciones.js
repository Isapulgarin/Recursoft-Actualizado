
document.addEventListener('DOMContentLoaded', () => {
    const sidebar = document.querySelector('.sidebar-rs');

    if (!sidebar) return;

    const enlaces = sidebar.querySelectorAll('.sidebar-nav a.nav-link');

    // Identificar y marcar la sección activa
    function actualizarEnlaceActivo() {
        const paginaActual = window.location.pathname;

        enlaces.forEach(enlace => {
            const url = enlace.getAttribute('href');

            if (!url || url === '#') return;

            const destino = new URL(url, window.location.href);

            enlace.classList.toggle(
                'active',
                destino.pathname === paginaActual
            );
        });
    }

    actualizarEnlaceActivo();

    // Animación al pasar el cursor
    enlaces.forEach((enlace, index) => {
        enlace.style.animationDelay = `${index * 0.06}s`;
    });

    // Animación al abrir el menú móvil
    sidebar.addEventListener('show.bs.offcanvas', () => {
        sidebar.classList.remove('sidebar-animado');

        requestAnimationFrame(() => {
            sidebar.classList.add('sidebar-animado');
        });
    });
});
