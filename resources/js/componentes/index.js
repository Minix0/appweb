/**
 * Componentes JavaScript compartidos de AppWeb.
 * Se cargan una sola vez desde resources/js/app.js; los módulos pueden importar lo que necesiten.
 */
import { iniciarValidadores } from './validador';
import { iniciarConfirmaciones } from './modal-confirmacion';
import { iniciarTablas } from './tabla-busqueda';

export { http, ErrorHttp, esAborto } from './http';
export { validarCampo, validarFormulario, registrarRegla } from './validador';
export { confirmar } from './modal-confirmacion';
export { TablaBusqueda } from './tabla-busqueda';

const iniciar = () => {
    iniciarValidadores();
    iniciarConfirmaciones();
    iniciarTablas();
};

document.readyState === 'loading' ? document.addEventListener('DOMContentLoaded', iniciar) : iniciar();
