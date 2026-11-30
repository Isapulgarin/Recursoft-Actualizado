/**
 * Buscador en tiempo real (sin recargar la página).
 * Filtra las filas de la tabla mientras se escribe y al cambiar los selectores del filtro.
 * Se activa en: input[type=search], input[name="buscar"], input[data-buscador]
 * (categorías usa su propio buscador en categorias.js).
 */
document.addEventListener('DOMContentLoaded', () => {
    const norm = (t) => (t || '').toString().toLowerCase()
        .normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/\s+/g, ' ').trim();

    const inputs = document.querySelectorAll(
        'main input[type="search"], main input[name="buscar"], main input[data-buscador]'
    );

    inputs.forEach((input) => {
        if (input.id === 'buscarCategoria') return;

        // Tabla objetivo: data-buscador="#id" o la primera tabla que aparece después del input.
        let tabla = input.dataset.buscador ? document.querySelector(input.dataset.buscador) : null;
        if (!tabla) {
            tabla = [...document.querySelectorAll('main table')].find(
                (t) => input.compareDocumentPosition(t) & Node.DOCUMENT_POSITION_FOLLOWING
            );
        }
        if (!tabla || !tabla.tBodies[0]) return;

        const cuerpo = tabla.tBodies[0];
        const form = input.closest('form');
        const selects = form ? [...form.querySelectorAll('select')] : [];
        const columnas = tabla.querySelectorAll('thead th').length || 1;

        const filas = () => [...cuerpo.rows].filter((f) => !f.classList.contains('fila-sin-resultados')
            && !f.querySelector('td.empty-cell, td[colspan]'));

        const coincideSelect = (fila, select) => {
            const op = select.options[select.selectedIndex];
            if (!select.value || !op) return true;
            const etiqueta = norm(op.textContent);
            return [...fila.querySelectorAll('td, td *')].some(
                (el) => norm(el.childElementCount ? '' : el.textContent) === etiqueta
            ) || [...fila.cells].some((c) => norm(c.textContent) === etiqueta);
        };

        const filtrar = () => {
            const q = norm(input.value);
            let visibles = 0;
            filas().forEach((fila) => {
                const ok = norm(fila.textContent).includes(q) && selects.every((s) => coincideSelect(fila, s));
                fila.style.display = ok ? '' : 'none';
                if (ok) visibles++;
            });

            let vacio = cuerpo.querySelector('.fila-sin-resultados');
            if (visibles === 0 && filas().length > 0) {
                if (!vacio) {
                    vacio = document.createElement('tr');
                    vacio.className = 'fila-sin-resultados';
                    vacio.innerHTML = `<td colspan="${columnas}" class="text-center text-muted py-4">
                        <i class="bi bi-search d-block fs-3 mb-1"></i>No hay resultados para la búsqueda.</td>`;
                    cuerpo.appendChild(vacio);
                }
            } else if (vacio) {
                vacio.remove();
            }
        };

        let temporizador;
        input.addEventListener('input', () => {
            clearTimeout(temporizador);
            temporizador = setTimeout(filtrar, 80);
        });
        selects.forEach((s) => s.addEventListener('change', filtrar));

        // Enter no recarga la página: el filtro ya es instantáneo.
        input.addEventListener('keydown', (e) => { if (e.key === 'Enter') e.preventDefault(); });

        filtrar();
    });
});
