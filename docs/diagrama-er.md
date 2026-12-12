# Diagrama Entidad-Relación (ER) — Plataforma de Prácticas IPSS

Modelo relacional generado a partir de las migraciones vigentes:
- `database/migrations/0001_01_01_000000_create_users_table.php`
- `database/migrations/2026_11_01_000003_create_ipss_practicas_schema.php`
- `database/migrations/2026_11_23_000004_create_notifications_table.php`

Motor objetivo: **MySQL 8.0** (`ipss_practicas_db`).

---

## 1. Diagrama ER (Mermaid)

```mermaid
erDiagram
    users {
        bigint_unsigned id PK
        varchar_15 rut UK "Nullable"
        varchar_255 name
        varchar_255 email UK
        enum rol "estudiante|coordinador|supervisor|admin"
        varchar_120 carrera "Nullable"
        enum nivel_formativo "tecnico|ingenieria (Nullable)"
        timestamp email_verified_at "Nullable"
        varchar_255 password "Nullable (SSO MS365)"
        varchar_255 microsoft_id UK "Nullable"
        boolean activo "Default true"
        varchar_100 remember_token "Nullable"
        timestamp created_at "Nullable"
        timestamp updated_at "Nullable"
    }

    solicitudes {
        bigint_unsigned id PK
        bigint_unsigned estudiante_id FK "RESTRICT on delete"
        bigint_unsigned supervisor_id FK "SET NULL on delete (Nullable)"
        bigint_unsigned revisado_por FK "SET NULL on delete (Nullable)"
        smallint_unsigned anio "Default 2026"
        enum trimestre "T1|T2|T3"
        enum modalidad "convencional|convalidacion|clinica_tecnologica"
        enum estado "enviada|en_revision|con_observaciones|rechazada|aprobada|anulada"
        varchar_150 empresa_nombre "Nullable en Clinica"
        varchar_20 empresa_rut "Nullable"
        varchar_120 supervisor_empresa_nombre "Nullable"
        varchar_120 supervisor_empresa_email "Nullable"
        varchar_30 supervisor_empresa_telefono "Nullable"
        text funciones_declaradas "Nullable"
        smallint_unsigned horas_requeridas "Default 360"
        smallint_unsigned meses_experiencia_declarados "Min 12 en Convalidacion (Nullable)"
        enum modalidad_taller "individual|grupal"
        boolean seguro_escolar_emitido "Default false"
        boolean recordatorio_eva_enviado "Default false"
        text observacion_actual "Nullable"
        timestamp fecha_envio "Default CURRENT_TIMESTAMP"
        timestamp fecha_resolucion "Nullable"
        timestamp created_at "Nullable"
        timestamp updated_at "Nullable"
    }

    documentos_solicitud {
        bigint_unsigned id PK
        bigint_unsigned solicitud_id FK "CASCADE on delete"
        bigint_unsigned subido_por FK "RESTRICT on delete"
        enum tipo_documento "ficha|antiguedad|cotizaciones_12m|rtm_inicial|seguro|comprobante"
        varchar_255 nombre_original
        varchar_255 ruta_privada "storage/app/private"
        varchar_60 mime_type "Default application/pdf"
        int_unsigned peso_kb "Max 10240 KB (10 MB)"
        smallint_unsigned version "Default 1"
        timestamp created_at "Nullable"
        timestamp updated_at "Nullable"
    }

    historial_estados {
        bigint_unsigned id PK
        bigint_unsigned solicitud_id FK "CASCADE on delete"
        bigint_unsigned usuario_id FK "RESTRICT on delete"
        varchar_30 estado_anterior "Nullable"
        varchar_30 estado_nuevo
        text motivo_u_observacion "Obligatorio si con_observaciones o rechazada"
        timestamp created_at "Nullable"
        timestamp updated_at "Nullable"
    }

    grupos_taller {
        bigint_unsigned id PK
        varchar_100 nombre_grupo
        smallint_unsigned anio "Default 2026"
        enum trimestre "T1|T2|T3"
        tinyint_unsigned min_integrantes "Default 2"
        tinyint_unsigned max_integrantes "Default 3"
        enum estado_grupo "en_formacion|completo|validado"
        timestamp created_at "Nullable"
        timestamp updated_at "Nullable"
    }

    grupo_taller_user {
        bigint_unsigned id PK
        bigint_unsigned grupo_taller_id FK "CASCADE on delete"
        bigint_unsigned estudiante_id FK "CASCADE on delete"
        bigint_unsigned solicitud_id FK "CASCADE on delete"
        timestamp created_at "Nullable"
        timestamp updated_at "Nullable"
    }

    notifications {
        char_36 id PK "UUID"
        varchar_255 type
        varchar_255 notifiable_type "Polimorfica (App\\Models\\User)"
        bigint_unsigned notifiable_id FK "Polimorfica hacia users.id"
        text data "JSON payload notificacion"
        timestamp read_at "Nullable"
        timestamp created_at "Nullable"
        timestamp updated_at "Nullable"
    }

    users ||--o{ solicitudes : "estudiante_id (postula)"
    users ||--o{ solicitudes : "supervisor_id (supervisa)"
    users ||--o{ solicitudes : "revisado_por (evalua)"
    users ||--o{ documentos_solicitud : "subido_por (carga PDF)"
    users ||--o{ historial_estados : "usuario_id (registra cambio)"
    users ||--o{ grupo_taller_user : "estudiante_id (integra)"
    users ||--o{ notifications : "notifiable_id (recibe alertas)"

    solicitudes ||--o{ documentos_solicitud : "solicitud_id (adjunta)"
    solicitudes ||--o{ historial_estados : "solicitud_id (traza)"
    solicitudes ||--o| grupo_taller_user : "solicitud_id (vincula en Clinica)"

    grupos_taller ||--o{ grupo_taller_user : "grupo_taller_id (agrupa 2-3)"
```

