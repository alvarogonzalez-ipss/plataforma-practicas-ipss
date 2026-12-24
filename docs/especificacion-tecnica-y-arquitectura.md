# Especificación Técnica, Arquitectura y Guía de Mantenimiento

**Proyecto:** Plataforma de Gestión de Prácticas Profesionales y Titulación — Instituto Profesional San Sebastián (IPSS)  
**Versión de entrega:** `1.2.0`  
**Estándar de referencia:** ISO/IEC 25010 (Seguridad, Mantenibilidad, Confiabilidad y Usabilidad)

---

## 1. Propósito y Problema que Resuelve

### 1.1 Problemática actual
La gestión de prácticas profesionales (~250 estudiantes por trimestre: **T1** en carreras técnicas y **T3** en ingenierías) históricamente depende de correos electrónicos, fichas dispersas y planillas manuales, lo que genera:
- Pérdida o duplicidad de documentos PDF con datos personales (RUT, certificados laborales, fichas firmadas).
- Falta de visibilidad en tiempo real para el estudiante sobre el estado de su postulación.
- Errores operativos al aplicar reglas distintas según modalidad (por ejemplo, emitir seguro escolar a una convalidación o permitir grupos con 1 o 4 integrantes en Clínica Tecnológica).
- Ausencia de trazabilidad auditable sobre quién observó, rechazó o aprobó una solicitud y por qué motivo.

### 1.2 Cómo lo resuelve la plataforma
La solución centraliza todo el ciclo de **postulación, validación documental, conformación de grupos, emisión automática de documentos oficiales y trazabilidad** en una aplicación web única con:
1. **Autenticación institucional Microsoft 365 (SSO)** restringida al dominio `@ipss.cl` y **RBAC** de 4 roles (`estudiante`, `coordinador`, `supervisor`, `admin`).
2. **Validación estricta de las 3 modalidades de práctica** y su articulación automática con la asignatura **Taller de Integración**:
   - **Práctica Profesional Convencional:** exige empresa, RUT chileno válido (Módulo 11), supervisor de empresa, 360 horas y PDF de ficha firmada. Fuerza `modalidad_taller = 'individual'`. Al aprobarse, emite automáticamente la **Carta de Presentación y Seguro Escolar (PDF)** en 1 página tamaño carta.
   - **Convalidación Laboral / Emprendimiento:** exige mínimo **12 meses** acreditados, certificado de antigüedad laboral **o** certificado de cotizaciones (mín. 12 meses) y **RTM inicial** en PDF. Fuerza `modalidad_taller = 'individual'`, **bloquea** la emisión de Seguro Escolar, activa el **recordatorio EVA** para entrega del RTM final y emite el **Comprobante Oficial de Inscripción (PDF)**.
   - **Clínica Tecnológica:** omite datos de empresa externa (en interfaz y backend), fuerza `modalidad_taller = 'grupal'` y habilita la conformación de equipos de **mínimo 2 y máximo 3 integrantes**, emitiendo el **Comprobante Oficial de Inscripción (PDF)** con la nómina del equipo al aprobarse.
3. **Máquina de estados auditable** (`enviada` → `en_revision` → `con_observaciones` / `rechazada` → `aprobada` / `anulada`) con registro inmutable en `historial_estados` y **motivo obligatorio** al observar o rechazar.
4. **Resguardo documental privado (ISO/IEC 25010):** el 100% de los PDFs (adjuntos y emitidos) se almacenan en `storage/app/private`, nunca en `public/`, con versionamiento automático (`v1`, `v2`, ...) y descarga por *stream* autenticado y autorizado por Policy.
5. **Notificaciones institucionales y reportería:** notificaciones in-app + correo HTML con membrete oficial IPSS, y exportación CSV (UTF-8 con BOM para Excel y sanitización anti-inyección de fórmulas) en Coordinación.
6. **Diseño 100% responsivo sin dependencias externas:** CSS institucional embebido en Blade (sin CDN ni Node/Vite requeridos en producción), adaptable a escritorio, tablet y móvil.

---

## 2. Stack Tecnológico

