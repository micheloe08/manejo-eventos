# Despliegue de GPM Registros en Plesk (IONOS)

El código vive en GitHub. Cada push a `main` corre las pruebas (CI) y, si pasan, una Action compila el frontend y publica la rama **`production`**. Plesk baja esa rama con **Laravel Toolkit**, así que el servidor **no necesita Node**.

## 1. Preparar Plesk (una sola vez)

1. **Dominio o subdominio** propio para el registro (por ejemplo `registro.<dominio-de-gpm>`). Que sea su propia suscripción o, como mínimo, su propio dominio con usuario del sistema propio, para aislarlo de Viva la Noticia y del sitio de GPM.
2. **PHP 8.3 (FPM)** para ese dominio. En *Configuración de PHP* limita `pm.max_children` (por ejemplo 8) para que un pico de registros no consuma el servidor.
3. **Base de datos MySQL** nueva (`gpm_registros`) con su propio usuario.
4. **HTTPS** con Let's Encrypt.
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

PANEL_PATH=<ruta-secreta-del-panel>
PRIVACY_NOTICE_URL=https://<url-del-aviso-de-privacidad>
PRIVACY_NOTICE_VERSION=2026-11
```

Genera la llave una vez con `php artisan key:generate`. **`PANEL_PATH` no se comparte ni se publica**: es la entrada al panel.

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
- [ ] Prueba de carga ligera, vigilando CPU y RAM en Plesk:

  ```bash
  ab -n 500 -c 20 https://registro.<dominio>/
  ```

## 5. Respaldos

En Plesk → *Backup Manager*, programa un respaldo diario de la base `gpm_registros` hacia un almacenamiento externo, y durante los días de registro uno adicional cada pocas horas. Prueba una restauración una vez.

## Despliegue manual (respaldo)

Si Git falla: en tu equipo corre `npm ci && npm run build`, sube el proyecto sin `node_modules` ni `.env`, y ejecuta por SSH el script del paso 1.6.
