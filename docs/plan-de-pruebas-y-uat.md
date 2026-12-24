# Plan de Pruebas, Cobertura y Validación con Usuario Final (UAT)

**Proyecto:** Plataforma de Gestión de Prácticas Profesionales y Titulación — IPSS  
**Asignatura:** Taller de Integración Profesional (`IF406IINF`)  
**Versión evaluada:** `1.2.0`  
**Estándar de calidad:** ISO/IEC 25010 (Adecuación Funcional, Seguridad, Confiabilidad, Usabilidad y Mantenibilidad)

---

## 1. Objetivo y Alcance del Plan de Pruebas

Verificar de forma sistemática y repetible que la plataforma cumple los requerimientos funcionales (RF), reglas normativas del IPSS y controles de seguridad documental antes de su traspaso a QA/Producción y defensa final.

### Niveles de prueba ejecutados
1. **Pruebas Unitarias (`tests/Unit/`):** validación aislada y sin base de datos de la lógica de dominio crítica (algoritmo RUT chileno Módulo 11, constantes normativas, máquina de estados, validación de dominio `@ipss.cl` y políticas de autorización RBAC).
2. **Pruebas de Integración y Feature (`tests/Feature/`):** verificación de extremo a extremo sobre SQLite en memoria y almacenamiento privado simulado (`Storage::fake`) cubriendo modelos Eloquent, capa de servicios con transacciones y `lockForUpdate`, controladores HTTP, vistas Blade, emisión real de PDFs con DomPDF, notificaciones por BD/correo, exportación CSV y seeders institucionales.
3. **Control de Calidad Estático (CI):** ejecución automática de `vendor/bin/pint --test` y `php artisan test` en GitHub Actions (`.github/workflows/ci.yml`) sobre PHP 8.3 en cada Push y Pull Request hacia `develop` y `main`.
4. **Pruebas de Aceptación con Usuario Final (UAT):** sesión guiada de validación sobre los flujos críticos de Estudiante, Coordinador, Supervisor y Administrador.

---

## 2. Inventario de Pruebas Automatizadas y Cobertura de Lógica

La suite automatizada cuenta con **12 archivos de prueba** (**42 tests**: 10 unitarios + 32 de integración/feature):

| Suite / Archivo | Tipo | Tests | Módulo de lógica / componentes cubiertos |
|---|---|---:|---|
| `tests/Unit/RutChilenoTest.php` | Unitaria | 3 | `App\Rules\RutChileno` (Módulo 11, DV `0`/`K`, formato, `validate()`) |
| `tests/Unit/ReglasDominioSolicitudTest.php` | Unitaria | 4 | `Solicitud`, `GrupoTaller`, `DocumentoSolicitud`, `SolicitudService::TRANSICIONES_VALIDAS`, `User`, `AutenticacionInstitucionalService` |
| `tests/Unit/PoliticasAutorizacionUnitTest.php` | Unitaria | 3 | `SolicitudPolicy`, `DocumentoSolicitudPolicy`, `UserPolicy` |
| `tests/Feature/EloquentModelsTest.php` | Integración | 4 | Hooks `booted()` de `Solicitud`, `HistorialEstado`, `DocumentoSolicitud`, `GrupoTaller` y `GrupoTallerUser` |
| `tests/Feature/ServiciosNegocioTest.php` | Integración | 4 | `SolicitudService`, `GrupoTallerService`, `DocumentoPrivadoService`, `SeguroEscolarService` |
| `tests/Feature/AuthRbacTest.php` | Integración | 5 | SSO Microsoft 365 (mock Socialite), bloqueo dominio externo, login local dev vs prod, middlewares `rol`/`activo`, Policies |
| `tests/Feature/ControladoresYVistasTest.php` | Feature HTTP | 5 | Flujos completos HTTP de las 3 modalidades, etiquetas legibles de estado, responsividad móvil/tablet |
| `tests/Feature/ComprobantesYNotificacionesTest.php` | Feature HTTP | 4 | `ComprobanteInscripcionService`, `SolicitudEstadoActualizadoNotification` (BD + Mail HTML IPSS), última versión PDF |
| `tests/Feature/AdminUsuariosYPortadaTest.php` | Feature HTTP | 3 | Portada pública IPSS, paginación propia sin Vite, CRUD de usuarios/roles y bloqueo de auto-desactivación |
| `tests/Feature/ExportacionYCalidadTest.php` | Feature HTTP | 3 | Exportación CSV filtrada (UTF-8 BOM + anti-inyección de fórmulas), `RutChileno` HTTP, mensajes en español (`lang/es`) |
| `tests/Feature/SeedersInstitucionalesTest.php` | Integración | 3 | Idempotencia de `UsersInstitucionalesSeeder` y `SolicitudesPracticasSeeder`, PDFs reales en disco privado |
| `tests/Feature/ExampleTest.php` | Smoke HTTP | 1 | Disponibilidad de ruta raíz `/` (`HTTP 200`) |
| **Total** | **Unit + Feature** | **42** | **Cobertura integral de `app/Services`, `app/Rules`, `app/Policies`, `app/Models` y controladores** |

