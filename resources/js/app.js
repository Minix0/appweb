import Alpine from 'alpinejs';

window.Alpine = Alpine;

Alpine.start();

import './componentes';
import './clientes';
import './solicitudes';

// Los gráficos de reportes (Chart.js) solo se descargan en esa página.
if (document.getElementById('reportes')) {
    import('./reportes');
}
