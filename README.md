<p align="center"><a href="https://laravel.com" target="_blank"><img src="https://raw.githubusercontent.com/laravel/art/master/logo-lockup/5%20SVG/2%20CMYK/1%20Full%20Color/laravel-logolockup-cmyk-red.svg" width="400" alt="Laravel Logo"></a></p>

<p align="center">
<a href="https://github.com/laravel/framework/actions"><img src="https://github.com/laravel/framework/workflows/tests/badge.svg" alt="Build Status"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/dt/laravel/framework" alt="Total Downloads"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/v/laravel/framework" alt="Latest Stable Version"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/l/laravel/framework" alt="License"></a>
</p>

## About Laravel

Laravel is a web application framework with expressive, elegant syntax. We believe development must be an enjoyable and creative experience to be truly fulfilling. Laravel takes the pain out of development by easing common tasks used in many web projects, such as:

- [Simple, fast routing engine](https://laravel.com/docs/routing).
- [Powerful dependency injection container](https://laravel.com/docs/container).
- Multiple back-ends for [session](https://laravel.com/docs/session) and [cache](https://laravel.com/docs/cache) storage.
- Expressive, intuitive [database ORM](https://laravel.com/docs/eloquent).
- Database agnostic [schema migrations](https://laravel.com/docs/migrations).
- [Robust background job processing](https://laravel.com/docs/queues).
- [Real-time event broadcasting](https://laravel.com/docs/broadcasting).

Laravel is accessible, powerful, and provides tools required for large, robust applications.

## Learning Laravel

Laravel has the most extensive and thorough [documentation](https://laravel.com/docs) and video tutorial library of all modern web application frameworks, making it a breeze to get started with the framework. You can also check out [Laravel Learn](https://laravel.com/learn), where you will be guided through building a modern Laravel application.

If you don't feel like reading, [Laracasts](https://laracasts.com) can help. Laracasts contains thousands of video tutorials on a range of topics including Laravel, modern PHP, unit testing, and JavaScript. Boost your skills by digging into our comprehensive video library.

## Laravel Sponsors

We would like to extend our thanks to the following sponsors for funding Laravel development. If you are interested in becoming a sponsor, please visit the [Laravel Partners program](https://partners.laravel.com).

### Premium Partners

- **[Vehikl](https://vehikl.com)**
- **[Tighten Co.](https://tighten.co)**
- **[Kirschbaum Development Group](https://kirschbaumdevelopment.com)**
- **[64 Robots](https://64robots.com)**
- **[Curotec](https://www.curotec.com/services/technologies/laravel)**
- **[DevSquad](https://devsquad.com/hire-laravel-developers)**
- **[Redberry](https://redberry.international/laravel-development)**
- **[Active Logic](https://activelogic.com)**

## Contributing

Thank you for considering contributing to the Laravel framework! The contribution guide can be found in the [Laravel documentation](https://laravel.com/docs/contributions).

## Code of Conduct

In order to ensure that the Laravel community is welcoming to all, please review and abide by the [Code of Conduct](https://laravel.com/docs/contributions#code-of-conduct).

## Security Vulnerabilities

If you discover a security vulnerability within Laravel, please send an e-mail to Taylor Otwell via [taylor@laravel.com](mailto:taylor@laravel.com). All security vulnerabilities will be promptly addressed.

## License

The Laravel framework is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).

## Recordatorios de citas por WhatsApp

Los recordatorios se envían aproximadamente 5 minutos antes de la cita, solo para citas pendientes o confirmadas en las que el cliente haya aceptado recibirlos. La aceptación se registra por cita; las citas creadas por el admin no la presumen y deben marcarla únicamente si el cliente dio su autorización.

1. En Meta WhatsApp Business Platform, configura y aprueba una plantilla de mensaje de tipo `UTILITY`. El nombre debe ser el identificador de plantilla aprobado, y el idioma debe corresponder a una traducción aprobada (por ejemplo, `es_EC`).
2. Copia las variables en el `.env` del servidor, usando el token de acceso y el Phone Number ID de Meta:

   ```dotenv
   WHATSAPP_CLOUD_API_TOKEN=
   WHATSAPP_PHONE_NUMBER_ID=
   WHATSAPP_CLOUD_API_VERSION=v23.0
   WHATSAPP_REMINDER_TEMPLATE=recuerda_tu_cita_bro
   WHATSAPP_REMINDER_LANGUAGE=es_EC
   ```

   `recuerda_tu_cita_bro` es el nombre sugerido a partir del nombre compartido; reemplázalo si el identificador aprobado en Meta es distinto. El mensaje configurado no contiene variables, por lo que la plantilla debe poder enviarse sin parámetros.
3. Ejecuta las migraciones: `php artisan migrate`.
4. Mantén activo el scheduler de Laravel añadiendo al crontab del servidor:

   ```cron
   * * * * * cd /ruta/a/prime-booking && php artisan schedule:run >> /dev/null 2>&1
   ```

Guarda los teléfonos de los clientes en formato internacional con código de país. Si Meta rechaza un envío, queda registrado en el log y no se marca como enviado; el comando puede reintentarlo mientras la cita permanezca en la ventana previa al servicio. `reminded_at` evita envíos duplicados una vez aceptado el envío por Meta.

## Despliegue en Vercel

Este proyecto usa el runtime de contenedor de Vercel (Beta) para ejecutar PHP/Apache. El contenedor es efímero y su sistema de archivos no es persistente; no configures SQLite para producción.

1. Conecta el repositorio de GitHub a un proyecto Vercel y selecciona el preset `Container` si no se detecta automáticamente desde `Dockerfile.vercel`.
2. Conecta una base PostgreSQL persistente desde Vercel Marketplace (por ejemplo, Neon). En variables de entorno de producción configura:

   ```dotenv
   APP_ENV=production
   APP_DEBUG=false
   APP_KEY=
   APP_URL=https://tu-dominio.vercel.app
   DB_CONNECTION=pgsql
   DATABASE_URL=postgresql://usuario:contraseña@host:5432/base?sslmode=require
   SESSION_DRIVER=database
   SESSION_SECURE_COOKIE=true
   CACHE_STORE=database
   QUEUE_CONNECTION=database
   LOG_CHANNEL=stderr
   ```

   La integración de Neon configura `DATABASE_URL`. Genera `APP_KEY` localmente con `php artisan key:generate --show` y cópiala directamente a las variables de Vercel; no la publiques ni la compartas por chat.
3. Ejecuta las migraciones contra la base de producción (`php artisan migrate --force`). Para Neon, vincula el CLI de Vercel y descarga las variables a un archivo local ignorado con `vercel env pull .env.vercel`. Usa el valor de `DATABASE_URL_UNPOOLED` como `DB_URL` solo para la migración (la conexión directa evita problemas con el pooler); después ejecuta `php artisan migrate --force --env=vercel` y quita ese `DB_URL` local.
4. Crea el administrador inicial de forma segura: define temporalmente `INITIAL_ADMIN_NAME`, `INITIAL_ADMIN_EMAIL` y `INITIAL_ADMIN_PASSWORD` (mínimo 16 caracteres) solo en `.env.vercel` y ejecuta `php artisan db:seed --class=ProductionDatabaseSeeder --env=vercel`. Este seeder crea solo el administrador inicial, ajustes y servicios; no inserta citas demo ni credenciales compartidas. No agregues esas variables a Vercel; bórralas del archivo local después. Agrega los barberos desde el panel admin.
5. Si usas WhatsApp Cloud API, configura también las variables `WHATSAPP_*` indicadas arriba.

El endpoint `/api/cron/whatsapp-reminders` está protegido por `CRON_SECRET` y puede ejecutar el comando de recordatorios cuando Vercel lo invoque. Vercel Hobby solo admite tareas programadas una vez al día; para recordatorios cinco minutos antes necesitas una programación cada minuto (plan Pro) o un scheduler externo seguro. No actives el recordatorio hasta configurar esa invocación.