### Cobertura del módulo de lógica de negocio (`app/Services`, `app/Rules`, `app/Policies`, `app/Models`)
* **Cobertura funcional verificada por suite automatizada:** **100% de las clases de dominio y lógica** (6/6 Services, 4/4 Policies, 6/6 Models, 1/1 Rule, 1/1 Notification y 2/2 Middlewares) cuentan con pruebas automatizadas activas.
* **Comando para generar reporte de cobertura de líneas con Xdebug o PCOV (en entorno Linux/WSL):**
  ```bash
  php artisan test --coverage --min=60
  # O filtrado específicamente al módulo de lógica:
  vendor/bin/phpunit --coverage-text --filter="Unit|ServiciosNegocio|EloquentModels|AuthRbac|ComprobantesYNotificaciones|ExportacionYCalidad"
  ```

---

## 3. Casos de Prueba Formales

| ID | Módulo / RF | Caso de Prueba | Precondiciones | Pasos / Entrada | Resultado Esperado | Estado | Evidencia Automatizada |
|---|---|---|---|---|---|---|---|
| **CP-01** | Auth / RF_01 | Acceso SSO Microsoft 365 con correo `@ipss.cl` | Cuenta institucional válida en Microsoft Entra ID (o mock Socialite) | Iniciar SSO con correo `@ipss.cl` | Vincula `microsoft_id` o aprovisiona rol `estudiante` y redirige al panel de su rol | Aprobado | `AuthRbacTest` |
| **CP-02** | Auth / RF_01 | Rechazo de correo externo y usuario desactivado | Cuenta `@gmail.com` o usuario `@ipss.cl` con `activo=false` | Intentar acceso vía SSO o sesión activa | Bloqueo inmediato con mensaje claro; no inicia sesión | Aprobado | `AuthRbacTest`, `ReglasDominioSolicitudTest` |
| **CP-03** | Seguridad | Bloqueo de login local en QA/Producción | `APP_ENV=production` | Enviar `POST /login` con credenciales locales | Respuesta `HTTP 403 Forbidden`; formulario local oculto en `/login` | Aprobado | `AuthRbacTest` |
| **CP-04** | RBAC | Control de acceso por rol en paneles | Usuarios de los 4 roles autenticados | Estudiante intenta acceder a `/coordinador/panel` o `/admin/usuarios` | Respuesta `HTTP 403 Forbidden` | Aprobado | `AuthRbacTest`, `PoliticasAutorizacionUnitTest` |
| **CP-05** | Validación | Validación de RUT chileno Módulo 11 | Formulario de solicitud o creación de usuario | Ingresar RUT válido (`12.345.678-5`, DV `K`, DV `0`) e inválido (`12.345.678-9`) | Acepta RUTs válidos y rechaza inválidos con mensaje en español | Aprobado | `RutChilenoTest`, `ExportacionYCalidadTest` |
| **CP-06** | Convencional / RF_04 | Postulación Práctica Convencional completa | Estudiante activo sin solicitud activa en el período | Completar empresa, RUT, supervisor y adjuntar Ficha Firmada PDF (≤ 10 MB) | Crea solicitud `enviada`, fuerza `modalidad_taller='individual'`, guarda PDF en `storage/app/private` | Aprobado | `ServiciosNegocioTest`, `ControladoresYVistasTest` |
| **CP-07** | Seguridad PDF | Rechazo de archivo no PDF o ruta pública | Estudiante intentando subir adjunto | Subir archivo `.exe`/`.jpg` o ruta `public/...` / `../` | `FormRequest` rechaza formato y `DocumentoSolicitud::booted()` lanza `InvalidArgumentException` | Aprobado | `EloquentModelsTest`, `ServiciosNegocioTest` |
| **CP-08** | Trazabilidad / RF_09 | Observación y rechazo exigen motivo obligatorio | Solicitud en `en_revision` | Coordinador intenta cambiar a `con_observaciones` o `rechazada` sin motivo | Transición bloqueada con error de validación; con motivo se guarda en `historial_estados` | Aprobado | `EloquentModelsTest`, `ServiciosNegocioTest` |
| **CP-09** | Subsanación | Subsanación documental con versionamiento | Solicitud en `con_observaciones` | Estudiante corrige datos y sube nueva versión del PDF | Documento pasa a `version=2`, solicitud vuelve a `enviada`, panel enlaza última versión | Aprobado | `ServiciosNegocioTest`, `ComprobantesYNotificacionesTest` |
| **CP-10** | Seguro Escolar / RF_08 | Emisión automática de Seguro Escolar PDF en Convencional | Solicitud Convencional en `en_revision` | Coordinador aprueba solicitud | Emite Carta PDF en 1 página con logo IPSS en disco privado y marca `seguro_escolar_emitido=true` | Aprobado | `ServiciosNegocioTest`, `ComprobantesYNotificacionesTest` |
| **CP-11** | Convalidación / RF_04 | Regla ≥ 12 meses y bloqueo de Seguro Escolar | Estudiante postula a Convalidación | Intentar con 11 meses (rechazo) y luego con ≥ 12 meses + certificado + RTM inicial y aprobar | Exige ≥ 12 meses; al aprobar `seguro_escolar_emitido=false`, `recordatorio_eva_enviado=true` y emite Comprobante PDF | Aprobado | `ServiciosNegocioTest`, `ControladoresYVistasTest`, `ComprobantesYNotificacionesTest` |
| **CP-12** | Clínica Tecnológica | Omisión de empresa y conformación de grupos 2–3 | 4 estudiantes en Clínica Tecnológica del mismo año/trimestre | Crear grupo (1), unir 2.º y 3.º integrante, intentar unir 4.º | Pasa a `completo` al 3.º; bloquea al 4.º integrante; omite datos de empresa externa | Aprobado | `EloquentModelsTest`, `ServiciosNegocioTest`, `ControladoresYVistasTest` |
| **CP-13** | Clínica Tecnológica | Validación y bloqueo de grupo por Coordinación | Grupo con 2–3 integrantes activos | Coordinador ejecuta **Validar Grupo**; luego un integrante intenta salir | Estado pasa a `validado` y bloquea entradas/salidas posteriores | Aprobado | `ServiciosNegocioTest`, `ControladoresYVistasTest` |
| **CP-14** | Notificaciones / RF_10 | Notificación in-app y correo HTML institucional | Cambio de estado ejecutado por Coordinación | Transicionar estado desde Coordinación | Persiste en tabla `notifications`, envía correo HTML en español con logo IPSS y permite marcar como leída | Aprobado | `ComprobantesYNotificacionesTest` |
| **CP-15** | Seguridad PDF | Descarga privada autenticada por stream (ISO 25010) | PDF emitido en `storage/app/private` | Descargar como titular/supervisor asignado/coordinador vs otro estudiante | Responde `200` (stream PDF) a autorizados y `403` a no autorizados | Aprobado | `ControladoresYVistasTest`, `PoliticasAutorizacionUnitTest` |
| **CP-16** | Reportería | Exportación CSV filtrada y sanitizada | Solicitudes con filtros por trimestre y celda iniciada en `=SUM(...)` | Coordinador exporta CSV de solicitudes y grupos; estudiante intenta exportar | Coordinador recibe CSV UTF-8 BOM con fórmula prefijada con `'`; estudiante recibe `403` | Aprobado | `ExportacionYCalidadTest` |
| **CP-17** | Administración | Gestión de usuarios y protección contra auto-desactivación | Administrador autenticado | Crear/editar cuenta `@ipss.cl`, desactivar tercero e intentar desactivarse a sí mismo | Opera sobre terceros y bloquea la auto-desactivación del propio administrador | Aprobado | `AdminUsuariosYPortadaTest`, `PoliticasAutorizacionUnitTest` |
| **CP-18** | UI / Usabilidad | Etiquetas legibles en español y diseño responsivo móvil | Vistas de paneles autenticados | Inspeccionar renderizado de estados y estructura móvil (`topbar-menu-toggle`, `table-mobile-cards`) | Sin valores crudos (`en_revision`) en interfaz y sin desbordes horizontales en móvil | Aprobado | `ControladoresYVistasTest` |

