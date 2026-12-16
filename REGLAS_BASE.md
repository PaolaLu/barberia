# Reglas Base de Desarrollo — Plantilla para todos mis sistemas

> Reglas globales. Aplican a TODO proyecto, salvo que el `CLAUDE.md` del proyecto indique otra cosa.
> Claude / Claude Code: leé esto antes de proponer, instalar o configurar cualquier cosa.

---

## 0. Cómo trabajamos

- Soy desarrolladora y Product Owner. Trabajamos con **Scrum** (sprints de 1 semana).
- Hablame en **español**, con explicaciones claras y paso a paso.
- **Una historia de usuario por vez.** Antes de escribir código: mostrá un plan corto (archivos, migraciones, rutas, tests) y **esperá mi OK**.
- Si algo es ambiguo, **preguntá antes de suponer**.
- Para cambios chicos, editá solo lo necesario: no reescribas archivos completos.
- Respuestas breves cuando la tarea es simple (cuido el consumo del plan).
- No avances a la siguiente historia sin que yo lo pida.

---

## 1. Entorno de producción (Hostinger Web Hosting Business)

- Hosting **compartido**, administrado desde hPanel. SSH disponible **sin root** (no se pueden instalar paquetes de sistema, demonios ni Docker).
- Servidor web: **LiteSpeed**.
- **PHP 8.2+**. PHP 8.3 está soportado, pero se activa manualmente por SSH (no aparece en el selector de hPanel).
- Base de datos: **MySQL/MariaDB** (phpMyAdmin incluido).
- Deploy: Git (auto-deploy) o SSH + Composer.
- Cron jobs disponibles desde hPanel.
- Node.js se usa **solo para compilar assets en local**, nunca como proceso en el servidor.
- Objetivo: todo debe funcionar en hosting compartido **sin costo adicional** al plan.

## 2. Entorno local

- **Laragon** (Windows) + **HeidiSQL** (incluido) para la base de datos. MySQL Workbench no es necesario.
- Git + GitHub/GitLab (repos privados gratuitos).

---

## 3. Tecnologías PERMITIDAS

**Backend**
- PHP 8.2+/8.3 y la versión estable de **Laravel** compatible con el hosting.
- Composer, Eloquent, Blade, Validation, Sanctum.
- **MySQL/MariaDB** como único motor.
- **Colas con driver `database`**, procesadas por cron (`schedule:run` → `queue:work --stop-when-empty`). Nunca como proceso persistente.
- **Scheduler** disparado por un único cron en hPanel (`php artisan schedule:run` cada minuto).
- Logs `single`/`daily` (archivo local).
- Mail por **SMTP del hosting** (Mailtrap para pruebas).

**Frontend**
- **Blade + Livewire + Alpine.js**.
- **Tailwind CSS** compilado con **Vite** en local. A producción se sube solo `public/build`.

**Calidad**
- Laravel Pint, PHPStan/Larastan, PHPUnit o Pest (en local/CI, no en el hosting).

## 4. Tecnologías NO permitidas

- Stacks que requieran root o VPS: Python/Django/Flask, Java, ASP.NET, Node con SSR persistente (Next.js server), Docker.
- Redis, Memcached, Supervisor, Horizon, `queue:work` como demonio.
- WebSockets persistentes (Reverb, Soketi). Si hace falta tiempo real: **polling** (ej. `wire:poll` de Livewire).
- Servicios o paquetes **de pago**: Forge, Vapor, Laravel Cloud, Pusher pago, CDNs o monitoreo pagos, temas o paquetes comerciales.
- APIs de terceros con costo por uso, salvo que yo lo apruebe.
- Dependencias que requieran extensiones PHP o binarios no incluidos por Hostinger.

## 5. Checklist antes de agregar una tecnología nueva

1. ¿Es 100% gratuita (sin límites que después obliguen a pagar)?
2. ¿Corre sin root y sin procesos persistentes?
3. ¿Es compatible con PHP 8.2+ y MySQL/MariaDB?
4. ¿No depende de Redis, Docker ni de un runtime que Hostinger Business no ofrezca?
5. Si falla algún punto: **no se instala**. Se propone una alternativa o se documenta en `docs/DECISIONES.md` para decidir juntas.

**Nunca instales un paquete sin consultarme primero.**

---

## 6. Convenciones de código

- Seguir las convenciones de Laravel.
- Código (clases, tablas, variables) en **inglés**. Textos visibles al usuario en **español**.
- Controladores delgados: la lógica de negocio va en **Actions/Services**.
- Validación con **Form Requests**; autorización con **Policies**.
- Cambios de base de datos **solo con migraciones**, nunca a mano.
- **Seeders con datos demo realistas** (sirven para probar, para la demo de venta y para las capturas de marketing).
- Zona horaria de la app configurada en `config/app.php` (por defecto `America/Argentina/Buenos_Aires`).
- Pasar **Pint** antes de cada commit.

## 7. Seguridad (mínimos obligatorios)

- Validación siempre del lado del servidor (no confiar en el front).
- CSRF activo; **rate limiting** en formularios públicos.
- Links sensibles (cancelar, confirmar) con **URLs firmadas** (`signed routes`).
- Nunca subir secretos al repo. Mantener `.env.example` actualizado.
- En producción: `APP_DEBUG=false`, `APP_ENV=production`.
- Si el sistema es multi-cliente: **cada consulta filtrada por su cliente** (global scope); probar con tests que un cliente nunca vea datos de otro.

## 8. Definition of Done (DoD)

Una historia está terminada cuando:
- [ ] Cumple todos los criterios de aceptación.
- [ ] Tiene tests (feature tests como mínimo) y pasan todos.
- [ ] Pint sin errores.
- [ ] Se ve y funciona bien **en celular** (mobile-first).
- [ ] Commit hecho con mensaje claro.
- [ ] `CLAUDE.md` → "Estado actual" actualizado.
- [ ] Si agrega algo vendible: `docs/MARKETING.md` actualizado.

## 9. Git

- Un commit por historia como mínimo. Mensajes en español: `feat: reserva pública de turnos`, `fix: ...`, `docs: ...`.
- `main` = lo que está en producción. Trabajar en ramas `feature/nombre-corto`.

## 10. Documentación de cada proyecto

```
CLAUDE.md              ← contexto del proyecto + estado actual (Claude Code lo lee solo)
docs/
  VISION.md            ← problema, usuarios, propuesta de valor
  BACKLOG.md           ← historias de usuario priorizadas
  DECISIONES.md        ← decisiones técnicas y por qué
  MARKETING.md         ← resumen vendible del sistema (se actualiza cada sprint)
  DEPLOY.md            ← pasos de puesta en producción
```

## 11. Pensado para vender

- Interfaz **simple, mobile-first**, para usuarios no técnicos.
- Seeder de **demo** con un cliente ficticio prolijo (nombres, fotos de ejemplo, datos creíbles).
- Al cerrar cada sprint, actualizar `docs/MARKETING.md` con las funcionalidades nuevas **en lenguaje de beneficio** ("tus clientes reservan solos las 24 hs", no "CRUD de turnos").

## 12. Deploy a Hostinger (resumen)

1. `npm run build` en local; subir `public/build`.
2. `composer install --no-dev --optimize-autoloader` (SSH).
3. `php artisan migrate --force`.
4. `php artisan config:cache && php artisan route:cache && php artisan view:cache`.
5. Cron en hPanel: `php /home/USUARIO/ruta/artisan schedule:run` cada minuto.
6. SSL activo y `APP_URL` correcto.
