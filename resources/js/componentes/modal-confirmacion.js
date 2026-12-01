/**
 * Modal de confirmación accesible (usa <dialog>, que ya atrapa el foco y cierra con Esc).
 *
 * Desde JavaScript:
 *   if (await confirmar({ titulo: 'Desactivar cliente', mensaje: '¿Seguro?', peligro: true })) { ... }
 *
 * Desde Blade, sin escribir JS: pon `data-confirmar` en un <form>.
 *   <form method="POST" action="..." data-confirmar="¿Desactivar a Ana?"
 *         data-confirmar-titulo="Desactivar cliente" data-confirmar-boton="Desactivar" data-confirmar-peligro>
 */

let dialogo = null;

function crearDialogo() {
    const el = document.createElement('dialog');
    el.className = 'modal-confirmacion';
    el.setAttribute('aria-labelledby', 'modal-confirmacion-titulo');
    el.setAttribute('aria-describedby', 'modal-confirmacion-mensaje');
    el.innerHTML = `
        <form method="dialog" class="modal-confirmacion__cuerpo">
            <h2 id="modal-confirmacion-titulo" class="modal-confirmacion__titulo"></h2>
            <p id="modal-confirmacion-mensaje" class="modal-confirmacion__mensaje"></p>
            <div class="modal-confirmacion__acciones">
                <button type="submit" value="cancelar" class="btn btn-secundario" data-cancelar></button>
                <button type="submit" value="confirmar" class="btn btn-primario" data-aceptar></button>
            </div>
        </form>`;
    document.body.appendChild(el);
    return el;
}

export function confirmar({
    titulo = 'Confirmar acción',
    mensaje = '¿Deseas continuar?',
    textoConfirmar = 'Confirmar',
    textoCancelar = 'Cancelar',
    peligro = false,
} = {}) {
    dialogo ??= crearDialogo();

    // Sin soporte de <dialog> (navegadores muy viejos) se usa el cuadro nativo.
    if (typeof dialogo.showModal !== 'function') return Promise.resolve(window.confirm(mensaje));

    const previo = document.activeElement;
    dialogo.querySelector('.modal-confirmacion__titulo').textContent = titulo;
    dialogo.querySelector('.modal-confirmacion__mensaje').textContent = mensaje;
    dialogo.querySelector('[data-cancelar]').textContent = textoCancelar;
    const aceptar = dialogo.querySelector('[data-aceptar]');
    aceptar.textContent = textoConfirmar;
    aceptar.classList.toggle('btn-peligro', peligro);
    aceptar.classList.toggle('btn-primario', !peligro);

    return new Promise((resolver) => {
        dialogo.addEventListener(
            'close',
            () => {
                previo?.focus?.();
                resolver(dialogo.returnValue === 'confirmar');
            },
            { once: true }
        );
        dialogo.returnValue = 'cancelar'; // Esc o clic fuera = cancelar
        dialogo.showModal();
        // Foco en "Cancelar": evita confirmar una acción destructiva por error con Enter.
        dialogo.querySelector('[data-cancelar]').focus();
    });
}

/** Intercepta los formularios con data-confirmar. */
export function iniciarConfirmaciones() {
    if (document.documentElement.dataset.confirmacionesActivas) return;
    document.documentElement.dataset.confirmacionesActivas = '1';

    document.addEventListener('submit', async (evento) => {
        const formulario = evento.target;
        const mensaje = formulario.dataset?.confirmar;
        if (!mensaje || formulario.dataset.confirmado === '1' || evento.defaultPrevented) return;

        evento.preventDefault();
        const aceptado = await confirmar({
            titulo: formulario.dataset.confirmarTitulo ?? 'Confirmar acción',
            mensaje,
            textoConfirmar: formulario.dataset.confirmarBoton ?? 'Confirmar',
            peligro: 'confirmarPeligro' in formulario.dataset,
        });

        if (aceptado) {
            formulario.dataset.confirmado = '1';
            formulario.requestSubmit(evento.submitter ?? undefined);
        }
    });
}
