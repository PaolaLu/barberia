# DECISIONES técnicas — Barbería

> Registro de decisiones y su motivo. Si una decisión cambia, **no se borra**: se marca como "Reemplazada por D-XX" y se agrega la nueva.
> Toda tecnología nueva pasa antes por el checklist de REGLAS_BASE §5.

## Índice

| # | Decisión | Estado |
|---|---|---|
| D-01 | Laravel 13 + PHP 8.3 + MySQL/MariaDB | ✅ Aceptada |
| D-02 | Multi-barbería: una base, `barbershop_id` + global scope, sin paquete | ✅ Aceptada |
| D-03 | `users` sin global scope; protección con Policies | ✅ Aceptada |
| D-04 | URL pública por ruta (`/{slug}`), no por subdominio | ✅ Aceptada |
| D-05 | Frontend Blade + Livewire + Alpine + Tailwind (Vite en local) | ✅ Aceptada |
| D-06 | Roles con una columna `role` + Policies (sin paquete de permisos) | ✅ Aceptada |
| D-07 | Disponibilidad calculada al vuelo, sin tabla de "slots" | ✅ Aceptada |
| D-08 | Descansos y francos como tramos del horario semanal | ✅ Aceptada |
| D-09 | Doble reserva: transacción + `lockForUpdate` sobre el barbero | ✅ Aceptada |
| D-10 | Fechas en hora local de Argentina, sin TZ por barbería | ✅ Aceptada |
| D-11 | Links públicos con ULID + URLs firmadas | ✅ Aceptada |
| D-12 | Notificaciones: email SMTP por cola + links `wa.me` | ✅ Aceptada |
| D-13 | Cola `database` + un solo cron por minuto | ✅ Aceptada |
| D-14 | "Tiempo real" con `wire:poll` | ✅ Aceptada |
| D-15 | Cliente sin cuenta; email opcional | ✅ Aceptada |
| D-16 | Anti-abuso sin captcha: rate limit + honeypot + tope por WhatsApp | ✅ Aceptada |
| D-17 | Precio y duración se copian al turno (snapshot) | ✅ Aceptada |
| D-18 | Imágenes en disco `public`, achicadas con GD (actualizada en HU-05) | ✅ Aceptada |
| D-19 | Alcance: widget, reprogramar y theming a v1.1; sin pagos | ✅ Aceptada |
| D-20 | Login con Fortify (base del starter kit de Livewire), sin Flux | ✅ Aceptada |
| D-21 | PHPUnit para los tests | ✅ Aceptada |
| D-22 | Nombre comercial | ⏳ Pendiente |
| D-23 | Setup: español y logs sin paquetes | ✅ Aceptada |
| D-24 | Barbería actual: falla cerrado y antes de resolver la URL | ✅ Aceptada |
| D-25 | Invitación al dueño con el reset de Fortify + "Reenviar invitación" | ✅ Aceptada |
| D-26 | `storage:link` en Hostinger: habilitar `symlink` o `ln -s`; plan B sin enlace | ✅ Aceptada |
| D-27 | Reglas de reserva con opciones fijas | ✅ Aceptada |
| D-28 | Servicios: precio en pesos enteros, desactivar sin borrar, orden con flechas | ✅ Aceptada |
| D-29 | Barberos: ficha separada del usuario, el dueño puede atender, desactivar bloquea el login | ✅ Aceptada |
| D-30 | Horario semanal: se guarda la semana entera, validaciones y JS propio | ✅ Aceptada |
| D-31 | Bloqueos: intervalo [inicio, fin), sin edición, permisos por rol, aviso de turnos preparado | ✅ Aceptada |

---

### D-01 — Laravel 13 + PHP 8.3 + MySQL/MariaDB (2026-12-15)
- **Decisión:** Laravel 13 sobre PHP 8.3, base MySQL/MariaDB.
- **Por qué:** es lo que permite el hosting compartido (REGLAS_BASE §1) y Paola ya lo tiene andando en local. Laravel 13 pide PHP 8.3, que en Hostinger hay que **activar a mano por SSH** (no aparece en hPanel).
- **Consecuencia:** el primer deploy (Sprint 2) verifica PHP 8.3 y las extensiones que pide Laravel antes de seguir construyendo.

