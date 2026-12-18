# Guía de Implementación, Despliegue y Traspaso a QA / Producción — Área de TI IPSS

Manual operativo oficial para el despliegue, endurecimiento (*hardening*), operación y verificación de la **Plataforma de Gestión de Prácticas Profesionales y Titulación — IPSS** en ambientes **QA** y **Producción**, en cumplimiento con **ISO/IEC 25010**.

> Para comprender la arquitectura interna, reglas de negocio, rutas y guía de mantenimiento de código, ver **[docs/especificacion-tecnica-y-arquitectura.md](especificacion-tecnica-y-arquitectura.md)** y **[docs/diagrama-er.md](diagrama-er.md)**.

---

## 1. Requisitos Exactos del Servidor

### 1.1 Software base y extensiones PHP
- **Sistema Operativo recomendado:** Ubuntu Server `22.04` / `24.04 LTS` o RHEL/Rocky Linux `9+`.
- **PHP:** `>= 8.3` (CLI + PHP-FPM).
- **Extensiones PHP obligatorias:** `pdo_mysql`, `mbstring`, `openssl`, `tokenizer`, `xml`, `dom`, `gd`, `ctype`, `json`, `fileinfo`, `iconv`, `bcmath`, `curl`, `zip`.
- **Base de Datos:** MySQL Server `8.0+` (esquema `ipss_practicas_db`, charset `utf8mb4`, collation `utf8mb4_unicode_ci`).
- **Servidor Web:** Nginx `1.22+` (recomendado con PHP-FPM) o Apache `2.4+` (`mod_rewrite`, `mod_headers`, `mod_ssl`) con TLS `1.2+` obligatorio.
- **Composer:** `2.x` para instalación determinista desde `composer.lock`.
- **Node.js / Vite:** **No requerido** en QA ni Producción (CSS institucional embebido, sin compilación frontend ni CDNs externos).

Instalación de referencia en Ubuntu 24.04 y verificación de extensiones:
```bash
sudo apt update
sudo apt install -y php8.3-fpm php8.3-cli php8.3-mysql php8.3-mbstring php8.3-xml \
  php8.3-gd php8.3-curl php8.3-zip php8.3-bcmath php8.3-intl unzip git

# Verificar que todas las extensiones estén cargadas
php -m | grep -E "pdo_mysql|mbstring|openssl|xml|dom|gd|fileinfo|iconv|curl"
```

### 1.2 Parámetros recomendados de `php.ini` (`/etc/php/8.3/fpm/php.ini`)
La plataforma acepta PDFs de hasta **10 MB** por archivo (y hasta 3 PDFs simultáneos en Convalidación), además de renderizar PDFs con DomPDF + logo embebido:

```ini
expose_php = Off
upload_max_filesize = 12M
post_max_size = 36M
memory_limit = 256M
max_execution_time = 60
max_input_vars = 2000
date.timezone = America/Santiago

; Rendimiento en producción
opcache.enable = 1
opcache.memory_consumption = 128
opcache.interned_strings_buffer = 16
opcache.max_accelerated_files = 10000
opcache.validate_timestamps = 0
```
*(Con `opcache.validate_timestamps = 0`, recargar PHP-FPM tras cada despliegue: `sudo systemctl reload php8.3-fpm`).*

---

## 2. Aprovisionamiento de Base de Datos (MySQL 8.0+)

Crear el esquema y una cuenta de aplicación con **mínimo privilegio** (jamás usar `root` desde Laravel en QA/Producción):

```sql
CREATE DATABASE IF NOT EXISTS ipss_practicas_db
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

CREATE USER 'ipss_practicas_app'@'10.%' IDENTIFIED BY '<CONTRASENA_FUERTE_32_CHARS>';

GRANT SELECT, INSERT, UPDATE, DELETE, CREATE, ALTER, INDEX, DROP, REFERENCES
  ON ipss_practicas_db.*
  TO 'ipss_practicas_app'@'10.%';

FLUSH PRIVILEGES;
```
*(Ajustar el host `'10.%'` o `'localhost'` según la topología de red entre el servidor web y el servidor MySQL del IPSS).*

---

## 3. Variables de Entorno Obligatorias (`.env`)

