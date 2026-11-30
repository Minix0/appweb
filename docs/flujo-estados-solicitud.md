# Flujo de estados de solicitudes

Los cambios se guardan en `historial` junto con el usuario que los realizó y la fecha. La creación registra el estado inicial `pendiente`.

| Estado actual | Cambios permitidos |
| --- | --- |
| Pendiente | En proceso, En espera |
| En proceso | En espera, Finalizada |
| En espera | En proceso, Finalizada |
| Finalizada | Ninguno |

Solo el administrador puede crear solicitudes y asignar o cambiar su responsable. Un empleado puede consultar y cambiar el estado de las solicitudes que tiene asignadas. Los filtros de la lista incluyen texto de cliente/servicio/descripción, estado, prioridad, empleado y rango de fechas; los resultados se limitan a las solicitudes del empleado autenticado.

Al asignar una solicitud, el empleado pasa a `ocupado`. Cuando ya no le quedan solicitudes activas (`pendiente`, `en_proceso` o `en_espera`), vuelve a `disponible`. `inactivo` se conserva hasta que un administrador lo reactive.
