# Reporte de QA — GPM Registros v0

**Fecha:** 2026-11-18. **Rama:** `feat/registro-v0`. **Lanzamiento:** 23-nov-2026 (registro de Rock Legends).

Cinco agentes de QA trabajaron en paralelo, sin modificar el código de producción:

| Área | Método | Resultado |
|---|---|---|
| Registro público | Caja negra con curl contra el servidor local | 1 alto, 2 medios, 4 bajos |
| Panel y permisos | 73 pruebas en `tests/QA/Panel` | 14 fallan: 2 altos, 4 medios, 3 bajos |
| Seguridad y privacidad | Revisión de código y cabeceras | 1 crítico, 2 altos, 6 medios, 5 bajos |
| Importación y Excel | 72 pruebas en `tests/QA/Data` | 21 fallan: 3 altos, 4 medios, 7 bajos |
| Interfaz, accesibilidad y móvil | En vivo en el navegador a 320, 375 y 1280 px | 5 altos, 7 medios, 7 bajos |

**Verificación:**
- `tests/QA` da 35 fallos y 110 pruebas que pasan; cada fallo es un hallazgo confirmado.
- La suite principal sigue en verde: 119 pruebas.
- Se descartó un hallazgo de la caja negra ("maskedName siempre null"). Con una persona conocida no registrada, la búsqueda devuelve `Prueba C.` y `q•••@ejemplo.mx`, como se espera.

## Antes del 23 de noviembre

### Críticos y altos

| # | Hallazgo | Área | Arreglo propuesto |
|---|---|---|---|
| 1 | **Riesgo de que un PR desde un fork publique código en producción.** `build-production.yml` corre con `contents: write` sobre el código del PR y hace force-push a `production`. | Seguridad | Filtrar a `event == 'push'` del propio repositorio, proteger la rama y quitar `-f`. |
| 2 | **Mensajes de validación en inglés**, por ejemplo "The correo field must be a valid email address". | Interfaz | Instalar las traducciones al español (`lang/es`). |
| 3 | **El enlace del aviso de privacidad está vacío.** Se pide aceptar un aviso que no se puede leer. | Interfaz y legal | Que la app no arranque en producción sin `PRIVACY_NOTICE_URL`. **Necesito la URL del aviso.** |
| 4 | **Error 500 con traza de errores** al mandar `phone` como lista en la búsqueda. | Público | Validar que el campo sea texto antes de normalizarlo. |
| 5 | **Faltan cabeceras de seguridad** (anti-iframe, nosniff, HSTS, Referrer-Policy) y se expone `X-Powered-By`. | Seguridad | Middleware global con esas cabeceras y `expose_php=Off` en la guía. |
| 6 | **Una sola fecha mal formada en el CSV aborta toda la importación**, y la fecha vacía se convierte en "ahora". | Importación | Rechazar solo esa fila, aceptar fechas sin segundos y con AM/PM, y no aceptar fechas vacías. |
| 7 | **Origen escrito "csv" o "EXCEL" se descarta en silencio** y la persona queda sin boleto. | Importación | Comparar sin distinguir mayúsculas y reportar orígenes desconocidos en el análisis. |
| 8 | **Borrar un evento con boletos da error 500**, y cualquier operador puede borrar eventos. Lo mismo con estaciones y tipos de evento en uso. | Panel | Crear `EventPolicy`: solo el administrador borra, y nunca si hay boletos. Bloquear igual el borrado de estaciones y tipos en uso. |
| 9 | **El administrador puede desactivarse, quitarse el rol o borrarse a sí mismo**, y el sistema se queda sin administradores. | Panel | Impedirlo para el usuario actual y para el último administrador. |
| 10 | **Un error de "ya registrado" sigue en pantalla** después de cambiar a un número nuevo. | Interfaz | Limpiar los errores al cambiar el celular. |
| 11 | **El foco se pierde** al enviar, al tocar "Sí, soy yo" y cuando hay errores. | Interfaz | Mover el foco al primer campo con error o al primer campo que aparece. |
| 12 | **Con el texto al 200 % el formulario se desborda** y el folio se recorta. | Interfaz | `min-w-0`, `flex-wrap`, `break-words` y permitir que el folio se divida en líneas. |
| 13 | **Registrar a otra persona sabiendo solo su celular** ("Sí, soy yo"), con lo que se registra un consentimiento que esa persona no dio. | Seguridad y legal | Lo único que lo cierra de verdad es la verificación por código, planeada para la v1.2. Para el lanzamiento: no mostrar el correo enmascarado y limitar también por celular. **Decisión tuya.** |

### Medios que conviene hacer antes del lanzamiento