Copiar desde `.env.example` y restringir permisos inmediatamente (`chmod 600 .env`). Nunca versionar `.env` en Git.

```dotenv
APP_NAME="Plataforma Prácticas IPSS"
APP_ENV=production
APP_KEY=base64:<GENERADA_CON_ARTISAN_KEY_GENERATE>
APP_DEBUG=false
APP_URL=https://practicas.ipss.cl

APP_LOCALE=es
APP_FALLBACK_LOCALE=es
APP_FAKER_LOCALE=es_CL

LOG_CHANNEL=daily
LOG_DAILY_DAYS=30
LOG_LEVEL=warning

DB_CONNECTION=mysql
DB_HOST=<ip-o-fqdn-mysql-ipss>
DB_PORT=3306
DB_DATABASE=ipss_practicas_db
DB_USERNAME=ipss_practicas_app
DB_PASSWORD=<secreto-bd>

FILESYSTEM_DISK=local
SESSION_DRIVER=database
SESSION_LIFETIME=120
SESSION_ENCRYPT=true
SESSION_SECURE_COOKIE=true
SESSION_HTTP_ONLY=true
SESSION_SAME_SITE=lax
CACHE_STORE=database
QUEUE_CONNECTION=database

# Correo corporativo IPSS (Notificaciones HTML con logo embebido)
MAIL_MAILER=smtp
MAIL_SCHEME=tls
MAIL_HOST=<smtp-corporativo-ipss>
MAIL_PORT=587
MAIL_USERNAME=<cuenta-smtp-ipss>
MAIL_PASSWORD=<secreto-smtp>
MAIL_FROM_ADDRESS="practicas@ipss.cl"
MAIL_FROM_NAME="Plataforma Prácticas IPSS"

# Microsoft Entra ID / Microsoft 365 (SSO Institucional RF_01)
MICROSOFT_CLIENT_ID=<application-client-id-entra>
MICROSOFT_CLIENT_SECRET=<client-secret-entra>
MICROSOFT_REDIRECT_URI=https://practicas.ipss.cl/auth/microsoft/callback
MICROSOFT_TENANT_ID=<directory-tenant-id-ipss>
MICROSOFT_ALLOWED_DOMAIN=ipss.cl
```

### Reglas críticas de entorno
- **Ambiente QA:** usar `APP_ENV=staging` (o `qa`), `APP_DEBUG=false` y `APP_URL=https://qa-practicas.ipss.cl` con su propio `MICROSOFT_REDIRECT_URI`.
- **Bloqueo automático de login local:** con cualquier `APP_ENV` distinto de `local` o `testing`, el formulario local por contraseña se deshabilita automáticamente (`403 Forbidden`) y queda activo únicamente el botón **SSO Microsoft 365 (`@ipss.cl`)**.
- **Balanceador / Proxy reverso (WAF):** si la terminación SSL se realiza en un proxy/F5/NGINX externo, configurar `TrustProxies` o reenviar cabeceras `X-Forwarded-Proto: https` y `X-Forwarded-Host` para que `route()` y el callback OAuth generen URLs `https://`.

---

## 4. Configuración en Microsoft Entra ID (Azure Portal)

1. Ingresar a **Microsoft Entra Admin Center** → **Identity** → **Applications** → **App registrations** → **New registration**.
2. **Name:** `Plataforma Practicas IPSS - Produccion` *(crear un registro separado para QA)*.
3. **Supported account types:** **Accounts in this organizational directory only (Single tenant)** *(exclusivo tenant IPSS)*.
4. **Redirect URI:** tipo **Web**, valor exacto:
   - QA: `https://qa-practicas.ipss.cl/auth/microsoft/callback`
   - Producción: `https://practicas.ipss.cl/auth/microsoft/callback`
5. En **Overview**, copiar:
   - **Application (client) ID** → `MICROSOFT_CLIENT_ID`
   - **Directory (tenant) ID** → `MICROSOFT_TENANT_ID`
6. En **Certificates & secrets** → **Client secrets** → **New client secret**:
   - Definir expiración institucional (ej. 12 o 24 meses) y agendar alerta de rotación antes del vencimiento.
   - Copiar el campo **Value** (no el Secret ID) → `MICROSOFT_CLIENT_SECRET`.
