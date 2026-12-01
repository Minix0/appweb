/**
 * Tabla con búsqueda y filtros dinámicos (sin recargar la página).
 *
 * El servidor devuelve solo el fragmento de la tabla cuando la petición es AJAX
 * (en el controlador: `if ($request->ajax()) return view('modulo._tabla', ...)`).
 *
 *   new TablaBusqueda({ formulario: '#filtros', contenedor: '#tabla' });
 *
 * o sin JS propio, con atributos en Blade:
 *   <form id="filtros" data-tabla-busqueda data-destino="#tabla"> ... </form>
 *   <div id="tabla">@include('modulo._tabla')</div>
 *
 * Qué hace: busca mientras se escribe (con retardo), aplica filtros al cambiar un <select>,
 * pagina sin recargar, cancela peticiones viejas, actualiza la URL y avisa los errores.
 */
import { http, esAborto } from './http';

export class TablaBusqueda {
    constructor({ formulario, contenedor, retardo = 300, alCargar = null }) {
        this.formulario = typeof formulario === 'string' ? document.querySelector(formulario) : formulario;
        this.contenedor = typeof contenedor === 'string' ? document.querySelector(contenedor) : contenedor;
        if (!this.formulario || !this.contenedor) return;

        this.retardo = retardo;
        this.alCargar = alCargar;
        this.temporizador = null;
        this.controlador = null;

        this.contenedor.setAttribute('aria-live', 'polite');

        this.formulario.addEventListener('input', (e) => {
            if (e.target.matches('select, input[type="date"]')) return; // los maneja 'change'
            this.programar();
        });
        this.formulario.addEventListener('change', () => this.cargar(this.urlActual()));
        this.formulario.addEventListener('submit', (e) => {
            e.preventDefault();
            this.cargar(this.urlActual());
        });
        this.contenedor.addEventListener('click', (e) => {
            const enlace = e.target.closest('nav a[href]');
            if (enlace) {
                e.preventDefault();
                this.cargar(enlace.href);
            }
        });
    }

    urlActual() {
        return `${this.formulario.action}?${new URLSearchParams(new FormData(this.formulario))}`;
    }

    programar() {
        clearTimeout(this.temporizador);
        this.temporizador = setTimeout(() => this.cargar(this.urlActual()), this.retardo);
    }

    async cargar(url) {
        clearTimeout(this.temporizador);
        this.controlador?.abort();
        this.controlador = new AbortController();
        this.contenedor.setAttribute('aria-busy', 'true');

        try {
            this.contenedor.innerHTML = await http.html(url, { senal: this.controlador.signal });
            history.replaceState(null, '', url);
            this.alCargar?.(this.contenedor);
        } catch (error) {
            if (!esAborto(error)) {
                this.contenedor.querySelector('[data-error-tabla]')?.remove();
                const aviso = document.createElement('p');
                aviso.dataset.errorTabla = '';
                aviso.setAttribute('role', 'alert');
                aviso.className = 'mb-2 text-red-600';
                aviso.textContent = `${error.message ?? 'No se pudo actualizar la lista.'} Intenta de nuevo.`;
                this.contenedor.prepend(aviso);
            }
        } finally {
            this.contenedor.removeAttribute('aria-busy');
        }
    }
}

export const iniciarTablas = (raiz = document) =>
    raiz.querySelectorAll('form[data-tabla-busqueda]').forEach((formulario) => {
        new TablaBusqueda({ formulario, contenedor: formulario.dataset.destino });
    });
