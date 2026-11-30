# Despliegue de GPM Registros en Plesk (IONOS)

El código vive en GitHub. Cada push a `main` corre las pruebas (CI) y, si pasan, una Action compila el frontend y publica la rama **`production`**. Plesk baja esa rama con **Laravel Toolkit**, así que el servidor **no necesita Node**.

## 1. Preparar Plesk (una sola vez)

1. **Dominio o subdominio** propio para el registro (por ejemplo `registro.<dominio-de-gpm>`). Que sea su propia suscripción o, como mínimo, su propio dominio con usuario del sistema propio, para aislarlo de Viva la Noticia y del sitio de GPM.
2. **PHP 8.3 (FPM)** para ese dominio. En *Configuración de PHP* limita `pm.max_children` (por ejemplo 8) para que un pico de registros no consuma el servidor.
3. **Base de datos MySQL** nueva (`gpm_registros`) con su propio usuario.
4. **HTTPS** con Let's Encrypt.
   - **Ocultar la versión de PHP:** en *Configuración de PHP → Directivas adicionales* agrega `expose_php = Off`. No se puede cambiar desde la app.
5. **Laravel Toolkit → Instalar aplicación desde Git:**
   - Repositorio: el de GitHub (agrega la *deploy key* que muestra Plesk en GitHub → Settings → Deploy keys, solo lectura).
   - Rama: `production`.
   - Document root: `public/`.
6. **Script de despliegue** (Laravel Toolkit → Deployment):

   ```bash
   composer install --no-dev --optimize-autoloader
   php artisan migrate --force
   php artisan storage:link
   php artisan optimize
   php artisan filament:optimize
   ```

7. **Programador de tareas:** activa el *Scheduler* en Laravel Toolkit (ejecuta `schedule:run` cada minuto).
8. **Webhook:** activa el despliegue automático para que cada push a `production` despliegue solo.

### Ajustes de GitHub (una sola vez)

- *Settings → Actions → General → Workflow permissions:* **Read repository contents and packages permissions**. Cada workflow pide por su cuenta solo lo que necesita.
- *Settings → Actions → General → Fork pull request workflows:* exigir aprobación para correr workflows de PRs externos.
- *Settings → Branches* (o *Rules*): protege la rama `production`: solo GitHub Actions puede hacer push, y nadie puede borrarla. No actives "Require linear history".
- La Action que publica `production` solo corre tras un **push a `main` del propio repositorio**; un PR, aunque venga de un fork con una rama llamada `main`, nunca publica.

## 2. Archivo `.env` de producción

```
APP_NAME="GPM Registros"
APP_ENV=production
APP_DEBUG=false
APP_URL=https://registro.<dominio>
APP_TIMEZONE=America/Mazatlan
APP_LOCALE=es

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_DATABASE=gpm_registros
DB_USERNAME=...
DB_PASSWORD=...

SESSION_DRIVER=database
SESSION_SECURE_COOKIE=true
QUEUE_CONNECTION=database
CACHE_STORE=database

PANEL_PATH=<ruta-secreta-del-panel>   # obligatoria: sin ella la app no arranca
PRIVACY_NOTICE_URL=   # vacío = aviso propio en /aviso-de-privacidad
PRIVACY_NOTICE_VERSION=2026-11
BRAND_SITE_URL=https://gpmtuportal.com

LOG_CHANNEL=daily
LOG_LEVEL=warning
LOG_DAILY_DAYS=14
```

Completa el `.env` **antes** de cualquier comando de artisan (incluido `php artisan key:generate`, que se corre una sola vez): si falta `PANEL_PATH` en producción, la aplicación no arranca y el despliegue falla con el mensaje "Falta PANEL_PATH en el .env de producción". Es a propósito, para no publicar el panel en una ruta conocida.

**`PANEL_PATH` no se comparte ni se publica**: es la entrada al panel. Usa una ruta propia, no la de ejemplo (`acceso-gpm`), y avisa a los administradores cuál es.

