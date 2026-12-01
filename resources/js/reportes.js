/**
 * Gráficos del módulo de reportes (Chart.js).
 * Los datos los entrega el servidor dentro de <script id="datos-reportes">; las tablas HTML
 * de la página muestran los mismos números como alternativa de texto.
 */
import {
    BarController, BarElement, CategoryScale, Chart, Legend, LinearScale, Tooltip,
} from 'chart.js';

Chart.register(BarController, BarElement, CategoryScale, LinearScale, Tooltip, Legend);

// Paleta validada (ver docs/): azul, naranja, aqua, amarillo, en orden fijo.
const COLOR = {
    pendiente: '#257de0',
    en_proceso: '#f47230',
    finalizada: '#00b894',
    en_espera: '#f2a600',
    serie: '#257de0',
};
const TEXTO = '#666666';
const REJILLA = '#ececec';

Chart.defaults.font.family = 'Figtree, ui-sans-serif, system-ui, sans-serif';
Chart.defaults.color = TEXTO;

const leerDatos = () => {
    const nodo = document.getElementById('datos-reportes');
    return nodo ? JSON.parse(nodo.textContent) : null;
};

const escalaEnteros = (apilada = false) => ({
    beginAtZero: true,
    stacked: apilada,
    ticks: { precision: 0 },
    grid: { color: REJILLA },
    border: { display: false },
});

const opcionesBase = (extra = {}) => ({
    indexAxis: 'y',
    responsive: true,
    maintainAspectRatio: false,
    plugins: { legend: { display: false }, ...extra.plugins },
    scales: {
        x: escalaEnteros(extra.apilada),
        y: { stacked: extra.apilada, grid: { display: false }, border: { display: false } },
    },
});

function graficoEstados(datos) {
    const lienzo = document.getElementById('grafico-estados');
    if (!lienzo) return;
    const claves = Object.keys(datos.estados);
    new Chart(lienzo, {
        type: 'bar',
        data: {
            labels: claves.map((c) => datos.estados[c]),
            datasets: [{
                data: claves.map((c) => datos.reporte.por_estado[c]),
                backgroundColor: claves.map((c) => COLOR[c]),
                borderRadius: 4,
                maxBarThickness: 28,
            }],
        },
        options: opcionesBase({
            plugins: { tooltip: { callbacks: { label: (c) => ` ${c.parsed.x} solicitudes` } } },
        }),
    });
}

function graficoServicios(datos) {
    const lienzo = document.getElementById('grafico-servicios');
    if (!lienzo) return;
    const filas = datos.reporte.servicios_top;
    new Chart(lienzo, {
        type: 'bar',
        data: {
            labels: filas.map((f) => f.nombre),
            datasets: [{ data: filas.map((f) => f.total), backgroundColor: COLOR.serie, borderRadius: 4, maxBarThickness: 28 }],
        },
        options: opcionesBase({
            plugins: { tooltip: { callbacks: { label: (c) => ` ${c.parsed.x} solicitudes` } } },
        }),
    });
}

function graficoEmpleados(datos) {
    const lienzo = document.getElementById('grafico-empleados');
    if (!lienzo) return;
    const filas = datos.reporte.empleados;
    new Chart(lienzo, {
        type: 'bar',
        data: {
            labels: filas.map((f) => f.nombre),
            datasets: [
                { label: 'Finalizadas', data: filas.map((f) => f.finalizadas), backgroundColor: COLOR.finalizada, borderRadius: 4, maxBarThickness: 28 },
                { label: 'En curso', data: filas.map((f) => f.activas), backgroundColor: COLOR.pendiente, borderRadius: 4, maxBarThickness: 28 },
            ],
        },
        options: opcionesBase({
            apilada: true,
            plugins: {
                legend: { display: true, position: 'bottom', labels: { usePointStyle: true, boxWidth: 8 } },
                tooltip: { mode: 'index', intersect: false },
            },
        }),
    });
}

const datos = leerDatos();
if (datos) {
    graficoEstados(datos);
    graficoServicios(datos);
    graficoEmpleados(datos);
}
