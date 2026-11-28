# Despliegue en Render

El servicio Docker ejecuta Laravel 12 y sirve el frontend de Vue compilado por Vite. Usa la base Turso existente. El contenedor instala PHP 8.4 y la extensión nativa `libsql_php`. Puede compilarse en Linux amd64.

## Verificar la base de Turso

Si ya ejecutaste el script SQL, la consulta de abajo debe mostrar las cuatro migraciones iniciales una sola vez. Si falta alguna, completa primero el archivo específico para Drizzle Studio que acompaña al proyecto. El contenedor arranca sin ejecutar migraciones automáticas.

```sql
SELECT migration, batch
FROM migrations
ORDER BY id;
```

## Subir el código

Copia la configuración en la raíz del proyecto y conserva la estructura del ZIP. En GitLab o GitHub sube el código del proyecto con `Dockerfile`, `.dockerignore`, `bootstrap/app.php`, `deploy/render/`, los archivos de bloqueo y las plantillas. El `.env` real queda fuera del repositorio. Si colocaste el token en `.env.example`, retíralo de ese archivo antes de subirlo. Si el token ya salió en un commit publicado, revócalo y genera uno nuevo en Turso.

## Crear el servicio

En [Render](https://dashboard.render.com/), elige **New → Web Service** y conecta tu repositorio y rama. Usa **Docker**, Dockerfile Path `./Dockerfile` y Health Check Path `/up`. Si el repositorio empieza en la raíz del proyecto, deja Root Directory vacío. El Dockerfile instala Composer, ejecuta `npm ci` y compila el frontend. Render usa el comando del Dockerfile y suministra `PORT`.

En el apartado **Environment** agrega estas variables, cada una como una entrada independiente:

| Variable | Valor |
|---|---|
| `APP_NAME` | `Evaluación de Graduación UTH` |
| `APP_ENV` | `production` |
| `APP_DEBUG` | `false` |
| `APP_KEY` | Una clave estable generada con `php artisan key:generate --show` |
| `APP_URL` | La URL web HTTPS del servicio, por ejemplo `https://sistema-evaluacion-terna-uth.onrender.com` |
| `DB_CONNECTION` | `libsql` |
| `TURSO_DATABASE_URL` | La URL `libsql://…` de la base en la sección Connect de Turso |
| `TURSO_AUTH_TOKEN` | El token con acceso de escritura a esa base |
| `SESSION_DRIVER` | `file` |
| `SESSION_SECURE_COOKIE` | `true` |
| `CACHE_STORE` | `file` |
| `QUEUE_CONNECTION` | `sync` |
| `LOG_CHANNEL` | `stderr` |

El `.env` de tu computadora sirve para pruebas locales. Render lee las variables que guardas en su panel. Las sesiones configuradas como `file` pueden perderse cuando Render reinicia la instancia. Los expedientes y las notas permanecen en Turso. Para que la aplicación guarde documentos directamente en SharePoint, agrega también `MS_GRAPH_TENANT_ID`, `MS_GRAPH_CLIENT_ID`, `MS_GRAPH_CLIENT_SECRET`, `MS_GRAPH_DRIVE_ID` y `MS_GRAPH_FOLDER`.

## Crear el primer administrador

Una vez verificado el esquema, crea la cuenta una sola vez desde la Shell de Render si el plan la incluye:

```bash
php artisan migrate:status
php artisan terna:admin tu-correo@uth.hn
```

En Render Free puedes hacerlo desde tu equipo, con el proyecto apuntando a **la misma base Turso**. Si PHP local tiene habilitado `libsql_php`, ejecuta los mismos comandos en PowerShell desde `D:\SistemaEvaluacionTernaUTH`. El comando pedirá la contraseña.

Si en Windows solo tienes el controlador dentro de Docker, usa Docker Desktop en modo Linux. En el archivo `.env` local deben estar `DB_CONNECTION=libsql`, la URL y el token de la base de Render. Ejecuta esto desde la raíz del proyecto:

```powershell
docker build --platform linux/amd64 -t terna-uth .
$envPath = (Resolve-Path .env).Path
docker run --rm --mount "type=bind,source=$envPath,target=/var/www/html/.env,readonly" terna-uth php artisan migrate:status
docker run --rm -it --mount "type=bind,source=$envPath,target=/var/www/html/.env,readonly" terna-uth php artisan terna:admin tu-correo@uth.hn
```

Abre la URL HTTPS del servicio. Comprueba `/up` y después inicia sesión. El inicio de sesión verifica la conexión de la aplicación a Turso. La opción para instalar la PWA aparece cuando el navegador detecta el manifiesto y el service worker.