## 3. Primer arranque (por SSH)

```bash
php artisan db:seed --force          # NRGY 88.1 FM, La Mejor 104.1 FM y el tipo "Tributo musical"
php artisan registro:crear-admin tu-correo@gpm.mx "Tu Nombre"
```

Luego entra a `https://registro.<dominio>/<PANEL_PATH>` y:

1. En **Estaciones**, sube el logo de NRGY y ajusta sus colores y su WhatsApp.
2. En **Eventos**, crea *Rock Legends*: tipo *Tributo musical*, fecha 23-ene-2027, registro del 23-nov-2026 al 22-ene-2027, imagen del cartel y **Publicado**.
3. En **Importar históricos**, sube `registros_unicos.csv` y asigna los tributos de 2025 si los creaste como eventos pasados (sin publicar).

## 4. Ensayo antes de abrir

- [ ] Registrarse desde un celular real con un número nuevo.
- [ ] Intentar de nuevo con el mismo número: debe decir "Este número ya está registrado en este evento".
- [ ] Probar con un número de los importados: debe aparecer "¿Eres …?".
- [ ] Botón "Enviar por WhatsApp": abre el chat de la estación con el mensaje y el folio.
- [ ] En el panel: Boletos → **Descargar Excel**.
- [ ] `https://registro.<dominio>/admin` debe dar 404.
- [ ] Cabeceras de seguridad:

  ```bash
  curl -sI https://registro.<dominio>/
  ```

  Debe mostrar `Strict-Transport-Security`, `X-Frame-Options: SAMEORIGIN`, `X-Content-Type-Options: nosniff` y `Referrer-Policy`, y **no** debe mostrar `X-Powered-By`. HSTS empieza en una semana (`max-age=604800`); cuando HTTPS lleve unos días estable, se puede subir a un año en `app/Http/Middleware/SecurityHeaders.php`.
- [ ] **IP real detrás del proxy de Plesk** (los límites de intentos por minuto dependen de ella). Agrega temporalmente `Route::get('/ip', fn () => request()->ip());` en `routes/web.php` en un despliegue de prueba, ábrelo desde tu celular con datos móviles y compara con tu IP pública (por ejemplo, buscando "cuál es mi ip"). Después quita la ruta.
  - Si coinciden, no hay que hacer nada: Plesk ya entrega la IP real.
  - Si sale `127.0.0.1` o la IP del servidor, **avisa antes de abrir el registro**: hay que configurar los proxies de confianza. No uses `trustProxies(at: '*')`, porque permitiría falsificar la IP y saltarse los límites.
- [ ] Prueba de carga ligera, vigilando CPU y RAM en Plesk:

  ```bash
  ab -n 500 -c 20 https://registro.<dominio>/
  ```

## 5. Respaldos

En Plesk → *Backup Manager*, programa un respaldo diario de la base `gpm_registros` hacia un almacenamiento externo, y durante los días de registro uno adicional cada pocas horas. Prueba una restauración una vez.

- **Cifra los respaldos:** activa la protección con contraseña en *Backup Manager → Configuración* y guarda esa contraseña fuera del servidor. Los respaldos contienen nombres, celulares y correos.
- **Retención sugerida:** diarios por 30 días; los de cada pocas horas solo durante el periodo de registro.

## 6. Retención de datos (recomendación, decidir con el abogado)

- Cuánto tiempo se conservan los registros y boletos después de cada evento.
- Que los respaldos viejos también caduquen, según ese mismo plazo.
- Los Excel que se descargan del panel se generan en `storage/app/private/exports` y se borran solos; los archivos ya descargados quedan en los equipos del personal y también deben borrarse cuando ya no se usen.

## Despliegue manual (respaldo)

Si Git falla: en tu equipo corre `npm ci && npm run build`, sube el proyecto sin `node_modules` ni `.env`, y ejecuta por SSH el script del paso 1.6.