---

## 2. Resumen de Restricciones, Índices y Reglas de Negocio

### Índices y Claves Únicas
| Tabla | Tipo | Columnas | Propósito |
| :--- | :--- | :--- | :--- |
| `users` | `UNIQUE` | `rut`, `email`, `microsoft_id` | Identificación única institucional y SSO Microsoft 365. |
| `solicitudes` | `INDEX` | `(anio, trimestre, estado, modalidad)` | `idx_solicitudes_filtro_coord` para bandeja del coordinador (RNF_01). |
| `solicitudes` | `INDEX` | `(estudiante_id, estado)` | `idx_solicitudes_estudiante` para consulta rápida del estudiante. |
| `grupo_taller_user` | `UNIQUE` | `(estudiante_id, solicitud_id)` | Impide que un estudiante inscriba la misma solicitud en más de un grupo. |
| `notifications` | `INDEX` | `(notifiable_type, notifiable_id)` | Consulta rápida de notificaciones no leídas por usuario. |

### Reglas de Integridad Aplicadas en Dominio (Eloquent)
1. **Modalidades y Taller de Integración (`solicitudes`):**
   - `convencional` y `convalidacion` fuerzan `modalidad_taller = 'individual'`.
   - `clinica_tecnologica` omite datos de empresa externa y fuerza `modalidad_taller = 'grupal'`.
2. **Grupos de Clínica Tecnológica (`grupos_taller` y `grupo_taller_user`):**
   - Solo aceptan solicitudes con `modalidad = 'clinica_tecnologica'` y pertenecientes al mismo `estudiante_id`.
   - Rango obligatorio de **mínimo 2 y máximo 3 integrantes** por grupo.
3. **Trazabilidad (`historial_estados`):**
   - Transiciones hacia `con_observaciones` o `rechazada` exigen `motivo_u_observacion` no vacío.
4. **Seguridad Documental ISO/IEC 25010 (`documentos_solicitud`):**
   - Valores válidos de `tipo_documento`: `ficha_inscripcion_firmada`, `certificado_antiguedad_laboral`, `certificado_cotizaciones_12m`, `rtm_inicial`, `carta_seguro_escolar`, `comprobante_inscripcion`.
   - Almacenamiento estricto en disco privado (`storage/app/private`), formato `application/pdf` y máximo 10 MB (`10240` KB).

> **Nota de tablas de infraestructura Laravel:** Existen además las 8 tablas estándar de soporte de framework (`migrations`, `password_reset_tokens`, `sessions`, `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs`), omitidas del diagrama de dominio por no almacenar entidades de negocio IPSS.