### D-02 — Multi-barbería en una sola base (2026-12-15)
- **Decisión:** una instalación y una base para todas las barberías. Las tablas de cada barbería llevan `barbershop_id` y un global scope (trait `BelongsToBarbershop`) que filtra y completa ese campo solo.
- **Por qué:** es lo más simple de mantener y desplegar en hosting compartido (una sola base, un solo deploy, una sola migración). Un paquete de tenancy agrega complejidad que no necesitamos.
- **Descartado:** una base por barbería (no escala en hPanel, migraciones N veces); paquetes tipo `stancl/tenancy` (más de lo que hace falta).
- **Obligatorio:** test de aislamiento entre dos barberías (HU-01).

### D-03 — `users` sin global scope (2026-12-15)
- **Decisión:** la tabla `users` no lleva global scope. Se protege con Policies y con el middleware de barbería actual.
- **Por qué:** el login tiene que encontrar al usuario **antes** de saber de qué barbería es. Además, el superadmin no tiene barbería (`barbershop_id = null`).

### D-04 — URL por ruta, no por subdominio (2026-12-15)
- **Decisión:** `midominio.com/{slug}` y `midominio.com/{slug}/reservar`.
- **Por qué:** los subdominios comodín (`*.midominio.com`) en hosting compartido complican DNS y SSL. La ruta funciona con un solo certificado.
- **Consecuencia:** lista de slugs reservados (`admin`, `login`, `panel`, `privacidad`, etc.) que no se pueden usar como nombre de barbería. Las rutas del sistema se registran antes que `/{slug}`.

### D-05 — Blade + Livewire + Alpine + Tailwind (2026-12-15)
- **Decisión:** interfaz server-side con Livewire para lo interactivo (reserva por pasos, agenda) y Alpine para detalles. Tailwind compilado con Vite **en local**; a producción solo sube `public/build`.
- **Por qué:** no requiere Node en el servidor (REGLAS_BASE §1) y es rápido de desarrollar para una sola persona.
- **Descartado:** SPA con Vue/React (más código, API aparte), Inertia (no aporta para este caso).

### D-06 — Roles simples (2026-12-15)
- **Decisión:** columna `role` en `users` (`superadmin`, `owner`, `barber`) + Policies de Laravel.
- **Por qué:** son 3 roles fijos. Un paquete de permisos (ej. spatie/laravel-permission) suma tablas y conceptos sin beneficio en el MVP.

### D-07 — Disponibilidad calculada al vuelo (2026-12-15)
- **Decisión:** los horarios libres se calculan en cada consulta (`AvailabilityService`) a partir de horario − bloqueos − turnos. No se guarda una tabla de horarios pre-generados.
- **Por qué:** no hay que regenerar nada cuando cambia un horario, un servicio o un bloqueo; una sola fuente de verdad. Con 3–6 barberos son 2–3 consultas por barbero: rápido sin caché.
- **Detalle:** `docs/MODELO_DATOS.md` §4.

### D-08 — Descansos y francos como tramos (2026-12-15)
- **Decisión:** `barber_schedules` admite varios tramos por día. El hueco entre tramos es el descanso; un día sin tramos es franco.
- **Por qué:** evita una tabla de descansos y casos raros (descansos fuera del horario).
- **Además:** el "horario general" de la barbería es **solo informativo** para el sitio; la disponibilidad sale únicamente del horario de cada barbero.

### D-09 — Doble reserva: lock por barbero (2026-12-15)
- **Decisión:** la Action `CreateAppointment` abre una transacción, bloquea la fila del barbero con `lockForUpdate`, revalida todo y recién ahí crea el turno. La usan la reserva online **y** la carga manual.
- **Por qué:** el turno que chocaría todavía no existe, así que no se puede bloquear; la fila del barbero sirve de semáforo. Barberos distintos no se esperan entre sí.
- **Descartado:** índice único (`barber_id`, `starts_at`): no detecta superposiciones con duraciones distintas y bloquearía reservar un horario cancelado.
- **Obligatorio:** tests de superposición (HU-13). Detalle en `docs/MODELO_DATOS.md` §5.

### D-10 — Hora local de Argentina (2026-12-15)
- **Decisión:** `APP_TIMEZONE=America/Argentina/Buenos_Aires` y los `datetime` se guardan en hora local. No hay zona horaria por barbería.
- **Por qué:** todas las barberías del MVP están en Argentina, que hoy no tiene horario de verano. Es más simple de leer en la base y en los tests.
- **Revisar si:** se vende fuera de Argentina o vuelve el horario de verano → agregar `timezone` por barbería y guardar en UTC.

