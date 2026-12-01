# Componentes JavaScript compartidos

Viven en `resources/js/componentes/` y se cargan solos desde `app.js`. No hace falta importar nada para los atributos `data-*`.

| Necesito… | Cómo |
| --- | --- |
| Validar un formulario | `<form data-validar>` y en cada campo `data-regla="requerido\|telefono"`. Reglas: `requerido`, `email`, `cedula`, `telefono`, `numero`, `precio`, `min:N`, `max:N`, `min_valor:N`, `max_valor:N`. Reglas nuevas: `registrarRegla('nombre', (valor) => mensaje o null)`. |
| Confirmar antes de enviar | `<form data-confirmar="¿Seguro?" data-confirmar-titulo="Título" data-confirmar-boton="Desactivar" data-confirmar-peligro>` |
| Confirmar desde JS | `if (await confirmar({ titulo, mensaje, peligro: true })) { … }` |
| Tabla con búsqueda/filtros/paginación | `new TablaBusqueda({ formulario: '#filtros', contenedor: '#tabla' })`. El controlador devuelve solo el fragmento con `if ($request->ajax()) return view('modulo._tabla', …)`. |
| Llamar al servidor | `http.get(url, { parametros })`, `http.post(url, { datos })`, `http.patch(...)`, `http.html(url)`. Añade el CSRF y devuelve `ErrorHttp` con mensaje en español (`error.errores` trae los 422 de Laravel). |

Notas:
- La validación del navegador no reemplaza la del servidor (`FormRequest`).
- Las clases visuales reutilizables están en `resources/css/app.css`: `btn`, `btn-primario`, `btn-secundario`, `btn-peligro`, `tarjeta`, `tabla-datos`, `insignia-{estado}`, `campo`, `alerta-ok`.
- Cada página puede poner su título con `<x-app-layout titulo="Mi módulo">`.
