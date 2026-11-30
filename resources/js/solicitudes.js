const formSolicitudes = document.getElementById('filtros-solicitudes');
const tablaSolicitudes = document.getElementById('tabla-solicitudes');

if (formSolicitudes && tablaSolicitudes) {
    let timer;
    let requestController;
    const urlActual = () => `${formSolicitudes.action}?${new URLSearchParams(new FormData(formSolicitudes))}`;
    const cargar = async (url) => {
        requestController?.abort();
        requestController = new AbortController();
        try {
            const response = await fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' }, signal: requestController.signal });
            if (!response.ok) throw new Error(`HTTP ${response.status}`);
            tablaSolicitudes.innerHTML = await response.text();
            history.replaceState(null, '', url);
        } catch (error) {
            if (error.name !== 'AbortError') tablaSolicitudes.insertAdjacentHTML('afterbegin', '<p class="mb-2 text-red-600">No se pudieron cargar las solicitudes. Intenta de nuevo.</p>');
        }
    };
    formSolicitudes.addEventListener('input', () => { clearTimeout(timer); timer = setTimeout(() => cargar(urlActual()), 300); });
    formSolicitudes.addEventListener('change', () => cargar(urlActual()));
    formSolicitudes.addEventListener('submit', (event) => { event.preventDefault(); cargar(urlActual()); });
    tablaSolicitudes.addEventListener('click', (event) => {
        const link = event.target.closest('nav a');
        if (link) { event.preventDefault(); cargar(link.href); }
    });
}
