/**
 * Validador de formularios (lado del cliente).
 *
 * Uso en Blade: agrega `data-validar` al <form> y `data-regla` a cada campo.
 *
 *   <form method="POST" action="..." data-validar>
 *       <input name="nombre" data-regla="requerido|min:3|max:255" data-etiqueta="Nombre">
 *       <input name="telefono" data-regla="requerido|telefono">
 *       <input name="precio" data-regla="requerido|precio">
 *   </form>
 *
 * Reglas: requerido, email, cedula (cédula 11 dígitos o RNC 9), telefono (809/829/849 + 7 dígitos),
 *         numero, precio (número >= 0 con hasta 2 decimales), min:N, max:N, min_valor:N, max_valor:N.
 * Un atributo HTML `required` equivale a la regla `requerido`.
 *
 * Importante: esta validación mejora la experiencia, pero NO sustituye la del servidor
 * (FormRequest de Laravel), que sigue siendo la que manda.
 */

const soloDigitos = (v) => String(v).replace(/\D/g, '');
const vacio = (v) => v === null || v === undefined || String(v).trim() === '';

export const reglas = {
    requerido: (v, _p, campo) =>
        (campo.type === 'checkbox' ? !campo.checked : vacio(v)) ? 'Este campo es obligatorio.' : null,
    email: (v) => (!vacio(v) && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(v) ? 'Escribe un correo válido.' : null),
    cedula: (v) =>
        !vacio(v) && !/^(\d{11}|\d{9})$/.test(soloDigitos(v))
            ? 'Escribe una cédula (11 dígitos) o un RNC (9 dígitos).'
            : null,
    telefono: (v) =>
        !vacio(v) && !/^(809|829|849)\d{7}$/.test(soloDigitos(v))
            ? 'Escribe un teléfono dominicano: 809, 829 o 849 y 7 dígitos.'
            : null,
    numero: (v) => (!vacio(v) && Number.isNaN(Number(String(v).replace(/,/g, ''))) ? 'Escribe un número válido.' : null),
    precio: (v) => {
        if (vacio(v)) return null;
        const limpio = String(v).replace(/,/g, '');
        if (!/^\d+(\.\d{1,2})?$/.test(limpio)) return 'Escribe un monto válido, con máximo 2 decimales.';
        return null;
    },
    min: (v, p) => (!vacio(v) && String(v).trim().length < Number(p) ? `Escribe al menos ${p} caracteres.` : null),
    max: (v, p) => (!vacio(v) && String(v).trim().length > Number(p) ? `Escribe como máximo ${p} caracteres.` : null),
    min_valor: (v, p) => (!vacio(v) && Number(String(v).replace(/,/g, '')) < Number(p) ? `El valor mínimo es ${p}.` : null),
    max_valor: (v, p) => (!vacio(v) && Number(String(v).replace(/,/g, '')) > Number(p) ? `El valor máximo es ${p}.` : null),
};

/** Permite a cada módulo añadir reglas propias: registrarRegla('placa', (valor) => mensaje | null) */
export const registrarRegla = (nombre, funcion) => {
    reglas[nombre] = funcion;
};

const listaDeReglas = (campo) => {
    const lista = (campo.dataset.regla ?? '').split('|').filter(Boolean);
    if (campo.required && !lista.includes('requerido')) lista.unshift('requerido');
    return lista;
};

/** Devuelve el primer mensaje de error de un campo, o null si es válido. */
export function validarCampo(campo) {
    for (const texto of listaDeReglas(campo)) {
        const [nombre, parametro] = texto.split(':');
        const regla = reglas[nombre];
        if (!regla) continue;
        const mensaje = regla(campo.value, parametro, campo);
        if (mensaje) return mensaje;
    }
    return null;
}

const idError = (campo) => `${campo.id || campo.name}-error-cliente`;

function mostrarError(campo, mensaje) {
    limpiarError(campo);
    if (!mensaje) return;
    const aviso = document.createElement('p');
    aviso.id = idError(campo);
    aviso.className = 'mt-2 text-sm text-red-600';
    aviso.setAttribute('role', 'alert');
    aviso.textContent = mensaje;
    campo.insertAdjacentElement('afterend', aviso);
    campo.setAttribute('aria-invalid', 'true');
    const previos = (campo.getAttribute('aria-describedby') ?? '').split(' ').filter(Boolean);
    campo.setAttribute('aria-describedby', [...previos, aviso.id].join(' '));
}

function limpiarError(campo) {
    document.getElementById(idError(campo))?.remove();
    campo.removeAttribute('aria-invalid');
    const resto = (campo.getAttribute('aria-describedby') ?? '')
        .split(' ')
        .filter((id) => id && id !== idError(campo));
    resto.length ? campo.setAttribute('aria-describedby', resto.join(' ')) : campo.removeAttribute('aria-describedby');
}

/** Valida todo el formulario. Devuelve true si no hay errores y enfoca el primer campo inválido. */
export function validarFormulario(formulario) {
    let primero = null;
    for (const campo of formulario.querySelectorAll('input, select, textarea')) {
        if (campo.disabled || campo.type === 'hidden' || listaDeReglas(campo).length === 0) continue;
        const mensaje = validarCampo(campo);
        mostrarError(campo, mensaje);
        if (mensaje && !primero) primero = campo;
    }
    primero?.focus();
    return primero === null;
}

/** Activa la validación en un formulario (se llama sola para los que tienen data-validar). */
export function activarValidacion(formulario) {
    if (formulario.dataset.validarActivo) return;
    formulario.dataset.validarActivo = '1';
    formulario.noValidate = true; // reemplaza los globos del navegador por mensajes accesibles

    formulario.addEventListener('submit', (evento) => {
        if (!validarFormulario(formulario)) evento.preventDefault();
    });
    // Revalida al salir del campo; si ya tenía error, también mientras se escribe.
    formulario.addEventListener('focusout', (evento) => {
        const campo = evento.target;
        if (campo.matches?.('input, select, textarea') && listaDeReglas(campo).length) {
            mostrarError(campo, validarCampo(campo));
        }
    });
    formulario.addEventListener('input', (evento) => {
        const campo = evento.target;
        if (campo.getAttribute?.('aria-invalid') === 'true') mostrarError(campo, validarCampo(campo));
    });
}

export const iniciarValidadores = (raiz = document) =>
    raiz.querySelectorAll('form[data-validar]').forEach(activarValidacion);
