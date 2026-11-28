# Sistema de evaluación de graduación UTH

Aplicación instalable para administrar expedientes, registrar asesorías, evaluar por criterio y generar Word y Excel. Laravel 12, Inertia, Vue 3, TypeScript y PrimeVue funcionan en el mismo proyecto y usan la misma URL.

## Ejecutar en Windows

Extrae la carpeta del ZIP en `D:\SistemaEvaluacionTernaUTH`. Requisitos: PHP 8.2.12 o superior con las extensiones DOM, mbstring, PDO SQLite y ZIP habilitadas, Composer 2 y Node.js 22.12 o superior. En XAMPP, usa el PHP de la terminal y revisa su configuración con `php --ini`.

Desde PowerShell:

```powershell
Set-Location D:\SistemaEvaluacionTernaUTH
if (!(Test-Path .env)) { Copy-Item .env.example .env }
if (!(Test-Path database\database.sqlite)) { New-Item database\database.sqlite -ItemType File }
composer install
php artisan key:generate
php artisan migrate
npm ci
npm run build
php artisan terna:admin admin@ejemplo.hn --name="Administración UTH"
php artisan serve
```

Ejecuta `key:generate` solo al configurar una instancia nueva. El comando para crear al administrador solicita una contraseña de al menos 12 caracteres. Abre [http://localhost:8000](http://localhost:8000), entra con esa cuenta, registra los docentes y crea el primer expediente.

Instala la PWA desde el menú del navegador o desde **Instalar aplicación** cuando Chrome o Edge ofrezcan la opción. Para probar la instalación local usa `npm run build` y `php artisan serve`. Al desplegar usa HTTPS y sirve el directorio `public` como raíz. En teléfonos, abre la URL HTTPS del despliegue. Fuera de línea se muestra una pantalla de reconexión. La consulta y la captura requieren internet y no se almacenan documentos ni notas en la caché del navegador de la PWA.

## Turso Cloud

La configuración de prueba usa SQLite local. Para una base nueva en Turso instala la extensión nativa del controlador en el PHP donde se ejecutará Laravel y verifica que se cargue. En Windows puedes ejecutar el backend en WSL2 o en un contenedor Linux si la extensión no está disponible para tu instalación de PHP.

```
php artisan turso-php:install
php --ri libsql_php
```

Configura estas variables en el `.env` del servidor:

```dotenv
DB_CONNECTION=libsql
TURSO_DATABASE_URL=libsql://...
TURSO_AUTH_TOKEN=...
```

Después ejecuta `php artisan config:clear`, `php artisan migrate` y crea el administrador en Turso. Cambiar la conexión apunta a otra base. Los registros que ya ingresaste en SQLite quedan en ese archivo y requerirían una migración de datos aparte.

## Biblioteca de SharePoint

Las descargas de Word y Excel funcionan al terminar la instalación local. Para activar **Guardar en SharePoint** para administración, registra una aplicación en Microsoft Entra y autoriza la escritura en el sitio institucional. Configura el identificador de la biblioteca y la ruta de una carpeta existente relativa a su raíz. Microsoft Graph almacena el archivo y la aplicación registra su referencia en la base.

```dotenv
MS_GRAPH_TENANT_ID=
MS_GRAPH_CLIENT_ID=
MS_GRAPH_CLIENT_SECRET=
MS_GRAPH_DRIVE_ID=
MS_GRAPH_FOLDER="Evaluaciones de graduación"
```

Para una aplicación con permiso `Sites.Selected`, el administrador de Microsoft 365 debe conceder acceso de escritura al sitio de destino. Las cuentas que abran los enlaces también necesitan acceso a esos documentos. Conserva los tokens y secretos en el servidor.

## Flujo de registro

1. Administración registra al egresado, número de cuenta, carrera, tema y ciudad. Asigna un asesor profesional, un asesor técnico y, para la defensa, un tercer evaluador y la fecha.
2. Cada asesor ve los datos del expediente en solo lectura. Registra fechas, horas de inicio y finalización, aspectos revisados y observaciones opcionales. Las sesiones se pueden editar.
3. Cada asesor ingresa cada criterio. El formato profesional admite 60 puntos y el técnico 30. El sistema guarda borradores y valida todos los criterios al finalizar.
4. El tercer evaluador captura los cuatro criterios de presentación. Los dos subtotales finalizados se agregan a los puntos de la presentación y se obtiene la nota sobre 100.
5. La pestaña Documentos genera REG-GAC-057 y REG-GAC-058 en Word y REG-GAC-053, REG-GAC-055 y REG-GAC-056 en Excel. Las firmas y el visto bueno conservan espacios para el trámite institucional.

Las plantillas están en `resources/templates`. Se prepararon a partir de los formatos compartidos y se retiraron los datos de ejemplo y los directorios de docentes adjuntos a las hojas. Los Word repiten el bloque de asesoría según las sesiones registradas. La aplicación usa la fecha de finalización de cada evaluación de asesor y la fecha del expediente para la defensa.
