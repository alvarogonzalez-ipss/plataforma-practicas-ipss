# Manual de Usuario — Plataforma de Gestión de Prácticas y Titulación IPSS

**Institución:** Instituto Profesional San Sebastián (IPSS)  
**Versión:** `1.2.0`  
**Dirigido a:** Estudiantes, Coordinadores de Prácticas, Docentes Supervisores y Administradores

---

## 1. Introducción y Acceso a la Plataforma

La **Plataforma de Gestión de Prácticas y Titulación IPSS** centraliza la postulación a Práctica Profesional (en sus modalidades **Convencional**, **Convalidación** y **Clínica Tecnológica**), la revisión documental, la conformación de equipos de **Taller de Integración** y la descarga segura de certificados oficiales en PDF.

### 1.1 Requisitos para el usuario
* Navegador web actualizado (Google Chrome, Microsoft Edge, Mozilla Firefox o Safari) en computador, tablet o teléfono móvil.
* Cuenta institucional activa de **Microsoft 365** con dominio `@ipss.cl`.
* Documentos de respaldo en formato **PDF** con peso máximo de **10 MB** por archivo.

### 1.2 Cómo iniciar sesión
1. Ingresa a la dirección web de la plataforma (portada institucional IPSS).
2. Haz clic en **Ingresar** o **Iniciar sesión con Microsoft 365**.
3. Autentícate con tu correo institucional `@ipss.cl` y tu contraseña de Microsoft 365.
4. El sistema te redirigirá automáticamente al panel correspondiente a tu rol.

> **Restricciones de seguridad:** las cuentas externas (ej. `@gmail.com` u `@outlook.com` personales) y las cuentas desactivadas son bloqueadas automáticamente. En ambientes locales de desarrollo/demostración se habilita además un acceso local con correo institucional y contraseña de prueba; en QA y Producción dicho formulario permanece deshabilitado.

### 1.3 Resumen de permisos por rol

| Rol | Panel principal | Acciones disponibles |
|---|---|---|
| **Estudiante** | `/estudiante/panel` | Postular por modalidad, consultar seguimiento, subsanar observaciones, anular postulación no aprobada, gestionar equipo de Clínica Tecnológica (2–3 integrantes), leer notificaciones y descargar Seguro Escolar / Comprobante PDF. |
| **Coordinador** | `/coordinador/panel` | Revisar bandeja con indicadores y filtros (`T1`/`T2`/`T3`), descargar adjuntos, asignar Supervisor, aprobar/observar/rechazar/anular solicitudes, validar grupos de Clínica Tecnológica y exportar nóminas CSV para Excel. |
| **Supervisor** | `/supervisor/panel` | Consultar en modo de solo lectura las solicitudes de práctica asignadas y descargar los documentos PDF de sus estudiantes supervisados. |
| **Administrador** | `/admin/panel` | Visualizar métricas consolidadas, gestionar usuarios institucionales `@ipss.cl` (crear, editar roles, activar/desactivar cuentas) y acceder a los módulos de Coordinación y Supervisión. |

> **Navegación móvil:** en teléfonos y tablets, utiliza el botón **☰ Menú** en la esquina superior derecha para desplegar los enlaces de tu rol y cerrar sesión.

---

## 2. Guía para el Estudiante

### 2.1 Panel del Estudiante
Al ingresar a **Mi Panel** (`/estudiante/panel`) encontrarás:
* **Notificaciones recientes:** avisos de cambios de estado, observaciones registradas por Coordinación o confirmación de documentos emitidos. Puedes marcarlas como leídas con el botón **Marcar todas como leídas**.
* **Listado de tus solicitudes:** muestra período (`Año` y `Trimestre`), modalidad, estado actual con etiqueta de color, modalidad asignada en Taller de Integración (`Individual` o `Grupal`) y accesos directos para **Ver detalle** o descargar tus PDFs oficiales emitidos.
* **Botones superiores:** **Nueva Postulación** y **Grupos Clínica Tecnológica**.

### 2.2 Cómo registrar una Nueva Postulación
1. Haz clic en **Nueva Postulación** (`/estudiante/solicitudes/crear`).
2. Selecciona el **Año**, el **Trimestre** (`T1` para carreras técnicas, `T3` para ingenierías o `T2` según corresponda) y la **Modalidad de Práctica**.
3. El formulario adaptará automáticamente los campos y documentos obligatorios según tu elección:

#### Opción A — Práctica Profesional Convencional (360 horas)
* **Datos obligatorios:** Nombre o Razón Social de la empresa, **RUT de la empresa** (con dígito verificador chileno válido, ej. `76.111.222-8`), nombre y correo del supervisor en empresa (teléfono y funciones declaradas opcionales).
* **Documento obligatorio:** **Ficha de Inscripción Firmada** en formato PDF (máx. 10 MB).
* **Articulación automática:** Taller de Integración **Individual**. Al aprobarse, el sistema emitirá automáticamente tu **Carta de Presentación y Seguro Escolar (PDF)**.

#### Opción B — Convalidación (Laboral / Emprendimiento)
* **Datos obligatorios:** Nombre de la empresa/empleador y **meses de experiencia continuos acreditados** (mínimo **12 meses**).
* **Documentos obligatorios (PDF, máx. 10 MB c/u):**
  * **Certificado de Antigüedad Laboral** *o* **Certificado de Cotizaciones (mín. 12 meses)** (al menos uno de los dos).
  * **RTM Inicial** (Registro Técnico Metodológico inicial).
* **Articulación automática:** Taller de Integración **Individual**, **sin emisión de Seguro Escolar**, con activación del **recordatorio EVA** para la entrega de tu **RTM Final** y emisión del **Comprobante Oficial de Inscripción (PDF)**.

#### Opción C — Clínica Tecnológica
* **Datos:** formulario simplificado **sin datos de empresa externa** (puedes describir brevemente las funciones o área de interés).
* **Articulación automática:** Taller de Integración **Grupal**, habilitándote para conformar un equipo de **2 a 3 integrantes**. Al aprobarse, emite el **Comprobante Oficial de Inscripción (PDF)** con la nómina de tu equipo.

4. Haz clic en **Enviar Postulación**. Tu solicitud quedará en estado **Enviada**.

> **Regla importante:** solo puedes mantener **una solicitud activa** por año y trimestre (no aplica si una postulación anterior fue rechazada o anulada).

### 2.3 Seguimiento de Estados, Subsanación y Anulación
Al abrir **Ver detalle** de tu solicitud (`/estudiante/solicitudes/{id}`) verás:
* **Barra visual de avance:** `Enviada` → `En revisión` → `Con observaciones` / `Rechazada` → `Aprobada`.
* **Antecedentes y documentos adjuntos:** todos tus PDFs con su número de versión (`v1`, `v2`...) y botón de descarga segura.
* **Historial de trazabilidad:** registro cronológico de cada cambio de estado, quién lo realizó y el motivo u observación asociada.

**Si tu solicitud pasa a estado `Con observaciones`:**
1. Lee el recuadro de observación registrada por Coordinación (también te llegará por correo electrónico institucional).
2. En la misma página de detalle se habilitará el formulario **Subsanar Observaciones**.
3. Corrige los datos solicitados y/o adjunta el nuevo archivo PDF corregido (se guardará automáticamente como `v2` manteniendo la trazabilidad de la versión anterior).
4. Haz clic en **Reenviar Solicitud Subsanada**. El estado volverá a **Enviada** para nueva revisión.

**Si necesitas anular tu postulación:**
* Mientras tu solicitud **no esté Aprobada** (ni ya Rechazada/Anulada), puedes usar el botón **Anular Solicitud** desde el detalle. Si pertenecías a un grupo no validado, serás desvinculado automáticamente.

### 2.4 Equipos de Taller de Integración (Solo Clínica Tecnológica)
1. Ingresa a **Grupos Clínica Tecnológica** (`/estudiante/grupos`).
2. Si aún no perteneces a un equipo para tu solicitud activa:
   * **Crear nuevo grupo:** escribe el nombre del equipo y haz clic en **Crear Grupo** (quedarás registrado como primer integrante en estado `En formación`).
   * **Unirse a un grupo existente:** selecciona uno de los grupos disponibles de tu **mismo año y trimestre** que aún tengan cupo y presiona **Unirse al Grupo**.