7. En **API permissions** → **Add a permission** → **Microsoft Graph** → **Delegated permissions**:
   - `openid`, `profile`, `email`, `User.Read`.
   - Ejecutar **Grant admin consent for IPSS** para evitar pantallas de consentimiento individual a los estudiantes.

### 4.1 Requisito de Pre-carga / Sincronización de Datos Académicos (Día 1)

Microsoft Entra ID autentica la identidad institucional (`name`, `email` `@ipss.cl`, `microsoft_id`), pero los atributos académicos de matrícula (`rut`, `carrera`, `nivel_formativo`) y los roles propios de la plataforma (`coordinador`, `supervisor`, `admin`) no provienen automáticamente del token OAuth básico.

Para asegurar que las **Cartas de Seguro Escolar**, los **Comprobantes Oficiales de Inscripción** y las **nóminas CSV** se emitan con información oficial completa desde el primer día sin requerir que el estudiante digite su carrera, el Área de TI / Registro Curricular debe ejecutar una de las siguientes vías antes de abrir el período académico:

1. **Carga inicial / trimestral de nómina de matrícula (Recomendado para Día 1):** al inicio de cada trimestre (`T1` / `T3`), pre-cargar en la tabla `users` a los estudiantes habilitados por correo `@ipss.cl`:
   ```sql
   INSERT INTO users (rut, name, email, rol, carrera, nivel_formativo, activo, email_verified_at, created_at, updated_at)
   VALUES
     ('20.111.222-2', 'Nombre Apellido Estudiante', 'nombre.apellido@ipss.cl', 'estudiante', 'Ingeniería en Informática', 'ingenieria', 1, NOW(), NOW(), NOW())
   ON DUPLICATE KEY UPDATE
     rut = VALUES(rut),
     name = VALUES(name),
     carrera = VALUES(carrera),
     nivel_formativo = VALUES(nivel_formativo),
     activo = VALUES(activo),
     updated_at = NOW();
   ```
   *(Valores válidos para `nivel_formativo`: `'tecnico'` o `'ingenieria'`. Al ingresar por primera vez con Microsoft 365, la plataforma vinculará automáticamente su `microsoft_id` al registro pre-cargado).*
2. **Sincronización vía Microsoft Graph / Claims extendidos (Fase 2 / alternativa):** exponer los atributos institucionales (`rut`, `carrera`, `nivel_formativo`) en Entra ID y mapearlos en `App\Services\AutenticacionInstitucionalService::autenticarDesdeMicrosoft()`.
3. **Pre-carga del primer Administrador y contingencia operativa:** crear la primera cuenta `admin` antes de entregar la plataforma (ver Paso 4 de la Sección 7). Luego el propio Administrador gestiona Coordinadores, Supervisores y correcciones puntuales desde `/admin/usuarios` (el correo `@ipss.cl` es inmutable desde interfaz).

---

## 5. Configuración del Servidor Web

### 5.1 Opción A — Nginx + PHP-FPM 8.3 (Recomendado)

Archivo `/etc/nginx/sites-available/practicas-ipss.conf`:

```nginx
server {
    listen 80;
    server_name practicas.ipss.cl;
    return 301 https://$host$request_uri;
}

server {
    listen 443 ssl http2;
    server_name practicas.ipss.cl;

    root /var/www/plataforma-practicas-ipss/public;
    index index.php;

    ssl_certificate     /etc/ssl/certs/ipss-practicas.crt;
    ssl_certificate_key /etc/ssl/private/ipss-practicas.key;
    ssl_protocols       TLSv1.2 TLSv1.3;

    # Límite para carga simultánea de PDFs (Convalidación hasta 3 archivos x 10 MB)
    client_max_body_size 36M;

    # Cabeceras de seguridad (ISO/IEC 25010)
    add_header Strict-Transport-Security "max-age=31536000; includeSubDomains" always;
    add_header X-Frame-Options "SAMEORIGIN" always;
    add_header X-Content-Type-Options "nosniff" always;
    add_header Referrer-Policy "strict-origin-when-cross-origin" always;

    charset utf-8;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location = /favicon.ico { access_log off; log_not_found off; }
    location = /robots.txt  { access_log off; log_not_found off; }

    error_page 404 /index.php;

    location ~ \.php$ {
        fastcgi_pass unix:/run/php/php8.3-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        include fastcgi_params;
        fastcgi_hide_header X-Powered-By;
    }

    # Bloquear acceso a archivos ocultos (.env, .git, etc.)
    location ~ /\.(?!well-known).* {
        deny all;
    }
}
```

