# DEPLOY — Barbería

Ver pasos completos en `REGLAS_BASE.md` (sección 12).

## Específico de este proyecto
- Activar **PHP 8.3** por SSH (Laravel 13 lo requiere).
- Cron único en hPanel, cada minuto:
  `php /home/USUARIO/ruta/artisan schedule:run`
  (procesa la cola `database` con `queue:work --stop-when-empty`).
