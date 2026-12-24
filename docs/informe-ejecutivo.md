# Informe Ejecutivo — Plataforma de Gestión de Prácticas Profesionales y Titulación

**Institución:** Instituto Profesional San Sebastián (IPSS)  
**Unidad beneficiaria:** Dirección Académica y Coordinación de Prácticas Profesionales  
**Proyecto:** Taller de Integración Profesional (`IF406IINF`) — Versión `1.2.0`  
**Audiencia:** Dirección Académica, Jefaturas de Carrera, Coordinación de Prácticas y Comité Evaluador

---

## 1. Resumen Ejecutivo

Cada trimestre académico, el Instituto Profesional San Sebastián gestiona aproximadamente **250 procesos de Práctica Profesional** (concentrados en Trimestre 1 para carreras técnicas y Trimestre 3 para ingenierías), articulados directamente con la asignatura **Taller de Integración**.

Hasta ahora, esta operación dependía de correos electrónicos, planillas manuales y carpetas dispersas, generando demoras administrativas, reprocesos y riesgos de exposición de documentos con datos personales. Como respuesta, se diseñó y construyó la **Plataforma de Gestión de Prácticas Profesionales y Titulación IPSS**: una aplicación web institucional que centraliza en un solo lugar la postulación de estudiantes, la validación documental por modalidad, la conformación de equipos de Clínica Tecnológica, la emisión automática de documentos oficiales en PDF y la trazabilidad completa del proceso.

---

## 2. Diagnóstico del Problema

El flujo tradicional presentaba cinco brechas críticas con impacto directo en estudiantes y equipos académicos:

1. **Dispersión documental y riesgo de privacidad:** fichas firmadas, certificados laborales, RUT y antecedentes académicos circulaban por correo electrónico y archivos locales sin control de versiones ni resguardo centralizado.
2. **Falta de visibilidad para el estudiante:** los postulantes no conocían en tiempo real si su solicitud estaba recibida, en revisión o con observaciones pendientes, saturando las casillas de Coordinación con consultas repetitivas.
3. **Errores operativos por diferencias entre modalidades:** cada vía de titulación tiene reglas normativas distintas (por ejemplo, la Convalidación no lleva Seguro Escolar y exige al menos 12 meses de experiencia; la Clínica Tecnológica no usa empresa externa y exige equipos de 2 a 3 integrantes). Controlarlas manualmente producía inconsistencias.
4. **Ausencia de trazabilidad auditable:** ante observaciones o rechazos, no existía un historial consolidado que registrara quién tomó la decisión, en qué fecha y bajo qué fundamento.
5. **Carga manual en emisión de cartas y reportes:** redactar cartas de seguro escolar, emitir comprobantes y consolidar nóminas trimestrales consumía horas administrativas en los períodos de mayor demanda.

---

## 3. La Solución Implementada

La plataforma resuelve de extremo a extremo el ciclo de prácticas profesionales con identidad oficial del IPSS, acceso simplificado y reglas académicas integradas por diseño:

* **Acceso único institucional (Microsoft 365):** estudiantes, coordinadores, supervisores y administradores ingresan con su correo `@ipss.cl`, bloqueando automáticamente cuentas externas y separando permisos según rol.
* **Postulación inteligente según las 3 modalidades vigentes:**
  * **Práctica Profesional Convencional:** valida empresa, RUT chileno, supervisor y ficha firmada en PDF (360 horas). Al aprobarse, **emite automáticamente en segundos la Carta de Presentación y Seguro Escolar en PDF** con membrete IPSS y fija el Taller de Integración en modalidad individual.
  * **Convalidación Laboral o Emprendimiento:** exige acreditar al menos 12 meses de experiencia, certificado laboral/cotizaciones y RTM inicial. Al aprobarse, **evita emitir Seguro Escolar por error**, activa el recordatorio para entrega del **RTM Final en EVA** y genera el Comprobante Oficial de Inscripción en PDF.
  * **Clínica Tecnológica:** simplifica la postulación omitiendo datos de empresa externa y habilita la conformación autogestionada de **equipos de 2 a 3 integrantes**, impidiendo que un grupo supere el cupo máximo o se modifique tras ser validado por Coordinación.
* **Seguimiento transparente y notificaciones automáticas:** el estudiante visualiza una barra de avance en tiempo real, recibe alertas dentro de la plataforma y correos institucionales con membrete IPSS ante cada cambio de estado, y puede subsanar observaciones cargando nuevas versiones de sus documentos sin perder el historial.
* **Control de gestión para Coordinación y Dirección:** bandeja con indicadores en tiempo real por estado, filtros por año, trimestre (`T1`/`T2`/`T3`), modalidad y búsqueda rápida, además de **exportación inmediata de nóminas a Excel (CSV)**.
* **Acceso desde cualquier dispositivo:** diseño adaptable a computadores de escritorio, tablets y teléfonos móviles, sin requerir instalaciones adicionales para los usuarios.

---

## 4. Impacto Institucional y Beneficios Medibles

| Dimensión | Situación Anterior (Manual) | Situación con la Plataforma IPSS | Impacto Esperado |
|---|---|---|---|
| **Gestión de ~250 postulaciones/trimestre** | Correos, planillas y revisión dispersa | Bandeja única filtrable por período, modalidad y estado | Reducción sustancial de horas administrativas en picos de T1 y T3 |
| **Emisión de Seguro Escolar y Comprobantes** | Confección manual documento por documento | Generación automática en PDF oficial al aprobar | Eliminación de tiempos de espera y errores de transcripción |
| **Cumplimiento normativo por modalidad** | Verificación visual sujeta a error humano | Reglas aplicadas automáticamente (12 meses, grupos 2–3, bloqueo de seguro) | **100% de adherencia** a la normativa de Práctica y Taller de Integración |
| **Privacidad y resguardo documental** | Archivos adjuntos en correos y carpetas compartidas | Repositorio privado fuera de acceso público con descarga solo autorizada | Cumplimiento de buenas prácticas de seguridad de datos (ISO/IEC 25010) |
| **Experiencia del estudiante** | Incertidumbre y correos de consulta | Seguimiento en línea 24/7, notificaciones y subsanación guiada | Menor volumen de consultas repetitivas y resolución más ágil |
| **Auditoría y reportería** | Sin registro estructurado de decisiones | Historial inmutable con motivo obligatorio y exportación directa a Excel | Trazabilidad total para Dirección Académica y procesos de acreditación |

---

## 5. Estado Actual y Próximos Pasos

El desarrollo del sistema se encuentra **100% completado, verificado mediante 42 pruebas automatizadas** y acompañado de su documentación técnica, manual de usuario y guía operativa para el Área de TI.

Para su puesta en marcha institucional, se recomienda ejecutar tres hitos acotados junto al Área de TI del IPSS:
1. **Habilitación en ambiente QA:** despliegue en servidor institucional con registro en Microsoft Entra ID (`@ipss.cl`) y servidor de correo corporativo, siguiendo la guía entregada.
2. **Pre-carga de matrícula del trimestre:** carga inicial de la nómina de estudiantes y coordinadores para asegurar identificación inmediata (RUT, carrera y nivel formativo) desde el primer ingreso.
3. **Paso a Producción y proyección Fase 2:** apertura oficial para el próximo trimestre académico, dejando preparada la arquitectura para futuras extensiones como bitácora de seguimiento y evaluaciones en línea del docente supervisor.