3. Al alcanzar **3 integrantes**, el grupo pasa automáticamente a estado **Completo** y bloquea nuevos ingresos.
4. Mientras el grupo **no haya sido validado** por Coordinación, puedes abandonarlo con el botón **Salir del Grupo**. Una vez **Validado**, la nómina queda bloqueada.

### 2.5 Descarga de Documentos Oficiales Emitidos
Cuando tu solicitud sea **Aprobada**, recibirás un correo institucional con membrete IPSS y una notificación en tu panel:
* En **Práctica Convencional:** descarga tu **Carta de Presentación y Seguro Escolar (PDF)** directamente desde el panel o desde el detalle de la solicitud.
* En **Convalidación** o **Clínica Tecnológica:** descarga tu **Comprobante Oficial de Inscripción (PDF)**.

---

## 3. Guía para el Coordinador de Prácticas

### 3.1 Bandeja de Revisión y Filtros
Al ingresar a **Bandeja de Coordinación** (`/coordinador/panel`) visualizas:
* **Tarjetas KPI superiores:** conteo rápido por estado (`ENVIADA`, `EN REVISIÓN`, `CON OBSERVACIONES`, `RECHAZADA`, `APROBADA`, `ANULADA`).
* **Filtros combinables:** Año, Trimestre (`T1`, `T2`, `T3`), Modalidad, Estado y buscador libre por **Nombre, RUT o Correo del estudiante**.
* **Tabla de solicitudes paginada:** muestra cada postulación con botón **Revisar**.

### 3.2 Revisión y Resolución de una Solicitud
1. Haz clic en **Revisar** sobre una solicitud (`/coordinador/solicitudes/{id}`).
2. Revisa los datos ingresados, el historial de cambios y descarga los documentos PDF adjuntos para verificar su validez.
3. En el panel **Resolver / Actualizar Estado**:
   * **Supervisor Académico (opcional):** selecciona el docente supervisor asignado a la práctica.
   * **Nuevo Estado:** selecciona la transición permitida según el flujo:
     * Desde `Enviada`: pasar a **En revisión** o **Anulada**.
     * Desde `En revisión`: pasar a **Con observaciones**, **Rechazada**, **Aprobada** o **Anulada**.
     * Desde `Con observaciones`: retomar **En revisión** o pasar a **Anulada**.
     * Desde `Aprobada`: solo **Anulada** (en casos excepcionales).
   * **Motivo u observación:** **obligatorio** al seleccionar `Con observaciones` o `Rechazada`.
4. Haz clic en **Guardar Resolución**. El sistema:
   * Registra la transición en el historial auditable.
   * Al **Aprobar**, emite automáticamente el **Seguro Escolar PDF** (Convencional) o el **Comprobante Oficial PDF** (Convalidación / Clínica) y activa el recordatorio EVA en Convalidación.
   * Envía automáticamente la notificación in-app y el correo HTML institucional al estudiante (ver muestra en [docs/preview-correo-notificacion.jpg](preview-correo-notificacion.jpg)).

### 3.3 Gestión y Validación de Grupos de Clínica Tecnológica
1. Desde la bandeja, haz clic en **Gestionar Grupos Clínica** (`/coordinador/grupos`).
2. Filtra por Año, Trimestre o Estado del grupo (`En formación`, `Completo`, `Validado`).
3. Verifica que el equipo tenga entre **2 y 3 integrantes activos** en Clínica Tecnológica y presiona **Validar Grupo**.
4. Una vez validado, el equipo queda cerrado oficialmente y ningún estudiante podrá entrar o salir.

### 3.4 Exportación de Nóminas para Excel (CSV)
* En la bandeja de solicitudes (`/coordinador/panel`), haz clic en **Exportar Nómina CSV** para descargar el listado respetando exactamente los filtros activos en pantalla.
* En la vista de grupos (`/coordinador/grupos`), haz clic en **Exportar Grupos CSV** para descargar la nómina de equipos y sus integrantes.
* Los archivos se generan en **UTF-8 con BOM y separador `;`** para abrirse directamente en Microsoft Excel con tildes correctas y protección contra inyección de fórmulas.

---

## 4. Guía para el Supervisor Académico

