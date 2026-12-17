# Guía de Despliegue y Traspaso a QA / Producción — Área de TI IPSS

Documento técnico de apoyo para el despliegue controlado de la **Plataforma de Gestión de Prácticas y Titulación — IPSS** en los ambientes institucionales (**QA** y **Producción**), conforme a los lineamientos de seguridad y mantenibilidad **ISO/IEC 25010**.

---

## 1. Requisitos del Servidor

- **PHP:** `>= 8.3` con extensiones `pdo_mysql`, `mbstring`, `openssl`, `tokenizer`, `xml`, `dom`, `gd`, `ctype`, `json`, `fileinfo`, `iconv`.
- **Base de Datos:** MySQL Server `8.0+` (esquema `ipss_practicas_db`, charset `utf8mb4`).
- **Servidor Web:** Nginx o Apache apuntando el `DocumentRoot` exclusivamente al subdirectorio `/public`.
- **Composer:** `2.x` para instalación reproducible desde `composer.lock`.
- **Node/Vite:** No requerido en tiempo de ejecución (las vistas Blade utilizan CSS institucional embebido sin dependencias externas ni CDN).

---

## 2. Variables de Entorno Obligatorias (QA / Producción)

Partir desde `.env.example` y configurar los secretos institucionales:

```dotenv
APP_NAME="Plataforma Prácticas IPSS"
APP_ENV=production
APP_DEBUG=false
APP_URL=https://practicas.ipss.cl
APP_LOCALE=es
APP_FALLBACK_LOCALE=es

DB_CONNECTION=mysql
DB_HOST=<host-mysql-ipss>
DB_PORT=3306
DB_DATABASE=ipss_practicas_db
DB_USERNAME=<usuario-bd-aplicacion>
DB_PASSWORD=<secreto-bd>

FILESYSTEM_DISK=local
SESSION_DRIVER=database
SESSION_SECURE_COOKIE=true
CACHE_STORE=database
QUEUE_CONNECTION=database

# Correo corporativo (Notificaciones de estado a estudiantes)
MAIL_MAILER=smtp
MAIL_HOST=<smtp-corporativo-ipss>
MAIL_PORT=587
MAIL_USERNAME=<cuenta-smtp>
MAIL_PASSWORD=<secreto-smtp>
MAIL_FROM_ADDRESS="practicas@ipss.cl"
MAIL_FROM_NAME="Plataforma Prácticas IPSS"

# Microsoft Entra ID / Microsoft 365 (SSO Institucional RF_01)
MICROSOFT_CLIENT_ID=<application-client-id-entra>
MICROSOFT_CLIENT_SECRET=<client-secret-entra>
MICROSOFT_REDIRECT_URI=https://practicas.ipss.cl/auth/microsoft/callback
MICROSOFT_TENANT_ID=<tenant-id-ipss>
MICROSOFT_ALLOWED_DOMAIN=ipss.cl
```

> **Seguridad de acceso local:** Con `APP_ENV=production` (o `staging`/`qa`), el login local por contraseña se bloquea automáticamente (`403` / deshabilitado) y queda activo únicamente el flujo SSO Microsoft 365 restringido a `@ipss.cl`.

---

## 3. Registro de Aplicación en Microsoft Entra ID (MS365)

1. Crear App Registration en Entra ID con cuenta institucional única (**Single Tenant** del IPSS).
2. Registrar como **Redirect URI (Web)**: `https://<dominio-qa-o-prod>/auth/microsoft/callback`.
3. Permisos delegados mínimos de Microsoft Graph: `openid`, `profile`, `email`, `User.Read`.
4. Inyectar `MICROSOFT_CLIENT_ID`, `MICROSOFT_CLIENT_SECRET` y `MICROSOFT_TENANT_ID` en las variables del servidor (nunca versionar en Git).

### 3.1 Requisito de Pre-carga / Sincronización de Datos Académicos (Día 1)

Microsoft Entra ID autentica la identidad institucional (`name`, `email` `@ipss.cl`, `microsoft_id`), pero los atributos académicos de matrícula (`rut`, `carrera`, `nivel_formativo`) y los roles propios de la plataforma (`coordinador`, `supervisor`, `admin`) no provienen automáticamente del token OAuth básico.