| Capa | Tecnología | Versión / Detalle |
|---|---|---|
| Lenguaje | PHP | `^8.3` |
| Framework Backend | Laravel | `^13.17` |
| Base de Datos | MySQL Server | `8.0` (Docker local puerto `3307`, esquema `ipss_practicas_db`, charset `utf8mb4`) |
| Vistas / Frontend | Blade + CSS nativo responsivo | Sin dependencias de Vite/CDN en tiempo de ejecución |
| SSO Institucional | `laravel/socialite` + `socialiteproviders/microsoft` | `^5.31` / `^4.10` (OAuth2 Microsoft Entra ID) |
| Emisión PDF | `barryvdh/laravel-dompdf` | `^3.1` (PDF tamaño carta con logo base64 embebido) |
| Calidad y Estilo | `laravel/pint` | `^1.27` (preset Laravel) |
| Testing | PHPUnit | `^12.5` (SQLite en memoria en CI/pruebas; **42 tests: 10 unitarios + 32 de integración/feature**) |
| CI/CD | GitHub Actions | `.github/workflows/ci.yml` (`pint --test` + `php artisan test` en PHP 8.3) |

---

## 3. Modelo de Arquitectura

La aplicación implementa una **arquitectura monolítica modular en capas (MVC + Capa de Servicios + Políticas de Autorización)** para desacoplar las reglas críticas del IPSS de los controladores HTTP:

```mermaid
flowchart TB
    Browser["Navegador Web (Escritorio / Tablet / Móvil)"] --> WebServer["Nginx / Apache (DocumentRoot: /public)"]
    WebServer --> Routing["routes/web.php + Middlewares (auth, activo, rol)"]
    Routing --> Controllers["Controladores HTTP (Auth, Estudiante, Coordinador, Supervisor, Admin, Documentos)"]
    Controllers --> Requests["FormRequests + App\\Rules\\RutChileno (Validación entrada y PDF <= 10 MB)"]
    Controllers --> Policies["Policies RBAC (Solicitud, DocumentoSolicitud, GrupoTaller, User)"]
    Controllers --> Services["Capa de Servicios de Negocio"]

    subgraph Services["Capa de Servicios (app/Services)"]
        S1["AutenticacionInstitucionalService (SSO MS365 @ipss.cl)"]
        S2["SolicitudService (Máquina de estados y reglas por modalidad)"]
        S3["GrupoTallerService (Cupos 2-3 con lockForUpdate)"]
        S4["DocumentoPrivadoService (Versionado y stream privado)"]
        S5["SeguroEscolarService / ComprobanteInscripcionService (DomPDF)"]
    end

    Services --> Models["Modelos Eloquent ORM (app/Models)"]
    Services --> Notifications["SolicitudEstadoActualizadoNotification (DB + Mail HTML IPSS)"]
    Models --> DB[("MySQL 8.0 (ipss_practicas_db)")]
    S4 --> Storage[("Disco Privado (storage/app/private/solicitudes)")]
    S5 --> Storage
    S1 -.-> EntraID["Microsoft Entra ID (OAuth2 Single Tenant)"]
    Notifications -.-> SMTP["Servidor SMTP Corporativo IPSS"]
```

### Principios clave de diseño
- **Controladores delgados:** los controladores solo autorizan (`Policy`), validan (`FormRequest`), delegan a un `Service` y retornan vista/redirección/stream.
- **Doble barrera de integridad:** las reglas de negocio críticas se validan en **FormRequest** (capa HTTP), en **Services** (capa de dominio dentro de `DB::transaction` + `lockForUpdate`) y en hooks de **Modelos Eloquent** (por ejemplo, `Solicitud::booted()` fuerza siempre `modalidad_taller` y `DocumentoSolicitud::booted()` rechaza rutas públicas o *path traversal*).
- **Notificaciones transaccionalmente seguras:** los correos e inserciones en `notifications` se despachan con `DB::afterCommit(...)` para nunca notificar cambios que hayan hecho *rollback*.

### 3.1 Principios SOLID aplicados y justificación