### D-11 — ULID + URLs firmadas (2026-12-15)
- **Decisión:** los turnos tienen `public_id` (ULID) para las URLs; los links de cancelar son **signed routes** con vencimiento al inicio del turno.
- **Por qué:** no se exponen ids correlativos y nadie puede cancelar un turno ajeno cambiando un número.

### D-12 — Notificaciones gratuitas (2026-12-15)
- **Decisión:** email por el **SMTP del hosting** (Mailtrap en local), enviados por cola. WhatsApp solo como links `wa.me` con mensaje prellenado (el usuario toca y envía).
- **Por qué:** costo cero. Las APIs de WhatsApp/SMS cobran por mensaje (REGLAS_BASE §4).
- **Riesgo:** mails a spam → configurar SPF/DKIM del dominio en hPanel (Sprint 2).

### D-13 — Cola `database` + un cron (2026-12-15)
- **Decisión:** `QUEUE_CONNECTION=database`. Un único cron en hPanel cada minuto: `php artisan schedule:run`. El scheduler corre `queue:work --stop-when-empty` y el job de recordatorios.
- **Por qué:** no hay procesos persistentes ni Redis en hosting compartido.
- **Consecuencia:** un mail puede tardar hasta ~1 minuto en salir. Aceptable.

### D-14 — "Tiempo real" con polling (2026-12-15)
- **Decisión:** la agenda del panel se refresca con `wire:poll` cada 60 s.
- **Por qué:** sin websockets (Reverb/Pusher no permitidos). Para una agenda de barbería, 1 minuto es suficiente.

### D-15 — Cliente sin cuenta, email opcional (2026-12-15)
- **Decisión:** el cliente reserva con nombre + WhatsApp; el email es opcional. Se guarda en `customers` (único por barbería + WhatsApp).
- **Por qué:** pedir cuenta o email baja la conversión. Sin email, la pantalla final da el link de cancelar y un botón para guardarse el resumen por WhatsApp; el recordatorio queda manual desde el panel.

### D-16 — Anti-abuso sin captcha (2026-12-15)
- **Decisión:** rate limiting por IP + campo honeypot + máximo 2 turnos futuros por WhatsApp (configurable por barbería).
- **Por qué:** cubre el abuso esperable sin servicios de terceros ni fricción para el cliente.
- **Revisar si:** aparecen reservas falsas en producción → evaluar Cloudflare Turnstile (gratuito), pasando el checklist de REGLAS_BASE §5.

### D-17 — Snapshot de precio y duración (2026-12-15)
- **Decisión:** el turno guarda `price` y `duration_minutes` al reservarse.
- **Por qué:** si el dueño cambia un precio o una duración, los turnos ya tomados no cambian.

### D-18 — Imágenes en disco `public`, achicadas con GD (2026-12-15, actualizada 2026-12-16 en HU-05)
- **Decisión:** logo, portada y fotos en el disco `public` (ver D-26 para el enlace en Hostinger). Validación: JPG/PNG/WebP, máx. 2 MB y máx. 6000×6000 px. **Se achican con GD** (viene con PHP, sin paquetes) en `App\Services\ImageResizer`: logo hasta 512×512, portada hasta 1600×900, manteniendo la proporción y sin agrandar. Se guardan en **WebP** (calidad 80); si el servidor no tiene WebP, en PNG.
- **Por qué:** una foto de celular de 2 MB pasa a pesar ~50–150 KB; el sitio carga rápido en datos móviles. GD corrige la rotación de las fotos de celular (EXIF) y al recodificar borra los datos EXIF (ubicación).
- **Cambio respecto de la versión original:** antes era "sin redimensionar en el MVP"; se cambió porque GD no suma dependencias.
- **Detalle:** las imágenes se guardan en `barbershops/{id}/logo-{aleatorio}.webp`; al reemplazar o quitar, la anterior se borra **después** de guardar los datos (si algo falla, queda la vieja).
- **Memoria:** una imagen de 6000×6000 usa ~150 MB al procesarse; entra en el `memory_limit` del hosting. Verificar en el deploy (HU-23).

### D-19 — Alcance del MVP (2026-12-15)
- **Decisión:** widget `<iframe>`, reprogramar y theming completo pasan a **v1.1**. Sin pagos ni señas. Solo un color principal + logo + portada.
- **Por qué:** llegar antes a la piloto. El link directo cubre casi todos los casos del widget; cancelar + reservar de nuevo cubre reprogramar.
- **Detalle:** `docs/REVISION_MVP.md`.


