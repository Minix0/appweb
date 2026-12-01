// Búsqueda en vivo, paginación y confirmaciones del módulo de clientes.
// La lógica vive ahora en los componentes compartidos (resources/js/componentes).
import { TablaBusqueda } from './componentes';

new TablaBusqueda({ formulario: '#form-busqueda', contenedor: '#tabla-clientes' });