### 5.2 Opción B — Apache 2.4 (`mod_rewrite`, `mod_ssl`, `mod_headers`)

```apache
<VirtualHost *:443>
    ServerName practicas.ipss.cl
    DocumentRoot /var/www/plataforma-practicas-ipss/public

    SSLEngine on
    SSLCertificateFile /etc/ssl/certs/ipss-practicas.crt
    SSLCertificateKeyFile /etc/ssl/private/ipss-practicas.key

    LimitRequestBody 37748736

    Header always set Strict-Transport-Security "max-age=31536000; includeSubDomains"
    Header always set X-Frame-Options "SAMEORIGIN"
    Header always set X-Content-Type-Options "nosniff"
    Header always set Referrer-Policy "strict-origin-when-cross-origin"

    <Directory /var/www/plataforma-practicas-ipss/public>
        Options -Indexes +FollowSymLinks
        AllowOverride All
        Require all granted
    </Directory>
</VirtualHost>
```

---

## 6. Almacenamiento Privado, Permisos y Respaldos (ISO/IEC 25010)

### 6.1 Aislamiento y permisos del sistema de archivos
- El **100% de los PDFs** (fichas firmadas, certificados, RTM, Cartas de Seguro Escolar y Comprobantes de Inscripción) reside exclusivamente en `storage/app/private/solicitudes/`.
- **Prohibido** crear enlaces simbólicos desde `public/` hacia `storage/app/private/`.
- Aplicar propiedad y permisos estrictos (ajustar usuario según SO, ej. `www-data` en Ubuntu o `apache` en RHEL):

```bash
cd /var/www/plataforma-practicas-ipss
sudo chown -R www-data:www-data storage bootstrap/cache
sudo chmod -R 750 storage bootstrap/cache
sudo chmod 600 .env
```

### 6.2 Política de respaldos recomendada
Los registros de `documentos_solicitud` en MySQL referencian archivos físicos en `storage/app/private/solicitudes/`. Ambos deben respaldarse de manera coordinada (al menos 1 vez al día fuera de horario hábil):

```bash
# Ejemplo de tarea cron diaria (02:00 AM)
FECHA=$(date +%F)
mysqldump --single-transaction --routines --triggers -u ipss_backup -p'<SECRETO>' ipss_practicas_db \
  | gzip > /var/backups/ipss-practicas/db_${FECHA}.sql.gz

tar -czf /var/backups/ipss-practicas/private_pdfs_${FECHA}.tar.gz \
  -C /var/www/plataforma-practicas-ipss storage/app/private
```

---

## 7. Secuencia de Despliegue, Actualización y Rollback

### 7.1 Primer despliegue (Instalación limpia en QA / Producción)

```bash
# 1. Clonar release oficial desde rama main (o tag v1.1.0)
git clone --branch main https://github.com/alvarogonzalez-ipss/plataforma-practicas-ipss.git /var/www/plataforma-practicas-ipss
cd /var/www/plataforma-practicas-ipss

# 2. Instalar dependencias PHP de producción (sin dev)
composer install --no-dev --optimize-autoloader --no-interaction

# 3. Configurar .env productivo y generar APP_KEY (solo primera vez)
cp .env.example .env
nano .env   # completar credenciales BD, SMTP y Entra ID
php artisan key:generate --force
chmod 600 .env

# 4. Ejecutar migraciones del esquema
php artisan migrate --force

# 5. Cargar datos iniciales:
#   - En QA (con cuentas y escenarios de prueba):
#       php artisan db:seed --force
#   - En Producción (crear primer usuario Admin institucional @ipss.cl):
php artisan tinker --execute="App\Models\User::updateOrCreate(['email' => 'admin.practicas@ipss.cl'], ['name' => 'Administrador Prácticas IPSS', 'rol' => 'admin', 'activo' => true, 'email_verified_at' => now()]);"

# 6. Cachear configuración, rutas y vistas para producción
php artisan optimize

# 7. Verificar permisos y recargar PHP-FPM / Nginx
sudo chown -R www-data:www-data storage bootstrap/cache
sudo systemctl reload php8.3-fpm nginx
```