- **Búsqueda prematura al escribir "+52 1…" dígito por dígito.** Se busca un número equivocado y se gasta el límite de búsquedas. Arreglo: esperar un momento antes de buscar (debounce).
- **Mensajes técnicos sin opción de reintentar.** Si la búsqueda falla, se ve "Failed to fetch" o "Unexpected token '<'".
- **Alta manual de una persona nueva sin nombre.** El error no aparece junto al campo.
- **Respuestas Sí/No del alta manual** se guardan como "1"/"0" y así salen en el Excel.
- **Regla `per_sponsor` en el formulario.** Si un tipo de evento la trae por defecto, el formulario la rechaza.
- **Claves duplicadas en la plantilla de un tipo de evento.** Al crear un evento con esa plantilla, da error 500.
- **El importador registra un "aviso de privacidad aceptado" que la persona no dio en este sistema.** Arreglo: usar un tipo "origen histórico".
- **Ruta del panel con valor por defecto predecible** (`acceso-gpm`). Arreglo: sin valor por defecto en producción.
- **El borde de los campos tiene un contraste de 1.6:1** contra el panel; el mínimo es 3:1.
- **Exportaciones sobrantes:** 33 archivos `.xlsx` de prueba en `storage/app/private/exports`.

## Decisiones que te tocan

1. **Verificación por código.** Sin ella, alguien puede registrar el número de otra persona. ¿Lanzamos sin código y con el correo oculto, o adelantamos la verificación por código?
2. **Excel completo para operadores.** ¿Los operadores pueden descargar el Excel con todos los datos personales, o solo el administrador?
3. **Ventanas de registro que se tocan.** Si un evento cierra exactamente cuando abre otro, hoy se rechaza. ¿Se debería permitir?
4. **URL del aviso de privacidad** validado por el abogado.

## Bajos (para después del lanzamiento)

- **Folio en la búsqueda:** se muestra el último segmento real (`NRGY-••••-R0ZD`).
- **Panel visible:** el redirect de `/acceso-gpm/exportar/...` revela la ruta del panel a quien no tiene sesión.
- **Usuarios inválidos:** un rol inválido en la base da error 500 en lugar de 403.
- **Contraseñas:** `crear-admin` acepta contraseñas débiles como `password123`.
- **Importación:**
  - Un CSV guardado por Excel en español (con `;` o en Windows-1252) se rechaza con un mensaje que confunde.
  - El error de fecha sale en inglés y sin número de fila.
  - Una fecha imposible como 31/02 se desborda a marzo.
  - Al importar, los celulares repetidos dentro del mismo archivo se cuentan como "ya existían".
  - Algunas URLs de red social se limpian mal.
  - Un archivo de unas 2,000 filas puede acercarse a los 30 s de Plesk.
- **Excel:**
  - Aparece un apóstrofo visible en valores que empiezan con `- + @`.
  - Un texto de más de 32,767 caracteres rompe la exportación.
- **Accesibilidad:**
  - Los errores no están ligados a su campo (`aria-describedby`).
  - Falta `aria-required` en los obligatorios.
  - Las opciones tipo píldora no muestran el foco.
  - "Correo(opcional)" se lee sin espacio.
- **Operación:**
  - Falta `LOG_LEVEL` en la guía.
  - Los respaldos no van cifrados.
  - No hay plazos de retención de datos.
  - Hay que verificar la IP real detrás del proxy de Plesk.
  - El workflow `lint.yml` pide permisos de escritura sin necesitarlos.

## Lo que funcionó bien

- **Normalización del celular:** acepta todas las variantes; rechaza los números que empiezan con 0 o 1 y los de longitud incorrecta.
- **Envíos simultáneos:** el mismo número genera un solo boleto.
- **CSRF:** las peticiones sin token o con token falso dan 419.
- **XSS:** el texto con etiquetas se muestra escapado.
- **Errores 404:** slugs y UUID inválidos dan 404, nunca 500.
- **Panel oculto:** la ruta no aparece en el HTML, el JavaScript compilado ni `robots.txt`, y `/admin` da 404.
- **Permisos:** el administrador ve sus 21 páginas, el operador las 11 compartidas y recibe 403 en las 10 exclusivas, y los usuarios inactivos quedan fuera.
- **Boletos:** no se pueden editar ni borrar, y el alta manual respeta la regla de duplicado.
- **Formularios de eventos y preguntas:** se valida el traslape de fechas, las claves duplicadas y el bloqueo de clave y tipo cuando ya hay respuestas.
- **Exportación:** 3,000 boletos salen en 1.7 s, las fórmulas se neutralizan y se incluyen las preguntas archivadas.
- **Importación:** es idempotente y acepta CSV con y sin BOM, CRLF, comillas y columnas reordenadas.
- **Contraste y accesibilidad:** el contraste del texto cumple AA, la animación respeta `prefers-reduced-motion` y el registro se completa solo con teclado.

---

## Correcciones aplicadas (2026-11-18)