### D-23 — Setup: español y logs sin paquetes (2026-12-15)
- **Decisión:** traducciones escritas a mano en `lang/es/` (validación, login, contraseñas, paginación), sin paquetes. Logs `daily`. En local `MAIL_MAILER=log` hasta cargar Mailtrap.
- **Por qué:** REGLAS_BASE §5 (no sumar paquetes sin necesidad).

### D-24 — Barbería actual: falla cerrado y antes de resolver la URL (2026-12-15)
- **Decisión:** la barbería actual vive en `App\Services\CurrentBarbershop` (una por request). La fijan dos middlewares: `SetBarbershopFromSlug` (alias `barbershop.slug`, sitio público) y `SetCurrentBarbershop` (grupo `web`, usuario logueado). Si hay slug, manda el slug.
- **Falla cerrado:** sin barbería actual, el global scope no devuelve nada. El superadmin usa `withoutGlobalScope(BarbershopScope::class)`; jobs y seeders llaman a `CurrentBarbershop::set()`.
- **Orden:** los dos middlewares corren antes de `SubstituteBindings` (prioridad en `bootstrap/app.php`). Si no, los modelos de la URL se buscarían sin saber la barbería.
- **Tests:** `tests/Feature/BarbershopIsolationTest.php`.
- **Pendiente:** los tests corren en SQLite en memoria; para probar el `lockForUpdate` real (HU-13) puede hacer falta MySQL.

### D-25 — Invitación al dueño con el reset de Fortify (2026-12-16)
- **Decisión:** al dar de alta una barbería (HU-03), el dueño se crea con una contraseña aleatoria y recibe un email de bienvenida (`WelcomeNotification`, que también usan los barberos en HU-08) con un token del broker de contraseñas de Fortify. El link abre la misma pantalla "Nueva contraseña" de "olvidé mi contraseña". Sin pantallas, tablas ni paquetes nuevos.
- **Vencimiento:** el token vence a los **60 minutos** (igual que "olvidé mi contraseña"). No se alarga para no debilitar la recuperación de contraseña. Si vence, el superadmin toca **"Reenviar invitación"** en el listado (crear un token nuevo invalida el anterior) o el dueño usa "Olvidé mi contraseña".
- **Invitación pendiente = `email_verified_at` vacío.** `ResetUserPassword` lo completa al definir la contraseña (usar el link prueba que el email es suyo). Así no hace falta una columna nueva. "Reenviar invitación" solo aparece y solo funciona mientras está vacío.
- **Email sincrónico:** por ahora se manda en el mismo request (como el de Fortify). Pasarlo a la cola `database` cuando esté el cron (D-13).
- **Slugs reservados:** lista única en `config/barberia.php` (`reserved_slugs`); la usa la validación del alta y la va a usar la ruta pública `/{slug}` (HU-20). Si el slug viene vacío se arma con el nombre y se le suma `-2`, `-3`… si ya existe o está reservado; si lo escribe el superadmin, se valida tal cual (repetido o reservado = error).
- **Suspender / activar** (HU-04, en parte) es un `PATCH` que invierte `is_active`; el bloqueo de login ya existía (HU-02).

### D-26 — `storage:link` en Hostinger (2026-12-16)
- **Situación:** según la documentación de Hostinger, en los planes Web y Cloud la función PHP `symlink()` viene **desactivada por defecto**, así que `php artisan storage:link` falla. Los planes Agency no admiten symlinks.
- **Decisión (plan A):** en hPanel → Websites → Manage site → **PHP Configuration → PHP options**, sacar `symlink` de `disableFunctions`, y correr `php artisan storage:link`. Alternativa equivalente: crear el enlace por SSH con `ln -s` (no depende de la función PHP). Pasos en `docs/DEPLOY.md`.
- **Plan B (si nada de lo anterior funciona):** apuntar el disco `public` a una carpeta real, `'root' => public_path('storage')` en `config/filesystems.php`, y no usar enlace. Es una línea: el código usa siempre `Storage::disk('public')` y las URLs se arman como `asset('storage/...')`. `public/storage` está en `.gitignore`, así que los deploys por Git no la pisan.
- **Pendiente:** verificarlo en la cuenta real en el primer deploy (HU-23). Fuentes: hostinger.com/support/1583694 y hostinger.com/support/3212034.

