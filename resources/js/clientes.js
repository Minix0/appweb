const form = document.getElementById('form-busqueda');
const contenedor = document.getElementById('tabla-clientes');

if (form && contenedor) {
    let temporizador;
    let controlador;

    const urlDeBusqueda = () => `${form.action}?${new URLSearchParams(new FormData(form))}`;

    const buscar = async (url) => {
        controlador?.abort();
        controlador = new AbortController();

        try {
            const respuesta = await fetch(url, {
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                signal: controlador.signal,
            });

            if (!respuesta.ok) {
                throw new Error(`HTTP ${respuesta.status}`);
            }

            contenedor.innerHTML = await respuesta.text();
            history.replaceState(null, '', url);
        } catch (error) {
            if (error.name !== 'AbortError') {
                contenedor.insertAdjacentHTML(
                    'afterbegin',
                    '<p class="mb-2 text-red-600">No se pudo actualizar la lista. Intenta de nuevo.</p>'
                );
            }
        }
    };

    form.addEventListener('input', () => {
        clearTimeout(temporizador);
        temporizador = setTimeout(() => buscar(urlDeBusqueda()), 300);
    });

    form.addEventListener('submit', (evento) => {
        evento.preventDefault();
        buscar(urlDeBusqueda());
    });

    // La paginación también se resuelve con Fetch
    contenedor.addEventListener('click', (evento) => {
        const enlace = evento.target.closest('nav a');
        if (enlace) {
            evento.preventDefault();
            buscar(enlace.href);
        }
    });
}

// Confirmación antes de desactivar o reactivar
document.addEventListener('submit', (evento) => {
    const mensaje = evento.target.dataset?.confirmar;

    if (mensaje && !window.confirm(mensaje)) {
        evento.preventDefault();
    }
});