Cuatro agentes analizaron primero cada área sin tocar código. El coordinador revisó que las propuestas no chocaran y solo aplicó las de confianza alta; donde había riesgo, usó la alternativa más segura. Después, cuatro agentes las aplicaron en paralelo, con TDD y sin tocar los archivos de otra área.

**Verificación final:**

| Comprobación | Resultado |
|---|---|
| Suite principal, SQLite | 224 en verde |
| Suite principal, MySQL 8.4 | 224 en verde |
| `tests/QA` | 145 en verde, antes 35 fallos |
| `tsc` | sin errores |
| `npm run build` | correcto |

### Decisiones del dueño aplicadas

| # | Decisión | Estado |
|---|---|---|
| 1 | Lanzar sin verificación por código | La búsqueda ya no devuelve nada del correo, y el folio enmascarado ahora es `NRGY-••••-••QX`. |
| 2 | Solo el administrador descarga el Excel | El operador recibe 403 y no ve el botón. |
| 3 | Un evento abre solo después de que cierra el anterior | Ya funcionaba así; no se cambió nada. |
| 4 | Aviso de privacidad | Página propia en `/aviso-de-privacidad`, a nombre de Grupo Promomedios GPM, que cita https://gpmtuportal.com (`BRAND_SITE_URL`). |

### Críticos y altos

| # | Estado |
|---|---|
| 1 | El workflow solo publica en `production` un push a `main` del propio repositorio. Los permisos son mínimos y el token ya no queda en disco. Se conserva `push -f`. |
| 2 | Validación en español (`lang/es`). |
| 3 | Resuelto con el aviso propio. |
| 4 | `phone` como lista da 422. |
| 5 | Middleware global de cabeceras de seguridad, con HSTS de 7 días solo en https. |
| 6 y 7 | La importación rechaza fila por fila con un motivo en español. Acepta más formatos de fecha y el Origen sin distinguir mayúsculas, y avisa de las filas que quedarán sin boleto. |
| 8 | Políticas de borrado: nada en uso se borra, y solo el administrador borra eventos y patrocinadores. |
| 9 | El administrador no puede desactivarse, quitarse el rol ni borrarse, y nadie puede borrar al último administrador activo. |
| 10 a 12 | Errores que se limpian al cambiar el celular, foco que se mueve al primer campo con error y sin desbordes con el texto al 200 % en 320 px. |
| 13 | Mitigado por la decisión 1: el correo ya no se muestra y el folio se enmascara más. Solo la verificación por código lo cierra del todo. |

### Medios y bajos

Casi todos quedaron resueltos:
- Debounce en la búsqueda y mensajes de error con reintento.
- Contraste del borde de los campos.
- `aria-describedby` y `aria-required`.
- Foco visible en las opciones tipo píldora.
- Respuestas Sí/No guardadas como booleano.
- La regla `per_sponsor` en el formulario de evento.
- Las claves repetidas en la plantilla.
- El consentimiento `historical` en la importación, con su migración de datos.
- El CSV con `;` o Windows-1252.
- Los repetidos dentro del archivo.
- Las URLs de red social.
- Menos consultas por fila al importar.
- En el Excel: sin apóstrofo visible, sin fórmulas, con recorte a 32,767 y sin archivos sobrantes.
- Un rol inválido da 403 y ya no rompe la lista de usuarios.
- Contraseñas robustas en consola y en el panel.
- Un invitado recibe 404 en la exportación.
- `PANEL_PATH` es obligatoria en producción.
- Guía de despliegue ampliada.

### No aplicado a propósito

- **Publicar `production` sin force-push:** no se puede probar sin una corrida real. Queda para después del lanzamiento.
- **`config/trustedproxy.php`:** primero hay que comprobar en Plesk qué IP ve Laravel; el paso está en la guía.
- **Colores derivados por estación:** el panel y el texto siempre usan el azul por defecto. Corregirlo cambia la apariencia de todas las estaciones; queda para después del lanzamiento.
- **Pruebas de componentes JS:** no hay ejecutor de JS en el proyecto.
- **Datos ya importados en producción con fechas mal guardadas:** volver a importar no los corrige. La migración solo corrige los consentimientos.

### Pendiente del dueño

- **GitHub:**
  - Permisos de workflows en solo lectura.
  - Aprobación obligatoria para los PRs de forks.
  - Proteger la rama `production`.
- **Plesk:**
  - `PANEL_PATH` propia en el `.env`.
  - `expose_php = Off`.
  - Revisar las cabeceras con `curl -sI`.
  - Comparar la IP que ve Laravel con la IP real.
- **Fecha del merge:** el 19 o 20 de noviembre, para revisar la primera corrida de la Action antes del 23.
- **Aviso de privacidad, que revise el abogado:**
  - Quitar el párrafo de datos financieros, que este sistema no recaba.
  - Mencionar las respuestas del evento y la red social.