### D-27 — Reglas de reserva con opciones fijas (2026-12-16)
- **Decisión:** anticipación mínima, límite para cancelar e intervalo de turnos se eligen de **listas con textos** ("1 hora", "Hasta 2 horas antes", "Cada 15 minutos"); días máximos (1–90) y turnos por WhatsApp (1–5) son números. Las opciones viven en `config/barberia.php` (`booking_rules`) y la validación solo acepta esos valores.
- **Por qué:** el dueño no tiene que convertir horas a minutos ni pensar en valores raros; cada campo tiene un ejemplo concreto debajo.
- **Valores por defecto** (columnas de `barbershops`): 1 h, 30 días, 2 h antes, 2 turnos por WhatsApp, cada 15 min.
- **Uso:** las leen el cálculo de horarios (HU-11), el anti-abuso (HU-13) y la cancelación (HU-14).

### D-28 — Servicios: pesos enteros, sin borrar, orden con flechas (2026-12-16)
- **Precio en pesos enteros:** la UI pide y muestra pesos sin centavos ("$ 12.500"); la columna sigue siendo `decimal(10,2)` (modelo de datos) y el modelo la castea a entero. Se acepta "12.500", "$ 12500" o "1.250.000" (el punto solo como separador de miles); "12500,50" o "12500.5" son error con el mensaje "Escribí el precio en pesos, sin centavos." El campo es de texto con `inputmode="numeric"` (teclado numérico en el celular) para que el servidor pueda explicar el error.
- **Desactivar, no borrar:** un servicio inactivo no se ofrece en la reserva pero sigue existiendo, así los turnos viejos nunca pierden su servicio (y conservan su precio por D-17).
- **Orden con flechas ↑ ↓** (sin JS ni arrastrar): más fácil en el celular. `MoveInOrder` (común a servicios y barberos) renumera la lista 1, 2, 3… dentro de una transacción.
- **Nombre único por barbería** (índice `unique(barbershop_id, name)` + validación). Duración 15–240 min, de a 5.
- **Aislamiento:** `Service` usa `BelongsToBarbershop`; un servicio de otra barbería da 404 (el scope corre antes de resolver la URL, D-24) y `ServicePolicy` lo confirma.

### D-29 — Barberos (2026-12-16)
- **Ficha separada del usuario:** `barbers` (con global scope) tiene `user_id` opcional y único. Un barbero puede no tener acceso al panel; si se le carga un email se crea un usuario `barber` y recibe la invitación de D-25 (`SendInvitation` + `WelcomeNotification`, ahora comunes a dueños y barberos).
- **El dueño también puede atender:** "Yo también atiendo" crea su ficha vinculada a su propio usuario; sigue siendo `owner` (no se le cambia el rol ni se le manda invitación). Una sola ficha por usuario.
- **Desactivar sin borrar:** no se ofrece en la reserva (HU-11/12) y conserva sus turnos. Su usuario `barber` queda con `is_active = false` (no entra al panel; se reactiva junto con la ficha). El dueño que atiende **no** pierde el acceso.
- **Email no editable** si ya tiene usuario (pendiente en el backlog). Se puede reenviar la invitación mientras no haya creado su contraseña.
- **Servicios:** pivote `barber_service`; la validación solo acepta servicios de la propia barbería. Un barbero activo hace al menos uno.
- **Reuso:** foto con `ImageResizer` (600×600, WebP) mediante el trait `ReplacesImages` (también lo usa HU-05); orden con `MoveInOrder` (también servicios).
---

## Pendientes

### D-20 — Login con Fortify, sin Flux (2026-12-16)
- **Decisión:** usamos la base del starter kit oficial de Livewire, que hace la autenticación con **Laravel Fortify** (gratis, oficial). Como el proyecto ya existía, no se corrió `laravel new`: se instaló solo `laravel/fortify` y se trajo a mano la parte de login, logout y recuperar contraseña.
- **Qué quedó afuera del kit:** registro público (los usuarios los crea el superadmin en HU-03 o el dueño), 2FA, passkeys, verificación de email, pantallas de settings, `laravel/chisel`, `livewire/blaze`, `laravel/sail`, `vite-plus` y `@laravel/passkeys`.
- **Rutas:** `Fortify::ignoreRoutes()` y las 7 rutas declaradas en `routes/auth.php`. Así no existe `/register` y le sumamos rate limit a "olvidé mi contraseña" (Fortify solo lo trae para el login).
- **No usamos Flux.** Motivos: (1) tiene una parte paga (Flux Pro) y su sitio no publica una lista clara de qué componentes son gratis, así que es fácil terminar dependiendo de algo pago; (2) es una dependencia más, y con Blade + Tailwind alcanza; (3) más control sobre el diseño mobile-first y el theming por barbería. En su lugar hay componentes Blade propios en `resources/views/components` (`x-input`, `x-button`, `x-alert`, `x-layouts.auth`, `x-layouts.panel`) para usar en todo el panel.
- **Nota:** `laravel/fortify` trae como dependencias librerías de 2FA y passkeys (`pragmarx/google2fa`, `bacon/bacon-qr-code`, `web-auth/*`, `laravel/passkeys`). Son gratuitas, PHP puro y usan extensiones estándar (openssl, mbstring, iconv); quedan instaladas pero desactivadas.
- **Roles:** columna `users.role` (`superadmin`, `owner`, `barber`, enum `App\Enums\UserRole`) e `is_active`. Middleware `role:` y Gates `manage-barbershop` (solo dueño) y `superadmin`. Login bloqueado si el usuario está inactivo o su barbería suspendida; si pasa con la sesión abierta, `EnsureAccountIsActive` la cierra.