### 7.2 Actualización de versión (Release posterior)

```bash
cd /var/www/plataforma-practicas-ipss

# 1. Respaldar BD antes de migrar
# 2. Activar modo mantenimiento
php artisan down --retry=60

# 3. Descargar nueva versión y dependencias
git fetch origin --tags
git checkout main
git pull origin main
composer install --no-dev --optimize-autoloader --no-interaction

# 4. Aplicar migraciones y regenerar cachés
php artisan migrate --force
php artisan optimize

# 5. Recargar OPcache y levantar servicio
sudo systemctl reload php8.3-fpm
php artisan up
```

### 7.3 Plan de Rollback
Si ocurre un error crítico tras una actualización:
1. Mantener la aplicación en modo mantenimiento (`php artisan down`).
2. Volver al tag anterior estable (`git checkout v1.0.3` o versión previa) y ejecutar `composer install --no-dev --optimize-autoloader --no-interaction`.
3. Si hubo migraciones destructivas, restaurar el respaldo `db_<fecha>.sql.gz` tomado previo al despliegue.
4. Ejecutar `php artisan optimize`, `sudo systemctl reload php8.3-fpm` y `php artisan up`.

### 7.4 Comandos de verificación técnica post-despliegue
```bash
php artisan about
php artisan migrate:status
curl -i https://practicas.ipss.cl/up   # Debe responder HTTP 200 OK
tail -n 50 storage/logs/laravel.log    # Sin errores críticos
```

---

## 8. Checklist Formal de Pruebas de Humo y Aceptación QA

| # | Verificación | Criterio de Aceptación | Estado |
|---|---|---|---|
| 1 | Salud y HTTPS | `GET /` muestra portada IPSS con logo y favicon; `GET /up` responde `200 OK`; HTTP redirige a HTTPS. | [ ] |
| 2 | Bloqueo login local | En QA/Prod `/login` NO muestra formulario de contraseña; `POST /login` retorna `403`. | [ ] |
| 3 | SSO Microsoft 365 (bloqueo externo) | Cuenta fuera de `@ipss.cl` (ej. Gmail/Outlook personal) es rechazada con mensaje claro. | [ ] |
| 4 | SSO Microsoft 365 + Pre-carga | Cuenta `@ipss.cl` pre-cargada vincula `microsoft_id`, redirige a su rol y conserva `rut`, `carrera` y `nivel_formativo`. | [ ] |
| 5 | Modalidad Convencional | Exige RUT chileno válido y ficha PDF ≤ 10 MB; al aprobar emite **Seguro Escolar PDF** en 1 página con logo IPSS en `storage/app/private/`. | [ ] |
| 6 | Modalidad Convalidación | Exige ≥ 12 meses + certificado antigüedad/cotizaciones + RTM inicial; al aprobar **no** emite Seguro Escolar, activa **recordatorio EVA** y genera Comprobante PDF con logo IPSS. | [ ] |
| 7 | Modalidad Clínica Tecnológica | Oculta datos de empresa; permite crear/unirse a grupos de **2–3 integrantes**, bloquea un 4.º integrante y bloquea cambios tras **Validar Grupo**. | [ ] |
| 8 | Correo SMTP Institucional | Al cambiar estado en Coordinación llega correo HTML con membrete azul IPSS, logo visible en Outlook/MS365 y pie 100% en español. | [ ] |
| 9 | Seguridad Documental (ISO 25010) | Descarga de PDF por estudiante titular/supervisor asignado/coordinador responde `200`; otro estudiante no autorizado recibe `403`; `public/storage` no expone `private/`. | [ ] |
| 10 | Reportería y Responsividad | Exportaciones CSV (solicitudes y grupos) abren con tildes en Excel; paneles se visualizan sin desborde horizontal en móvil (`375px`) y escritorio. | [ ] |
