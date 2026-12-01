/**
 * Envoltorio de fetch compartido.
 *
 *   import { http } from './componentes/http';
 *   const datos = await http.get('/reportes/datos', { parametros: { desde: '2026-01-01' } });
 *   await http.patch(`/solicitudes/${id}/estado`, { datos: { estado: 'finalizada' } });
 *   const fragmento = await http.html('/clientes?q=ana');   // devuelve HTML (texto)
 *
 * - Agrega el token CSRF de <meta name="csrf-token"> y los encabezados que Laravel espera.
 * - Convierte las respuestas con error en `ErrorHttp` con un mensaje en español.
 * - Los errores de validación de Laravel (422) quedan en `error.errores`.
 */

export class ErrorHttp extends Error {
    constructor(estado, mensaje, errores = {}, cuerpo = null) {
        super(mensaje);
        this.name = 'ErrorHttp';
        this.estado = estado;
        this.errores = errores;
        this.cuerpo = cuerpo;
    }
}

const MENSAJES = {
    401: 'Tu sesión terminó. Vuelve a iniciar sesión.',
    403: 'No tienes permiso para realizar esta acción.',
    404: 'No se encontró lo que buscabas.',
    419: 'La página caducó. Recárgala e intenta de nuevo.',
    422: 'Hay datos que corregir.',
    429: 'Demasiados intentos. Espera un momento.',
    500: 'Ocurrió un error en el servidor. Intenta de nuevo.',
};

const token = () => document.querySelector('meta[name="csrf-token"]')?.content ?? '';

/** true si el error viene de cancelar una petición (AbortController). */
export const esAborto = (error) => error?.name === 'AbortError';

const conParametros = (url, parametros) => {
    if (!parametros) return url;
    const consulta = new URLSearchParams(
        Object.entries(parametros).filter(([, v]) => v !== undefined && v !== null && v !== '')
    ).toString();
    if (!consulta) return url;
    return url + (url.includes('?') ? '&' : '?') + consulta;
};

async function solicitar(metodo, url, { datos, parametros, senal, tipo = 'auto' } = {}) {
    const encabezados = {
        'X-Requested-With': 'XMLHttpRequest',
        'X-CSRF-TOKEN': token(),
        Accept: tipo === 'html' ? 'text/html' : 'application/json, text/html;q=0.8',
    };
    const opciones = { method: metodo, headers: encabezados, signal: senal, credentials: 'same-origin' };

    if (datos !== undefined) {
        if (datos instanceof FormData) {
            opciones.body = datos;
        } else {
            encabezados['Content-Type'] = 'application/json';
            opciones.body = JSON.stringify(datos);
        }
    }

    let respuesta;
    try {
        respuesta = await fetch(conParametros(url, parametros), opciones);
    } catch (error) {
        if (esAborto(error)) throw error;
        throw new ErrorHttp(0, 'No se pudo conectar con el servidor. Revisa tu conexión.');
    }

    const esJson = (respuesta.headers.get('content-type') ?? '').includes('json');
    const cuerpo = tipo === 'html' || !esJson ? await respuesta.text() : await respuesta.json();

    if (!respuesta.ok) {
        const mensaje = (esJson && cuerpo?.message) || MENSAJES[respuesta.status] || `Error ${respuesta.status}.`;
        throw new ErrorHttp(respuesta.status, respuesta.status === 422 ? MENSAJES[422] : mensaje, esJson ? (cuerpo?.errors ?? {}) : {}, cuerpo);
    }

    return cuerpo;
}

export const http = {
    get: (url, opciones) => solicitar('GET', url, opciones),
    html: (url, opciones) => solicitar('GET', url, { ...opciones, tipo: 'html' }),
    post: (url, opciones) => solicitar('POST', url, opciones),
    put: (url, opciones) => solicitar('PUT', url, opciones),
    patch: (url, opciones) => solicitar('PATCH', url, opciones),
    delete: (url, opciones) => solicitar('DELETE', url, opciones),
};