1. Al iniciar sesión, accederás a tu **Panel de Supervisión** (`/supervisor/panel`).
2. Visualizarás únicamente el listado de estudiantes cuyas solicitudes te fueron asignadas por Coordinación, junto a su modalidad, empresa (si aplica), período y estado actual.
3. Haz clic en **Ver detalle** (`/supervisor/solicitudes/{id}`) para consultar los antecedentes de la práctica, el historial de estados y descargar de forma segura los documentos PDF de tu estudiante asignado.

---

## 5. Guía para el Administrador

### 5.1 Panel General de Administración
En `/admin/panel` puedes revisar las métricas globales de la plataforma: total de usuarios activos por rol, distribución de solicitudes por estado y modalidad, y accesos rápidos a **Gestión de Usuarios**, **Bandeja de Coordinación** y **Panel de Supervisión**.

### 5.2 Gestión de Usuarios Institucionales
En **Usuarios** (`/admin/usuarios`) puedes:
1. **Filtrar cuentas** por rol, estado (`Activo` / `Inactivo`) o búsqueda por nombre, RUT o correo.
2. **Pre-registrar un usuario** con **Nuevo Usuario** (`/admin/usuarios/crear`): ingresa nombre, correo institucional `@ipss.cl`, RUT chileno válido, rol asignado y (para estudiantes) carrera y nivel formativo (`Técnico` o `Ingeniería`). Cuando la persona inicie sesión con Microsoft 365 por primera vez, su cuenta se vinculará automáticamente conservando estos datos.
3. **Editar cuenta o rol** mediante el botón **Editar**.
4. **Activar o desactivar cuentas** mediante el botón de estado. Por seguridad, la plataforma impide que un administrador desactive su propia cuenta.

---

## 6. Preguntas Frecuentes (FAQ) y Soporte

* **¿Por qué no puedo subir mi archivo?**  
  Verifica que el documento esté en formato **PDF** real (`.pdf`) y que su tamaño no supere los **10 MB**.
* **¿Por qué no se generó Carta de Seguro Escolar en mi Convalidación o Clínica Tecnológica?**  
  Por normativa del IPSS, el Seguro Escolar aplica exclusivamente a la modalidad **Práctica Profesional Convencional**. Las modalidades de Convalidación y Clínica Tecnológica emiten un **Comprobante Oficial de Inscripción (PDF)**.
* **No puedo unirme a un grupo en Clínica Tecnológica, ¿qué ocurre?**  
  Confirma que: (1) tu solicitud sea de modalidad Clínica Tecnológica y esté activa, (2) el grupo corresponda al mismo **año y trimestre**, (3) el equipo tenga menos de **3 integrantes**, y (4) el grupo no haya sido **Validado** aún por Coordinación.
* **¿Dónde solicitar soporte?**  
  Para problemas de acceso con correo `@ipss.cl`, contacta a la Mesa de Ayuda TI del IPSS. Para consultas académicas o corrección de matrícula/rol, contacta a la **Coordinación de Prácticas Profesionales** de tu carrera.

---

### Anexo — Cuentas de Prueba (Solo Entorno Local de Demostración / QA)

Al ejecutar `php artisan migrate --seed` en ambiente local o QA, quedan disponibles las siguientes cuentas de prueba (contraseña local: `password`):

| Rol | Correo institucional | Escenario precargado |
|---|---|---|
| Administrador | `admin.practicas@ipss.cl` | Acceso global y CRUD de usuarios |
| Coordinador | `coordinador.informatica@ipss.cl` | Bandeja con solicitudes en múltiples estados y exportación CSV |
| Supervisor | `supervisor.informatica@ipss.cl` | Solicitudes asignadas en modo solo lectura |
| Estudiante (Convencional) | `camila.munoz@ipss.cl` | Práctica Convencional aprobada con Seguro Escolar PDF |
| Estudiante (Observaciones) | `diego.soto@ipss.cl` | Solicitud con observaciones lista para subsanar |
| Estudiante (Convalidación) | `matias.contreras@ipss.cl` | Convalidación aprobada con Comprobante PDF y aviso EVA |
| Estudiante (Clínica — 3 int.) | `sebastian.morales@ipss.cl` | Equipo completo en Clínica Tecnológica (`T3`) |
| Estudiante (Clínica — 2 int.) | `javiera.herrera@ipss.cl` | Equipo en formación con 1 cupo libre (`T1`) |