| Principio | Implementación concreta en el código | Justificación de ingeniería |
|---|---|---|
| **S — Single Responsibility (Responsabilidad Única)** | Cada caso de uso está separado por capa y responsabilidad: `SolicitudService` (ciclo de vida y estados), `GrupoTallerService` (cupos 2–3 y validación de equipos), `DocumentoPrivadoService` (almacenamiento y versionado privado), `SeguroEscolarService` y `ComprobanteInscripcionService` (emisión DomPDF), `AutenticacionInstitucionalService` (SSO `@ipss.cl`), `RutChileno` (regla Módulo 11) y `FormRequests` por acción (`StoreSolicitudRequest`, `SubsanarSolicitudRequest`, `TransicionarEstadoRequest`). | Evita controladores monolíticos, reduce el acoplamiento y permite modificar reglas de negocio, validaciones o plantillas PDF sin afectar otras capas. |
| **O — Open/Closed (Abierto/Cerrado)** | Reglas gobernadas por constantes y mapas declarativos (`Solicitud::MODALIDADES`, `Solicitud::ETIQUETAS_ESTADO`, `SolicitudService::TRANSICIONES_VALIDAS`) y extensión vía contratos de Laravel (`ValidationRule` en `RutChileno`, `Notification` en `SolicitudEstadoActualizadoNotification`). | Permite agregar estados, reglas de validación o canales de notificación sin reescribir la lógica transversal del sistema. |
| **L — Liskov Substitution (Sustitución de Liskov)** | Los `FormRequest` heredan de `Illuminate\Foundation\Http\FormRequest`, las reglas personalizadas implementan `Illuminate\Contracts\Validation\ValidationRule`, las notificaciones extienden `Illuminate\Notifications\Notification` y `AutenticacionInstitucionalService` recibe el contrato `Laravel\Socialite\Contracts\User`. | Garantiza intercambiabilidad transparente de implementaciones reales y *fakes/mocks* en pruebas automatizadas (por ejemplo, mock de Socialite en `AuthRbacTest`). |
| **I — Interface Segregation (Segregación de Interfaces)** | Las políticas de autorización están segregadas por agregado de dominio (`SolicitudPolicy`, `DocumentoSolicitudPolicy`, `GrupoTallerPolicy`, `UserPolicy`) y los controladores están segregados por rol (`Estudiante\*`, `Coordinador\*`, `Supervisor\*`, `Admin\*`). | Cada rol y recurso depende únicamente de las capacidades que le corresponden, evitando permisos acoplados o sobrescritos accidentalmente. |
| **D — Dependency Inversion (Inversión de Dependencias)** | Los controladores y servicios declaran sus colaboradores por constructor mediante inyección de dependencias (`SolicitudService` recibe `DocumentoPrivadoService`, `SeguroEscolarService`, `ComprobanteInscripcionService` y `GrupoTallerService`; `AutenticacionInstitucionalService` depende del contrato `SocialiteUser`). | Desacopla la instanciación concreta, facilita el contenedor IoC de Laravel y permite aislar pruebas unitarias y de integración. |

### 3.2 Patrones de diseño implementados