### D-21 — PHPUnit para los tests (2026-12-16)
- **Decisión:** PHPUnit (viene con Laravel). Pest no se instala.
- **Por qué:** es el estándar de Laravel, ya está configurado (`phpunit.xml`) y no suma dependencias. Se usa en todo el proyecto.

### D-22 — Nombre comercial
Opciones de `docs/VISION.md`: TurnoListo, Navaja, ElSillón. Chequear dominio e Instagram antes de decidir.

### D-30 — Horario semanal del barbero (2026-12-16)
- **Modelo:** `barber_schedules` (global scope) como en D-08: `weekday` ISO (1 = lunes), `start_time`, `end_time`. Varios tramos por día = descanso en el medio; día sin tramos = franco.
- **Se guarda la semana entera:** el formulario manda los 7 días y `SaveBarberSchedule` borra y vuelve a crear los tramos del barbero en una transacción (con lock de la fila del barbero). Nunca quedan tramos sueltos ni hace falta editar tramo por tramo.
- **Validación (servidor):** `HH:MM`, minutos de a 5, hasta 4 tramos por día, inicio antes del fin y sin superposición (`A.inicio < B.fin` y `B.inicio < A.fin`; 13:00–13:00 no choca). Un día marcado "Atiende" necesita al menos un tramo; uno que no atiende ignora lo que haya quedado cargado. No se admiten tramos que crucen la medianoche.
- **Permisos:** el dueño edita el horario de cualquier barbero de su barbería (incluido el suyo). El barbero solo ve el propio en `/panel/mi-horario`, de solo lectura; el de otro le da 403 y uno de otra barbería da 404.
- **Pantalla:** formulario común con JS propio chico (agregar/quitar tramo, "Atiende", copiar un día a lunes–viernes o a todos), sin Livewire ni paquetes, como el slug de HU-03. Campos `type="time"` (selector nativo en el celular) y botón Guardar fijo abajo.

### D-31 — Bloqueos de agenda (2026-12-16)
- **Modelo:** `time_offs` (global scope) con `barber_id` opcional (`null` = toda la barbería), `starts_at`, `ends_at` y `reason` (hasta 100). Intervalo **[inicio, fin)** como los horarios: un bloqueo que termina 13:00 no tapa un turno de las 13:00. Hora local (D-10).
- **Día completo** = de las 00:00 del primer día a las 00:00 del día siguiente al último (del 10/1 al 20/1 → 10/1 00:00 a 21/1 00:00). **Por horas** = fecha y hora de inicio y de fin; puede abarcar varios días.
- **Validación:** inicio antes del fin, minutos de a 5, el fin tiene que ser futuro (se puede cargar un imprevisto que ya empezó), hasta 1 año, barbero de la propia barbería. Se permiten bloqueos superpuestos (no hacen daño).
- **Sin edición:** se borra (definitivo, con confirmación) y se vuelve a cargar. Mantiene la historia en 2 puntos.
- **Permisos (`TimeOffPolicy`):** el dueño gestiona todos los de su barbería. El barbero crea y borra solo los suyos (el `barber_id` lo pone el servidor, mande lo que mande), ve también los de toda la barbería en solo lectura y no ve los de otros barberos. Sin ficha de barbero no puede crear.
- **Lista:** en curso y próximos primero, por fecha; los pasados ocultos, con "Ver pasados" (últimos 20).
- **Aviso de turnos (preparado):** `FindAffectedAppointments` devuelve los turnos que caen en el bloqueo (hoy vacío). En HU-12 se completa con los turnos no cancelados que se superponen; la pantalla ya muestra "Hay N turnos en ese período" con la lista. No se cancelan solos.