---

## 4. Registro de Sesión de Pruebas con Usuario Final (UAT)

> **Instrucciones de cierre antes de la entrega final:** Completar los campos entre corchetes (`[...]`) con los datos reales de la sesión de validación realizada con el usuario representante del IPSS (Coordinador de Prácticas o Estudiante piloto) y marcar el resultado observado en vivo.

### 4.1 Datos de la Sesión
* **Fecha y hora:** `[DD/MM/2026 — HH:MM]`
* **Modalidad:** `[Presencial / Videollamada Microsoft Teams]`
* **Ambiente utilizado:** `[Local con Docker MySQL 8.0 + datos semilla / Ambiente QA IPSS]`
* **Usuario evaluador (perfil):** `[Nombre completo — Cargo/Rol en IPSS, ej. Coordinador de Prácticas / Estudiante]`
* **Facilitador (equipo de desarrollo):** `Álvaro González Gutiérrez`

### 4.2 Escenarios Validados en la Sesión UAT

| # | Flujo probado con el usuario | Resultado observado | Observaciones del usuario | Conformidad |
|---|---|---|---|---|
| 1 | Ingreso a portada institucional IPSS y autenticación en panel por rol | `[Ej. Ingreso fluido en < 5 s, interfaz clara]` | `[Sin observaciones / detalle]` | `[ ] Aceptado` |
| 2 | Postulación como Estudiante (Convencional / Convalidación / Clínica) y carga de PDF | `[Ej. Formulario adapta campos automáticamente según modalidad]` | `[Detalle]` | `[ ] Aceptado` |
| 3 | Revisión en Bandeja de Coordinación: filtros T1/T3, observación con motivo y aprobación | `[Ej. Filtros y contadores KPI facilitan priorizar pendientes]` | `[Detalle]` | `[ ] Aceptado` |
| 4 | Descarga de Carta de Seguro Escolar PDF / Comprobante PDF y revisión de notificación | `[Ej. PDF legible en 1 página con membrete oficial IPSS]` | `[Detalle]` | `[ ] Aceptado` |
| 5 | Conformación y validación de grupo de Clínica Tecnológica (regla 2–3 integrantes) | `[Ej. Bloqueo claro al intentar superar 3 integrantes]` | `[Detalle]` | `[ ] Aceptado` |
| 6 | Exportación de nómina CSV para Excel y visualización desde teléfono móvil | `[Ej. Excel reconoce tildes correctamente y tablas se ven como tarjetas]` | `[Detalle]` | `[ ] Aceptado` |

### 4.3 Conclusiones y Mejoras Recogidas
* **Retroalimentación incorporada antes del cierre (`v1.0.2` – `v1.1.0`):**
  * Formateo de estados con tildes legibles en español (`En revisión`, `Con observaciones`) en historial y tarjetas KPI.
  * Incorporación de logotipo y favicon institucional IPSS en web, correos HTML y PDFs oficiales.
  * Ajuste de diseño responsivo para revisión desde dispositivos móviles y tablets.
* **Resultado global de la sesión UAT:** `[Aprobado conforme / Aprobado con observaciones menores para Fase 2]`
* **Firma / Conformidad del usuario participante:** `[Nombre y correo @ipss.cl]`