Para asegurar que las **Cartas de Seguro Escolar**, los **Comprobantes Oficiales de Inscripción** y las **nóminas CSV** se emitan con información oficial completa desde el primer día sin requerir que el estudiante digite su carrera, el Área de TI / Registro Curricular debe definir antes de la salida a producción una de las siguientes vías:

1. **Carga inicial / periódica de nómina de matrícula (Recomendado para Día 1):** al inicio de cada trimestre (`T1` / `T3`), poblar la tabla `users` (por correo institucional `@ipss.cl`) con `rut`, `name`, `carrera`, `nivel_formativo` (`tecnico` o `ingenieria`), `rol = 'estudiante'` y `activo = 1`. Al ingresar por primera vez con Microsoft 365, la plataforma vinculará automáticamente su `microsoft_id` al registro existente.
2. **Sincronización vía Microsoft Graph / Claims extendidos (Fase 2 / alternativa):** exponer los atributos institucionales (`rut`, `carrera`, `nivel_formativo`) en Entra ID y mapearlos en `App\Services\AutenticacionInstitucionalService::autenticarDesdeMicrosoft()`.
3. **Contingencia operativa:** el panel de **Administración (`/admin/usuarios`)** permite pre-registrar personal (`coordinador`, `supervisor`, `admin`) y corregir o completar `rut`, `carrera` y `nivel_formativo` de cualquier cuenta sin modificar su correo `@ipss.cl`.

---

## 4. Almacenamiento Privado y Permisos (ISO/IEC 25010)

- El **100% de los documentos PDF** (fichas firmadas, certificados, RTM, Cartas de Seguro Escolar y Comprobantes de Inscripción) se resguardan en `storage/app/private/solicitudes/`.
- **Jamás** crear enlaces simbólicos desde `public/` hacia `storage/app/private/`.
- Verificar permisos de escritura del usuario del servidor web (`www-data` o equivalente) sobre:
  - `storage/` (incluyendo `storage/app/private/` y `storage/logs/`)
  - `bootstrap/cache/`
- Configurar respaldos periódicos tanto de la base de datos MySQL (`ipss_practicas_db`) como del volumen persistente `storage/app/private/`.

---

## 5. Secuencia de Despliegue

```bash
# 1. Instalar dependencias sin paquetes de desarrollo
composer install --no-dev --optimize-autoloader --no-interaction

# 2. Generar clave de aplicación (solo primer despliegue)
php artisan key:generate --force

# 3. Ejecutar migraciones de esquema
php artisan migrate --force

# 4. Pre-cargar cuenta administradora inicial (o ejecutar seeder controlado en QA)
# En QA con datos de prueba: php artisan db:seed --force
# En Producción: crear el primer usuario rol 'admin' con correo @ipss.cl vía tinker o SQL controlado

# 5. Optimizar cachés de producción
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

---

## 6. Checklist de Pruebas de Humo en QA

- [ ] Acceso a `/` muestra portada institucional y `/up` responde `200 OK`.
- [ ] Intento de acceso SSO con correo externo (no `@ipss.cl`) es rechazado.
- [ ] Acceso SSO con cuenta `@ipss.cl` crea o vincula perfil y redirige al panel de su rol.
- [ ] Cuentas de estudiantes pre-cargadas desde matrícula vinculan su `microsoft_id` al iniciar sesión por SSO conservando `rut`, `carrera` y `nivel_formativo` en sus PDFs oficiales.
- [ ] Postulación **Convencional** exige RUT chileno válido y PDF ≤ 10 MB; al aprobar emite Carta de Seguro Escolar en 1 página dentro de `storage/app/private/`.
- [ ] Postulación **Convalidación** exige ≥ 12 meses + certificados + RTM; al aprobar activa recordatorio EVA, no emite Seguro Escolar y genera Comprobante PDF.
- [ ] Postulación **Clínica Tecnológica** omite empresa, permite crear/unirse a grupos (2–3 integrantes) y bloquea un 4° integrante.
- [ ] Descarga de PDFs valida rol/titularidad (`403` para terceros no autorizados) y exportaciones CSV en Coordinación abren correctamente con tildes en Excel.