| Patrón | Ubicación en el proyecto | Propósito concreto |
|---|---|---|
| **MVC + Service Layer (Arquitectura en Capas)** | `app/Http/Controllers/`, `app/Services/`, `app/Models/`, `resources/views/` | Desacopla presentación y transporte HTTP de las reglas de negocio del IPSS y de la persistencia en MySQL. |
| **Finite State Machine (Máquina de Estados)** | `SolicitudService::TRANSICIONES_VALIDAS` y `transicionarEstado()` | Restringe las transiciones válidas (`enviada` → `en_revision` → `con_observaciones` / `rechazada` → `aprobada` / `anulada`) evitando saltos ilegales y exigiendo motivo obligatorio cuando corresponde. |
| **Policy / Authorization Strategy (RBAC)** | `app/Policies/*` + middlewares `EnsureUserHasRole` y `EnsureUserIsActive` | Centraliza las reglas de acceso por rol, estado activo y pertenencia del recurso, separando autorización de la lógica de negocio. |
| **Form Object (`FormRequest`) + Trait reutilizable** | `app/Http/Requests/*` y `ExtraeArchivosPdf` | Encapsula validación de entrada HTTP por modalidad, tipo MIME PDF y tamaño máximo de 10 MB antes de invocar servicios. |
| **Observer / Lifecycle Hooks** | `Solicitud::booted()`, `DocumentoSolicitud::booted()`, `HistorialEstado::booted()`, `GrupoTaller::booted()` | Actúa como última línea de defensa en el modelo: fuerza `modalidad_taller`, bloquea rutas públicas/*path traversal*, exige motivo en rechazos/observaciones y valida cupos `2..3`. |
| **Pessimistic Locking + Unit of Work** | `DB::transaction()` + `lockForUpdate()` en `SolicitudService` y `GrupoTallerService` | Previene condiciones de carrera (por ejemplo, dos estudiantes tomando simultáneamente el 3.er cupo de un grupo o transiciones concurrentes) y garantiza atomicidad entre estado, PDF e historial. |
| **Factory & Idempotent Seeder** | `database/factories/UserFactory.php`, `UsersInstitucionalesSeeder`, `SolicitudesPracticasSeeder` | Permite reproducir escenarios completos de prueba y demostración en vivo sin duplicar registros. |

---

## 4. Flujos de Negocio y Máquina de Estados

### 4.1 Flujo de Autenticación Institucional (SSO Microsoft 365)

```mermaid
sequenceDiagram
    actor U as Usuario (@ipss.cl)
    participant App as Plataforma Prácticas IPSS
    participant MS as Microsoft Entra ID
    participant DB as MySQL (users)

    U->>App: Clic en "Ingresar con Microsoft 365"
    App->>MS: Redirección OAuth2 (Single Tenant)
    MS-->>App: Callback con perfil (microsoft_id, email, name)
    App->>App: Valida dominio permitido (@ipss.cl)
    alt Dominio externo (ej. @gmail.com)
        App-->>U: Rechazo con mensaje de error
    else Dominio @ipss.cl válido
        App->>DB: Busca por microsoft_id o email
        alt Usuario pre-cargado o existente
            App->>App: Verifica activo = true
            App->>DB: Vincula microsoft_id si faltaba
        else Usuario nuevo
            App->>DB: Crea cuenta rol='estudiante', activo=true
        end
        App-->>U: Inicia sesión y redirige al panel de su rol (/dashboard)
    end
```

### 4.2 Máquina de Estados de Solicitudes (`solicitudes.estado`)

```mermaid
stateDiagram-v2
    [*] --> enviada : Estudiante postula
    enviada --> en_revision : Coordinador toma revisión
    enviada --> anulada : Estudiante o Coordinador anula

    en_revision --> con_observaciones : Coordinador observa (motivo obligatorio)
    en_revision --> rechazada : Coordinador rechaza (motivo obligatorio)
    en_revision --> aprobada : Coordinador aprueba (+ PDF automático + Notificación)
    en_revision --> anulada : Estudiante o Coordinador anula

    con_observaciones --> enviada : Estudiante subsana (PDF v2+)
    con_observaciones --> en_revision : Coordinador retoma revisión
    con_observaciones --> anulada : Estudiante o Coordinador anula

    aprobada --> anulada : Solo Coordinador/Admin anula
    rechazada --> [*]
    anulada --> [*]
```

### 4.3 Reglas Automáticas al Aprobar (`SolicitudService::aplicarReglasAprobacion`)

| Modalidad | `modalidad_taller` | Seguro Escolar PDF | Comprobante PDF | Recordatorio EVA | Notificación (BD + Correo) |
|---|---|---|---|---|---|
| `convencional` | `individual` | **Sí** (automático) | No | No | Sí (aviso Seguro Escolar) |
| `convalidacion` | `individual` | **No** (bloqueado) | **Sí** (automático) | **Sí** (activo) | Sí (aviso RTM Final en EVA) |
| `clinica_tecnologica` | `grupal` (2–3) | **No** (bloqueado) | **Sí** (con integrantes) | No | Sí (aviso equipo 2–3) |

### 4.4 Reglas de Grupos de Taller (`GrupoTallerService` y `GrupoTallerPolicy`)
- Solo estudiantes con solicitud activa en modalidad `clinica_tecnologica` pueden crear o unirse a un grupo del **mismo año y trimestre**.
- Un grupo admite estrictamente **mínimo 2 y máximo 3 integrantes** (`lockForUpdate` evita condiciones de carrera en el 3.er cupo).
- Al llegar a 3 integrantes pasa automáticamente a estado `completo`.
- Coordinación solo puede ejecutar **Validar Grupo** cuando el grupo tiene entre 2 y 3 integrantes activos.
- Una vez en estado **`validado`**, el grupo queda **bloqueado**: nadie puede unirse ni salirse.
- Si una solicitud pasa a `rechazada` o `anulada`, el sistema la desvincula automáticamente del grupo (mientras no esté validado); si el grupo queda con 0 integrantes, se elimina automáticamente.

---

## 5. Modelo de Datos y Seguridad Documental

El modelo entidad-relación completo (columnas, tipos, índices y claves foráneas) está documentado en **[docs/diagrama-er.md](diagrama-er.md)**.

### 5.1 Resumen de tablas
- **Dominio IPSS (`database/migrations/2026_11_01_000003_create_ipss_practicas_schema.php`):**
  - `users` (extendida con `rut`, `rol`, `carrera`, `nivel_formativo`, `microsoft_id`, `activo`).
  - `solicitudes` (datos de período, modalidad, empresa/supervisor externo, horas, meses de experiencia, flags `seguro_escolar_emitido` y `recordatorio_eva_enviado`, referencias a `estudiante_id`, `supervisor_id`, `revisado_por`).
  - `documentos_solicitud` (metadatos, `tipo_documento`, `version`, `ruta_privada`, `mime_type`, `peso_kb`).
  - `historial_estados` (auditoría de cada transición con `usuario_id`, `estado_anterior`, `estado_nuevo`, `motivo_u_observacion`).
  - `grupos_taller` y `grupo_taller_user` (pivote ternario `grupo_taller_id` + `estudiante_id` + `solicitud_id`).
- **Infraestructura Laravel:** `notifications` (`2026_11_23_000004_create_notifications_table.php`), `sessions`, `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs`, `migrations`.

### 5.2 Seguridad ISO/IEC 25010
- **Aislamiento de archivos:** `config/filesystems.php` define el disco `local` apuntando a `storage/app/private`. `DocumentoSolicitud` bloquea cualquier ruta con `..`, `/public/`, `storage/app/public` o `public/`.
- **Descarga controlada:** `GET /documentos/{documento}/descargar` valida `DocumentoSolicitudPolicy::download` (solo el estudiante titular, el supervisor asignado a esa solicitud, un coordinador o un admin).
- **Validación de archivos:** `mimetypes:application/pdf`, tamaño máximo `10240 KB` (10 MB) y nombre aleatorio UUID en disco para evitar colisiones o adivinación de rutas.
- **Anti-inyección CSV:** las exportaciones prefijan con `'` cualquier celda que inicie con `=`, `+`, `-`, `@`, `\t` o `\r`, y usan UTF-8 con BOM y separador `;`.
- **Bloqueo de login local en producción:** `AuthController::permiteLoginLocal()` habilita el formulario por contraseña **únicamente** cuando `app()->environment(['local', 'testing'])`. En `qa`, `staging` o `production` retorna `403`.

---

## 6. Inventario Completo de Módulos

### 6.1 Matriz de Rutas (`routes/web.php`)

| Módulo / Middleware | Método y URI | Controlador / Acción | Descripción |
|---|---|---|---|
| Público | `GET /` | Closure → `welcome` | Portada institucional IPSS |
| Público (`health`) | `GET /up` | Laravel Health | Sonda de salud HTTP (`200 OK`) |
| `guest` | `GET /login`, `POST /login` | `Auth\AuthController` | Login institucional y acceso local dev |
| `guest` | `GET /auth/microsoft/redirect`, `GET /auth/microsoft/callback` | `Auth\MicrosoftAuthController` | Flujo OAuth2 Microsoft 365 |
| `auth` | `POST /logout` | `Auth\AuthController@logout` | Cierre de sesión |
| `auth`, `activo` | `GET /dashboard` | Closure | Redirección automática al panel según rol |
| `auth`, `activo` | `GET /documentos/{documento}/descargar` | `DocumentoSolicitudController@descargar` | Descarga segura por *stream* desde disco privado |
| `auth`, `activo` | `POST /notificaciones/leer` | `NotificacionController@marcarTodasLeidas` | Marca notificaciones in-app como leídas |
| `rol:estudiante` | `GET /estudiante/panel` | `Estudiante\SolicitudController@index` | Panel de solicitudes, notificaciones y PDFs |
| `rol:estudiante` | `GET /estudiante/solicitudes/crear`, `POST /estudiante/solicitudes` | `Estudiante\SolicitudController@create/store` | Postulación por modalidad |
| `rol:estudiante` | `GET /estudiante/solicitudes/{solicitud}` | `Estudiante\SolicitudController@show` | Detalle, documentos e historial |
| `rol:estudiante` | `POST /estudiante/solicitudes/{solicitud}/subsanar` | `Estudiante\SolicitudController@subsanar` | Subsanación de observaciones + PDF v2+ |
| `rol:estudiante` | `POST /estudiante/solicitudes/{solicitud}/anular` | `Estudiante\SolicitudController@anular` | Anulación de solicitud no aprobada |
| `rol:estudiante` | `GET/POST /estudiante/grupos`, `.../unirse`, `.../salir` | `Estudiante\GrupoTallerController` | Gestión de equipos Clínica Tecnológica |
| `rol:coordinador,admin` | `GET /coordinador/panel` | `Coordinador\RevisionSolicitudController@index` | Bandeja filtrable con KPIs por estado |
| `rol:coordinador,admin` | `GET /coordinador/solicitudes/exportar` | `Coordinador\RevisionSolicitudController@exportar` | Exportación CSV filtrada de solicitudes |
| `rol:coordinador,admin` | `GET /coordinador/solicitudes/{solicitud}` | `Coordinador\RevisionSolicitudController@show` | Revisión y resolución de solicitud |
| `rol:coordinador,admin` | `POST /coordinador/solicitudes/{solicitud}/estado` | `Coordinador\RevisionSolicitudController@transicionar` | Cambio de estado + asignación supervisor |
| `rol:coordinador,admin` | `GET /coordinador/grupos`, `.../exportar`, `POST .../validar` | `Coordinador\GrupoTallerController` | Listado, exportación CSV y validación de grupos |
| `rol:supervisor,admin` | `GET /supervisor/panel`, `GET /supervisor/solicitudes/{solicitud}` | `Supervisor\PanelController` | Consulta de solo lectura de asignados |
| `rol:admin` | `GET /admin/panel` | `Admin\PanelController@index` | Métricas consolidadas por rol/estado/modalidad |
| `rol:admin` | `GET/POST/PUT/PATCH /admin/usuarios...` | `Admin\UserController` | CRUD institucional de cuentas, roles y estado activo |

### 6.2 Organización del código fuente
- **Modelos (`app/Models/`):** `User`, `Solicitud`, `DocumentoSolicitud`, `HistorialEstado`, `GrupoTaller`, `GrupoTallerUser`.
- **Servicios (`app/Services/`):** `AutenticacionInstitucionalService`, `SolicitudService`, `GrupoTallerService`, `DocumentoPrivadoService`, `SeguroEscolarService`, `ComprobanteInscripcionService`.
- **Policies (`app/Policies/`):** `SolicitudPolicy`, `DocumentoSolicitudPolicy`, `GrupoTallerPolicy`, `UserPolicy` (registradas en `AppServiceProvider`).
- **Middlewares (`app/Http/Middleware/`):** `EnsureUserIsActive` (`activo`), `EnsureUserHasRole` (`rol`) (registrados en `bootstrap/app.php`).
- **FormRequests (`app/Http/Requests/`):** `StoreSolicitudRequest`, `SubsanarSolicitudRequest`, `StoreGrupoTallerRequest`, `TransicionarEstadoRequest`, `StoreUserRequest`, `UpdateUserRequest`, `LoginLocalRequest` + trait `ExtraeArchivosPdf`.
- **Reglas personalizadas (`app/Rules/`):** `RutChileno` (formato y dígito verificador Módulo 11).
- **Notificaciones (`app/Notifications/`):** `SolicitudEstadoActualizadoNotification` (canales `database` y `mail`).
- **Vistas (`resources/views/`):**
  - `layouts/app.blade.php` (layout maestro con CSS responsivo y barra móvil **☰ Menú**).
  - `welcome.blade.php` y `auth/login.blade.php` (páginas públicas autocontenidas).
  - `partials/` (`barra-estado`, `estado-badge`, `detalle-solicitud-info`) y `pagination/ipss.blade.php`.
  - `estudiante/`, `coordinador/`, `supervisor/`, `admin/`.
  - `pdf/` (`seguro-escolar.blade.php`, `comprobante-inscripcion.blade.php`) y `emails/` (`solicitud-estado-actualizado.blade.php`).
- **Localización (`lang/es/`):** `validation.php`, `auth.php`, `pagination.php`, `passwords.php`.
- **Seeders (`database/seeders/`):** `UsersInstitucionalesSeeder` (15 usuarios en 4 roles), `SolicitudesPracticasSeeder` (escenarios de las 3 modalidades, 2 grupos y PDFs reales).
- **Pruebas automatizadas (`tests/`):** 12 archivos (**10 pruebas unitarias** en `tests/Unit/` + **32 pruebas de integración/feature** en `tests/Feature/`, total **42 tests**) cubriendo lógica de dominio (RUT Módulo 11, máquina de estados, reglas y policies), servicios, RBAC/SSO, controladores/vistas, responsividad, comprobantes/notificaciones, correo/PDFs con logo, exportación CSV y seeders. Ver **[docs/plan-de-pruebas-y-uat.md](plan-de-pruebas-y-uat.md)**.

---

## 7. Infraestructura

### 7.1 Entorno de Desarrollo Local
- **Base de datos:** `docker-compose.yml` levanta `mysql:8.0` (`container_name: mysql-ipss`) mapeado en el puerto host **`3307` → `3306`** con volumen persistente `mysql_ipss_data`.
- **Aplicación:** `php artisan serve --host=0.0.0.0 --port=8000` (PHP 8.3+).
- **Correos:** `MAIL_MAILER=log` escribe los correos renderizados en `storage/logs/laravel.log`.

### 7.2 Arquitectura Objetivo en QA y Producción (Área de TI IPSS)
- **Servidor Web:** Nginx o Apache con HTTPS obligatorio (TLS 1.2+) y `DocumentRoot` apuntando estrictamente a `/public`.
- **Runtime:** PHP-FPM `8.3+` con OPcache activo y límites de subida ≥ `12M`.
- **Base de Datos:** MySQL `8.0+` dedicado con usuario de aplicación con privilegios mínimos sobre `ipss_practicas_db` y respaldo diario automatizado.
- **Almacenamiento persistente:** volumen montado en `storage/app/private` con respaldo sincronizado junto a la BD.
- **Integraciones externas:** Microsoft Entra ID (Single Tenant `@ipss.cl`) y servidor SMTP corporativo IPSS.
- Para el paso a paso exacto de configuración de servidor, Entra ID, Nginx/Apache, permisos y pruebas de humo, consultar **[docs/despliegue-qa-ti.md](despliegue-qa-ti.md)**.

---

## 8. Guía de Mantenimiento y Extensibilidad (Cómo Modificar la Plataforma)

### 8.1 Cómo modificar vistas, estilos y branding
- **Estilos globales y responsividad:** todo el CSS de los paneles autenticados reside en `resources/views/layouts/app.blade.php` (sin compilación Vite). Los breakpoints están en `1024px`, `900px`, `768px`, `640px` y `540px`.
  - Si agregas una tabla nueva en cualquier vista, envuélvela en `<div class="table-responsive"><table class="table-mobile-cards">...` y añade `data-label="Nombre Columna"` en cada `<td>` para heredar automáticamente el modo tarjetas en móvil.
- **Portada y Login:** `resources/views/welcome.blade.php` y `resources/views/auth/login.blade.php` tienen su CSS embebido propio.
- **Logo y favicon:** actualizar ambos archivos fuente y públicos:
  - Logo barra/PDF/correo: `resources/img/logo_ipss.png` y `public/img/logo_ipss.png`.
  - Favicon navegador: `resources/img/ico_ipss.png` y `public/img/ico_ipss.png`.
- **Etiquetas legibles de estados:** fuente única de verdad en `Solicitud::ETIQUETAS_ESTADO` (`app/Models/Solicitud.php`). Cambiar una etiqueta ahí la actualiza automáticamente en tarjetas KPI, badges, selectores, historial y correos.

### 8.2 Cómo modificar los PDFs y el correo institucional
- **Seguro Escolar PDF:** editar `resources/views/pdf/seguro-escolar.blade.php` (datos inyectados en `app/Services/SeguroEscolarService.php` y `SolicitudesPracticasSeeder.php`). *Importante:* mantener el uso de tablas HTML (evitar `flexbox`/`grid` que DomPDF no soporta bien) y verificar que siga cabiendo en **1 sola página tamaño carta**.
- **Comprobante de Inscripción PDF (Convalidación / Clínica):** editar `resources/views/pdf/comprobante-inscripcion.blade.php` y `app/Services/ComprobanteInscripcionService.php`.
- **Correo de notificación:** editar `resources/views/emails/solicitud-estado-actualizado.blade.php` y `app/Notifications/SolicitudEstadoActualizadoNotification.php`. El logo se incrusta con `$message->embed(...)` para garantizar visibilidad inmediata en Outlook / Microsoft 365.

### 8.3 Cómo ajustar reglas de negocio existentes
- **Horas de práctica convencional o meses mínimos de convalidación:** modificar las constantes `Solicitud::HORAS_CONVENCIONAL` (`360`) o `Solicitud::MESES_MINIMOS_CONVALIDACION` (`12`) en `app/Models/Solicitud.php` y actualizar textos/pruebas asociados.
- **Límite de integrantes en grupos de Taller:** constantes `GrupoTaller::MIN_INTEGRANTES` (`2`) y `GrupoTaller::MAX_INTEGRANTES` (`3`) en `app/Models/GrupoTaller.php`.
- **Transiciones permitidas de estados:** matriz `SolicitudService::TRANSICIONES_VALIDAS` en `app/Services/SolicitudService.php`.
- **Estados que exigen motivo obligatorio:** constante `Solicitud::ESTADOS_CON_MOTIVO_OBLIGATORIO` en `app/Models/Solicitud.php`.
- **Dominio institucional permitido:** variable de entorno `MICROSOFT_ALLOWED_DOMAIN` (por defecto `ipss.cl`, leída en `config/services.php` y `AutenticacionInstitucionalService.php`).

### 8.4 Cómo agregar un nuevo campo a una Solicitud (checklist paso a paso)
1. **Base de datos:** crear migración `php artisan make:migration add_campo_to_solicitudes_table` y actualizar `docs/diagrama-er.md`.
2. **Modelo:** añadir el campo a `$fillable` (y `casts()` si aplica) en `app/Models/Solicitud.php`.
3. **Validación:** añadir reglas en `StoreSolicitudRequest.php` y `SubsanarSolicitudRequest.php` (más traducción de atributo en `lang/es/validation.php`).
4. **Lógica de negocio:** persistir/normalizar el campo en `SolicitudService::validarYNormalizarPorModalidad()`.
5. **Interfaz:** agregar el input en `resources/views/estudiante/solicitudes/create.blade.php` (y `show.blade.php` si es subsanable) y mostrarlo en `resources/views/partials/detalle-solicitud-info.blade.php`.
6. **Reportes/PDFs (si aplica):** incluirlo en el CSV de `Coordinador\RevisionSolicitudController::exportar` y en las plantillas `resources/views/pdf/`.
7. **Pruebas:** añadir caso de prueba en `tests/Feature/ControladoresYVistasTest.php` o `ServiciosNegocioTest.php`.

### 8.5 Cómo extender un módulo (ej. Fase 2: Bitácora del Supervisor o Nueva Modalidad)
- **Extender el rol Supervisor (actualmente solo lectura):**
  1. Agregar migración/modelo (ej. `seguimientos_practica`).
  2. Agregar rutas `POST` dentro del grupo `supervisor` en `routes/web.php` y métodos en `app/Http/Controllers/Supervisor/PanelController.php` (o nuevo controlador dedicado).
  3. Crear método de autorización en `SolicitudPolicy.php` (verificando `$solicitud->supervisor_id === $user->id`) y formulario en `resources/views/supervisor/solicitudes/show.blade.php`.
- **Agregar una nueva modalidad de práctica:**
  1. Incorporar la nueva constante en `Solicitud::MODALIDADES` y nueva migración si el ENUM de MySQL lo requiere.
  2. Definir su regla de `modalidad_taller` en `Solicitud::booted()`, su validación en `StoreSolicitudRequest` y `SolicitudService::validarYNormalizarPorModalidad()`, y su regla de aprobación en `SolicitudService::aplicarReglasAprobacion()`.
  3. Actualizar el selector y script condicional en `resources/views/estudiante/solicitudes/create.blade.php`.

### 8.6 Verificación obligatoria antes de cualquier Pull Request
```bash
# 1. Formatear y verificar estilo de código (Laravel Pint)
vendor/bin/pint --test

# 2. Ejecutar suite completa de pruebas automatizadas
php artisan test

# 3. Verificar que no existan archivos temporales en public/ ni credenciales en git
git status
```
Seguir el flujo Gitflow: crear rama `feat/...` o `fix/...` desde `develop`, actualizar `CHANGELOG.md`, abrir Pull Request hacia `develop` y, tras validar CI en verde, promover `develop` hacia `main`.
