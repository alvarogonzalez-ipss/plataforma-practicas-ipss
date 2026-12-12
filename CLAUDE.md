# Instrucciones del Proyecto — Plataforma de Gestión de Prácticas IPSS

Consulta [AGENTS.md](AGENTS.md) como fuente principal de contexto técnico y reglas de negocio críticas del proyecto.

## Referencias clave
- Alcance y flujo Gitflow: [README.md](README.md)
- Modelo de datos (MySQL 8.0): [docs/diagrama-er.md](docs/diagrama-er.md)
- Traspaso a QA y Producción (Área de TI IPSS): [docs/despliegue-qa-ti.md](docs/despliegue-qa-ti.md)
- Historial de cambios: [CHANGELOG.md](CHANGELOG.md)

## Verificación antes de cada PR
```bash
vendor/bin/pint --test
php artisan test
```
