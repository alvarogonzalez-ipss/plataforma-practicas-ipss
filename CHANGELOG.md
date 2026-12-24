# Changelog

Todos los cambios notables en la **Plataforma de Gestión de Prácticas y Titulación — IPSS** serán documentados en este archivo.

El formato está basado en [Keep a Changelog](https://keepachangelog.com/es-ES/1.1.0/), y este proyecto adhiere a [Semantic Versioning](https://semver.org/lang/es/).

> **Guía rápida para el equipo (antes de abrir un Pull Request a `develop`):**
> Agrega una entrada en la versión correspondiente (o en `[Unreleased]` si está en curso) indicando la fecha (`YYYY-MM-DD`), la rama asociada y las categorías aplicables (`Agregado`, `Cambiado`, `Corregido`, `Seguridad`).

---

## [1.2.0] - 2026-12-23

### Agregado
- **Cierre integral de calidad, pruebas unitarias y paquete documental EA3 (`IF406IINF`):**
  - `tests/Unit/RutChilenoTest.php`, `tests/Unit/ReglasDominioSolicitudTest.php` y `tests/Unit/PoliticasAutorizacionUnitTest.php`: suite de **10 pruebas unitarias** puras sobre lógica de dominio (algoritmo RUT Módulo 11, constantes normativas IPSS, máquina de estados, validación de dominio `@ipss.cl`, rutas por rol y políticas RBAC `SolicitudPolicy`, `DocumentoSolicitudPolicy`, `UserPolicy`), elevando la suite total a **42 tests**.
  - `docs/plan-de-pruebas-y-uat.md`: plan de pruebas formal con matriz de cobertura, **18 casos de prueba formales (`CP-01`–`CP-18`)** trazados a pruebas automatizadas y registro de sesión de pruebas con usuario final (UAT).
  - `docs/informe-ejecutivo.md`: informe ejecutivo de 2 páginas en lenguaje no técnico detallando problemática, solución implementada, impacto institucional y próximos pasos.
  - `docs/manual-de-usuario.md`: manual de usuario operativo en el repositorio cubriendo acceso Microsoft 365, los 4 roles (`Estudiante`, `Coordinador`, `Supervisor`, `Administrador`), flujos por modalidad, grupos 2–3, exportación CSV, FAQ y cuentas de prueba local.

### Cambiado
- `docs/especificacion-tecnica-y-arquitectura.md`: incorporación explícita de las secciones **3.1 Principios SOLID aplicados y justificación** y **3.2 Patrones de diseño implementados**, y actualización de inventario a **42 tests (10 unitarios + 32 integración/feature)**.
- `README.md`: agregados comandos de verificación (`pint --test` y `php artisan test`) y enlaces a toda la documentación oficial de cierre en `docs/`.

### Eliminado
- `tests/Unit/ExampleTest.php`: reemplazado por la suite real de pruebas unitarias de dominio.

---

## [1.1.0] - 2026-12-18

### Agregado
- **Paquete formal de entrega técnica, branding completo en PDFs/correos y documentación TI:**
  - `docs/especificacion-tecnica-y-arquitectura.md`: especificación técnica integral del proyecto (problema, stack exacto, arquitectura en capas con diagramas Mermaid, máquina de estados, inventario de rutas/módulos, infraestructura y guía paso a paso de mantenimiento y extensibilidad).
  - `resources/views/emails/solicitud-estado-actualizado.blade.php` y `docs/preview-correo-notificacion.jpg`: plantilla HTML institucional en español para correos de notificación con logotipo IPSS embebido vía CID (`$message->embed`), compatible con Microsoft 365 / Outlook, y captura de referencia.
  - `public/img/ico_ipss.png` y `resources/img/ico_ipss.png`: favicon institucional IPSS configurado en portada, inicio de sesión y todos los paneles.
  - `Tests\Feature\ComprobantesYNotificacionesTest` y `Tests\Feature\AdminUsuariosYPortadaTest`: cobertura automatizada para favicon, correo institucional en español y membretes PDF con logo base64.

### Cambiado
- `resources/views/pdf/seguro-escolar.blade.php` y `resources/views/pdf/comprobante-inscripcion.blade.php`: incorporación de cabecera institucional azul IPSS (`#0f3d6e`) con logotipo embebido en base64 manteniendo ajuste limpio en 1 página tamaño carta.
- `docs/despliegue-qa-ti.md`: ampliado a manual operativo completo para el Área de TI (paquetes PHP 8.3, `php.ini`, SQL de aprovisionamiento MySQL con mínimo privilegio, pasos exactos de Microsoft Entra ID, pre-carga SQL de matrícula Día 1, configuración lista para producción de Nginx/Apache, permisos/respaldos ISO 25010, actualización, rollback y checklist formal de aceptación QA).
- `README.md`: corregido enlace de clonación y actualizados los accesos a toda la documentación oficial de entrega en `docs/`.

### Eliminado
- `AGENTS.md` y `CLAUDE.md`: removidos archivos auxiliares internos de desarrollo del repositorio de entrega.

---

## [1.0.3] - 2026-12-16

### Corregido
- **Responsividad móvil y tablet en todas las vistas Blade (`fix/responsividad-movil-vistas`):**
  - `resources/views/layouts/app.blade.php`: incorporación de media queries (`1024px`, `900px`, `768px`, `640px`, `540px`), barra superior con botón colapsable **☰ Menú** para móvil, grillas responsivas (`.kpi-grid`, `.kpi-grid-4`, `.grid-4`, `.grid-2`, `.span-2`, `.timeline-steps`) y patrón de tablas adaptables (`.table-responsive` + `.table-mobile-cards` con atributos `data-label`).
  - `resources/views/coordinador/panel.blade.php` y `resources/views/coordinador/grupos/index.blade.php`: corrección del quiebre en móvil provocado por `grid-column: span 2` fijo en el filtro de búsqueda, tarjetas KPI en grilla balanceada (`6 → 3 → 2` columnas) y tablas transformadas en tarjetas apiladas en pantallas pequeñas.
  - `resources/views/partials/detalle-solicitud-info.blade.php`, `resources/views/admin/` (`panel`, `usuarios/index`, `create`, `edit`), `resources/views/supervisor/panel.blade.php`, `resources/views/estudiante/` (`panel`, `grupos/index`, `solicitudes/create`), `resources/views/welcome.blade.php` y `resources/views/auth/login.blade.php`: soporte responsivo completo sin desbordes horizontales ni cambios a la identidad visual de escritorio.
  - `Tests\Feature\ControladoresYVistasTest`: prueba automatizada verificando el menú móvil, grillas y tablas responsivas en paneles principales.

---

## [1.0.2] - 2026-12-14

### Corregido
- **Etiquetas legibles para estados de solicitudes en vistas y trazabilidad (`fix/etiquetas-estados-solicitudes`):**
  - `App\Models\Solicitud`: incorporación de `ETIQUETAS_ESTADO` y `Solicitud::etiquetaEstado()` como fuente única de etiquetas legibles en español con tildes (`Enviada`, `En revisión`, `Con observaciones`, `Rechazada`, `Aprobada`, `Anulada`).
  - `resources/views/partials/detalle-solicitud-info.blade.php` y `resources/views/partials/estado-badge.blade.php`: renderizado de transiciones en el historial mediante badges institucionales formateados en lugar de mostrar valores crudos de base de datos (`en_revision`, `con_observaciones`).
  - `resources/views/coordinador/panel.blade.php`, `resources/views/coordinador/solicitudes/show.blade.php` y `App\Notifications\SolicitudEstadoActualizadoNotification`: unificación de etiquetas de estado en tarjetas resumen, selectores, aviso de estado terminal y notificaciones.
  - `Tests\Feature\ControladoresYVistasTest`: verificación automatizada de etiquetas de estado legibles sin guiones bajos visibles en historial y panel de coordinación.

---

## [1.0.1] - 2026-12-12

### Agregado
- **Logo Institucional IPSS en todas las páginas (`feat/logo-institucional-ipss`):**
  - `resources/img/logo_ipss.png` y `public/img/logo_ipss.png`: incorporación del isotipo y logotipo oficial del IPSS.
  - `resources/views/layouts/app.blade.php`, `resources/views/welcome.blade.php` y `resources/views/auth/login.blade.php`: barra institucional con el logo en la esquina superior izquierda en portada, inicio de sesión y todos los paneles por rol.
  - `Tests\Feature\AdminUsuariosYPortadaTest`: verificación automatizada de renderizado del logo en `/`, `/login` y panel autenticado.

---

## [0.9.0] - 2026-12-11

### Agregado
- **Exportación CSV, Traducción ES, Validación RUT Chileno, CI y Guía TI/QA (`feat/cierre-calidad-exportacion-ci`):**
  - `lang/es/` (`validation.php`, `auth.php`, `pagination.php`, `passwords.php`): localización completa al español de mensajes de validación, autenticación y atributos de formulario.
  - `App\Rules\RutChileno`: validación estricta de formato y dígito verificador Módulo 11 aplicada en `StoreSolicitudRequest`, `SubsanarSolicitudRequest`, `StoreUserRequest`, `UpdateUserRequest`, `UserFactory` y seeders institucionales.
  - `Coordinador\RevisionSolicitudController::exportar` y `Coordinador\GrupoTallerController::exportar`: exportación de nóminas filtradas en CSV UTF-8 con BOM para Excel (`;`) y sanitización contra inyección de fórmulas (ISO/IEC 25010), con botones directos en las vistas de Coordinación.
  - `.github/workflows/ci.yml`: pipeline automático de GitHub Actions ejecutando `vendor/bin/pint --test` y `php artisan test` en PHP 8.3 sobre `develop` y `main`.
  - `docs/despliegue-qa-ti.md`: guía técnica de despliegue, configuración Microsoft Entra ID, SMTP, permisos de almacenamiento privado y checklist de pruebas de humo para traspaso al Área de TI del IPSS.
  - `Tests\Feature\ExportacionYCalidadTest`: suite automatizada para exportaciones CSV con filtros, sanitización anti-fórmulas, validación de RUT chileno y mensajes en español.

### Cambiado
- `.env.example`: agregadas variables `MAIL_*` y `MICROSOFT_ALLOWED_DOMAIN=ipss.cl`.
- `README.md`, `AGENTS.md` y `CLAUDE.md`: actualizados al stack real (`PHP 8.3+` / `Laravel 13`) y enlazados a la documentación de despliegue QA/TI.

---

## [0.8.2] - 2026-12-10

### Corregido
- **Generación de PDFs semilla reales y descarga de última versión (`fix/pdfs-reales-y-version-panel`):**
  - `App\Http\Controllers\Estudiante\SolicitudController` y `resources/views/estudiante/panel.blade.php`: ordenado de documentos por `version` descendente para que los botones de descarga de Seguro Escolar y Comprobante de Inscripción apunten siempre a la última versión emitida.
  - `Database\Seeders\SolicitudesPracticasSeeder`: emisión real con DomPDF para la Carta de Seguro Escolar (`solicitud_1`) y los Comprobantes Oficiales de Inscripción de todas las solicitudes aprobadas (incluyendo Convalidación y Clínica Tecnológica con integrantes vinculados), generación de PDFs legibles para adjuntos semilla y limpieza de comprobantes vacíos en solicitudes `en_revision`.
  - `resources/views/pdf/seguro-escolar.blade.php`: ajuste de márgenes y espaciado para que la Carta de Seguro Escolar y sus firmas quepan limpiamente en 1 sola página tamaño carta, corrigiendo además la tilde en `Nivel Formativo`.
  - `Tests\Feature\ComprobantesYNotificacionesTest` y `Tests\Feature\SeedersInstitucionalesTest`: pruebas de regresión validando la descarga de última versión en panel y la emisión real del comprobante semilla en Convalidación aprobada.

---

## [0.8.1] - 2026-11-26

### Cambiado
- `docs/diagrama-er.md` (`docs/actualizar-diagrama-er`): incorporado el modelo de la tabla `notifications` (relación polimórfica con `users` e índice compuesto) y la tabla `migrations` en la nota de infraestructura Laravel para mantener paridad del 100% con el esquema real en MySQL 8.0.

---

## [0.8.0] - 2026-11-23

### Agregado
- **Comprobante PDF de Inscripción y Notificaciones de Estado (`feat/comprobantes-notificaciones`):**
  - `App\Services\ComprobanteInscripcionService` y `resources/views/pdf/comprobante-inscripcion.blade.php`: emisión automática en `storage/app/private` del Comprobante Oficial de Inscripción en PDF al aprobar solicitudes de `convalidacion` (con aviso EVA) y `clinica_tecnologica` (con equipo de taller).
  - `database/migrations/2026_11_23_000004_create_notifications_table.php`: tabla estándar `notifications` para notificaciones in-app.
  - `App\Notifications\SolicitudEstadoActualizadoNotification`: envío automático por canales `database` y `mail` tras confirmar transiciones de estado desde Coordinación (`DB::afterCommit`).
  - `App\Http\Controllers\NotificacionController` y alertas en `resources/views/estudiante/panel.blade.php` para visualizar notificaciones recientes, marcarlas como leídas y descargar el Comprobante PDF.
  - `Tests\Feature\ComprobantesYNotificacionesTest`: pruebas automatizadas de emisión privada del comprobante PDF, despacho por correo/BD y lectura de notificaciones.

---

## [0.7.0] - 2026-11-23

### Agregado
- **Portada Institucional IPSS, Paginación y Gestión de Usuarios Admin (`feat/admin-usuarios-portada`):**
  - `resources/views/welcome.blade.php`: portada institucional en español presentando las 3 modalidades (`Convencional`, `Convalidación`, `Clínica Tecnológica`) y acceso directo a Microsoft 365 / panel por rol.
  - `resources/views/pagination/ipss.blade.php` + estilos `.pagination` en `layouts/app.blade.php` y `Paginator::defaultView('pagination.ipss')` en `AppServiceProvider` para renderizado limpio sin Vite.
  - `App\Policies\UserPolicy`, `App\Http\Requests\Admin\StoreUserRequest`, `UpdateUserRequest` y `App\Http\Controllers\Admin\UserController` + vistas `resources/views/admin/usuarios/` (`index`, `create`, `edit`): listado con filtros, registro previo de usuarios `@ipss.cl`, asignación de roles y activación/desactivación de cuentas protegiendo contra auto-desactivación del administrador.
  - `Tests\Feature\AdminUsuariosYPortadaTest`: pruebas HTTP para portada, paginación y CRUD completo de usuarios/roles Admin.

---

## [0.6.0] - 2026-11-23

### Agregado
- **Controladores, FormRequests y Vistas Blade (`feat/controladores-vistas-practicas`):**
  - `App\Http\Requests\Estudiante\StoreSolicitudRequest`, `SubsanarSolicitudRequest`, `StoreGrupoTallerRequest` y `Coordinador\TransicionarEstadoRequest` (junto al trait `ExtraeArchivosPdf`): validación estricta por modalidad, `mimetypes:application/pdf`, límite de 10 MB y motivo obligatorio al observar o rechazar.
  - `App\Http\Controllers\DocumentoSolicitudController`: descarga segura vía `StreamedResponse` desde `storage/app/private` autorizada por `DocumentoSolicitudPolicy`.
  - `App\Http\Controllers\Estudiante\SolicitudController` y `GrupoTallerController`: creación de postulaciones por modalidad, barra de seguimiento en tiempo real, subsanación documental con versionamiento, anulación y gestión de grupos de Clínica Tecnológica (2–3 integrantes).
  - `App\Http\Controllers\Coordinador\RevisionSolicitudController` y `GrupoTallerController`: bandeja paginada con filtros por año, trimestre (`T1`/`T2`/`T3`), estado, modalidad y búsqueda por estudiante/RUT; resolución de estados, asignación de supervisor y validación de grupos.
  - `App\Http\Controllers\Supervisor\PanelController` y `Admin\PanelController`: paneles operativos con visibilidad acotada por rol.
  - Vistas Blade en `resources/views/layouts/app.blade.php`, `partials/`, `estudiante/`, `coordinador/`, `supervisor/` y `admin/`.
  - `Tests\Feature\ControladoresYVistasTest`: pruebas HTTP completas cubriendo las 3 modalidades, descarga privada autenticada, validación de formularios y paneles por rol.

---

## [0.5.0] - 2026-11-23

### Agregado
- **Autenticación Microsoft 365 (SSO) y Control de Acceso RBAC (`feat/autenticacion-rbac`):**
  - `App\Services\AutenticacionInstitucionalService`: validación de dominio institucional (`@ipss.cl` y subdominios), vinculación/aprovisionamiento automático desde Microsoft 365 y redirección por rol.
  - `App\Http\Controllers\Auth\MicrosoftAuthController` y `AuthController` + `LoginLocalRequest` + vista `resources/views/auth/login.blade.php`: flujo OAuth2 con `laravel/socialite` + `socialiteproviders/microsoft` y login local restringido a ambientes `local`/`testing`.
  - Middlewares `EnsureUserHasRole` (`rol`) y `EnsureUserIsActive` (`activo`) registrados en `bootstrap/app.php` y aplicados sobre rutas base por rol en `routes/web.php`.
  - Policies `SolicitudPolicy`, `DocumentoSolicitudPolicy` y `GrupoTallerPolicy` registradas en `AppServiceProvider` junto con el evento `SocialiteWasCalled` para Microsoft.
  - `Tests\Feature\AuthRbacTest`: pruebas de integración para SSO Microsoft 365 (mock Socialite), bloqueo de correos externos, usuarios inactivos, middlewares RBAC y las 3 Policies de dominio.

### Cambiado
- `config/services.php`: configuración del proveedor `microsoft` (`MICROSOFT_CLIENT_ID`, `MICROSOFT_CLIENT_SECRET`, `MICROSOFT_REDIRECT_URI`, `MICROSOFT_TENANT_ID`).

---

## [0.4.0] - 2026-11-23

### Agregado
- **Capa de Servicios de Negocio y Seguro Escolar PDF (`feat/servicios-negocio-pdf`):**
  - `App\Services\DocumentoPrivadoService`: carga, versionamiento automático (`version`), validación estricta de PDF (máx. 10 MB) y descarga autenticada por *stream* desde `storage/app/private` (ISO/IEC 25010).
  - `App\Services\SeguroEscolarService` y `resources/views/pdf/seguro-escolar.blade.php`: emisión automática de la Carta de Presentación y Seguro Escolar en PDF (`barryvdh/laravel-dompdf`) exclusivamente al aprobar solicitudes `convencional`.
  - `App\Services\SolicitudService`: creación normalizada por modalidad (`convencional`, `convalidacion` con mín. 12 meses, `clinica_tecnologica` sin empresa externa), máquina de estados controlada (`enviada` -> `en_revision` -> `con_observaciones` / `rechazada` -> `aprobada` / `anulada`), registro atómico en `historial_estados`, activación de recordatorio EVA en convalidación y subsanación de observaciones con versionado documental.
  - `App\Services\GrupoTallerService`: creación, incorporación con bloqueo pesimista (`lockForUpdate`), salida y validación de grupos de Taller de Integración en `clinica_tecnologica` respetando el límite estricto de 2 a 3 integrantes.
  - `Tests\Feature\ServiciosNegocioTest`: suite de pruebas de integración cubriendo flujo completo de las 3 modalidades, generación real de PDF Seguro Escolar, almacenamiento privado, versionado, rechazo de transiciones inválidas y regla de cupos en grupos.

---

## [0.3.0] - 2026-11-02

### Agregado
- **Seeders Institucionales y Pruebas de Integridad (`feat/seeders-institucionales`):**
  - `Database\Seeders\UsersInstitucionalesSeeder`: cuentas institucionales idempotentes (`@ipss.cl`) para los 4 roles (`admin`, `coordinador`, `supervisor`, `estudiante`) distribuidas entre carreras técnicas (`T1`) e ingenierías (`T3`).
  - `Database\Seeders\SolicitudesPracticasSeeder`: escenarios reales de las 3 modalidades (`convencional`, `convalidacion` y `clinica_tecnologica`), documentos PDF semilla en almacenamiento privado (`storage/app/private`), historial de estados con motivos obligatorios y 2 equipos en `grupos_taller` (de 2 y 3 integrantes).
  - `Tests\Feature\SeedersInstitucionalesTest`: suite de pruebas automatizadas validando idempotencia, cumplimiento de reglas críticas por modalidad, motivos obligatorios en rechazos/observaciones y aislamiento total respecto al directorio público (ISO/IEC 25010).

### Cambiado
- `Database\Seeders\DatabaseSeeder`: integración de los seeders institucionales manteniendo activos los eventos de validación de los modelos Eloquent.
- `Database\Factories\UserFactory`: soporte por defecto para RUT chileno, correos `@ipss.cl` y estados de fábrica por rol (`estudiante()`, `coordinador()`, `supervisor()`, `admin()`).

---

## [0.2.0] - 2026-11-02

### Agregado
- **Modelos Eloquent y Relaciones (`feat/modelos-eloquent`):**
  - `App\Models\Solicitud`: relaciones con estudiante, supervisor, revisor, documentos, historial y grupos de taller; scopes de filtrado (`filtrarPeriodo`, `porEstado`, `porModalidad`) y regla automática que fuerza `modalidad_taller` (`individual` en Convencional/Convalidación y `grupal` en Clínica Tecnológica).
  - `App\Models\DocumentoSolicitud`: constantes de tipos documentales, disco privado (`storage/app/private`), límite de 10 MB y validación automática contra rutas públicas o *path traversal* (ISO/IEC 25010).
  - `App\Models\HistorialEstado`: trazabilidad de estados con validación obligatoria de `motivo_u_observacion` al pasar a `con_observaciones` o `rechazada`.
  - `App\Models\GrupoTaller` y `App\Models\GrupoTallerUser`: modelo de equipos y pivote ternario con restricción estricta de **mínimo 2 y máximo 3 integrantes** exclusivo para modalidad `clinica_tecnologica`.
  - `Tests\Feature\EloquentModelsTest`: suite de pruebas automatizadas PHPUnit cubriendo roles, relaciones y reglas críticas de negocio.
  - `CHANGELOG.md`: registro histórico de versiones y cambios para facilitar la revisión de Pull Requests del equipo.

### Cambiado
- `App\Models\User`: extendido con atributos institucionales (`rut`, `rol`, `carrera`, `nivel_formativo`, `microsoft_id`, `activo`), relaciones Eloquent y helpers de autorización por rol (`esEstudiante()`, `esCoordinador()`, `esSupervisor()`, `esAdmin()`, `tieneRol()`).
- `AGENTS.md`: documentado el contexto técnico del proyecto y las reglas críticas de negocio del IPSS.

---

## [0.1.1] - 2026-11-01

### Agregado
- `.github/CODEOWNERS`: definición de revisores obligatorios para Pull Requests hacia ramas protegidas.

### Cambiado
- `README.md`: actualización completa con alcance funcional (RF), arquitectura del sistema, guía de instalación rápida con Docker y flujo de trabajo Gitflow.
- `.env.example`: estandarización de variables de entorno locales para conexión con MySQL 8.0 en puerto `3307` (`ipss_practicas_db`) y disco privado por defecto.

---

## [0.1.0] - 2026-11-01

### Agregado
- Inicialización del proyecto base en Laravel con estructura MVC y configuración de pruebas PHPUnit.
- Integración de dependencias clave en `composer.json`: `laravel/socialite`, `socialiteproviders/microsoft` (SSO Microsoft 365) y `barryvdh/laravel-dompdf` (emisión de Seguro Escolar en PDF).
- `docker-compose.yml`: contenedor local de MySQL Server 8.0 expuesto en el puerto `3307`.
- `database/migrations/2026_11_01_000003_create_ipss_practicas_schema.php`: esquema relacional completo de la plataforma (`users` extendido, `solicitudes`, `documentos_solicitud`, `historial_estados`, `grupos_taller` y `grupo_taller_user`) con claves foráneas e índices compuestos.
- `.github/pull_request_template.md`: plantilla estandarizada de verificación funcional y de seguridad para Pull Requests.
