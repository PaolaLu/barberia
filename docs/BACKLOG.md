# BACKLOG — Barbería (MVP)

> Ordenado por prioridad (de arriba hacia abajo = orden de desarrollo, respetando dependencias).
> Puntos en Fibonacci (1, 2, 3, 5, 8). Referencia: 1 punto ≈ medio día de trabajo.
> Formato: "Como [rol] quiero [acción] para [beneficio]" + criterios Dado/Cuando/Entonces.
> Modelo de datos: `docs/MODELO_DATOS.md`.

## Resumen

| # | Historia | Épica | Pts |
|---|---|---|---|
| HU-01 | Base multi-barbería y aislamiento | Base | 3 |
| HU-02 | Login, roles y recuperar contraseña | Acceso | 3 |
| HU-03 | Superadmin da de alta una barbería ✅ | Superadmin | 3 |
| HU-04 | Superadmin suspende / reactiva 🟡 en parte | Superadmin | 2 |
| HU-05 | Datos e imagen de la barbería ✅ | Configuración | 3 |
| HU-06 | Reglas de reserva ✅ | Configuración | 1 |
| HU-07 | Servicios ✅ | Configuración | 2 |
| HU-08 | Barberos ✅ | Configuración | 3 |
| HU-09 | Horario semanal del barbero ✅ | Agenda | 3 |
| HU-10 | Bloqueos de agenda ✅ | Agenda | 2 |
| HU-11 | Cálculo de horarios disponibles | Reserva | 5 |
| HU-12 | Reserva pública en 4 pasos | Reserva | 8 |
| HU-13 | Sin doble reserva + anti-abuso | Reserva | 5 |
| HU-14 | Confirmación por email + cancelar | Notificaciones | 5 |
| HU-15 | Aviso a la barbería | Notificaciones | 2 |
| HU-16 | Agenda del día y de la semana | Panel | 5 |
| HU-17 | Carga manual de turnos | Panel | 3 |
| HU-18 | Estado del turno + botón WhatsApp | Panel | 2 |
| HU-19 | Recordatorio automático | Notificaciones | 3 |
| HU-20 | Mini sitio público | Sitio | 5 |
| HU-21 | Privacidad y consentimiento | Sitio | 1 |
| HU-22 | Seeder "Barbería Demo" | Venta | 3 |
| HU-23 | Deploy en Hostinger | Producción | 3 |
| | **Total** | | **76** |

---

## Épica: Base

### HU-01 — Base multi-barbería y aislamiento (3 pts)
**Como** superadmin **quiero** que cada barbería vea solo sus propios datos **para** poder vender el sistema a muchas barberías con una sola instalación.

- **Dado** dos barberías A y B con datos, **cuando** un usuario de A lista barberos, servicios, clientes o turnos, **entonces** solo ve los de A.
- **Dado** un usuario de A, **cuando** intenta abrir por URL un registro de B, **entonces** recibe 404.
- **Dado** un modelo con el trait `BelongsToBarbershop`, **cuando** se crea un registro, **entonces** el `barbershop_id` se completa solo con la barbería actual.
- Incluye: trait + global scope, middleware que fija la barbería actual (panel por usuario, sitio por slug), TZ en `config/app.php`, test de aislamiento.

## Épica: Acceso

### HU-02 — Login, roles y recuperar contraseña (3 pts)
**Como** dueño o barbero **quiero** entrar al panel con mi email y contraseña **para** gestionar la agenda de forma segura.

- **Dado** un usuario activo, **cuando** ingresa email y contraseña correctos, **entonces** entra al panel de su barbería.
- **Dado** un usuario con rol `barber`, **cuando** entra al panel, **entonces** solo ve su propia agenda (no configuración ni otros barberos).
- **Dado** un usuario de una barbería suspendida o un usuario inactivo, **cuando** intenta entrar, **entonces** ve "Tu cuenta está suspendida, contactanos".
- **Dado** que olvidé la contraseña, **cuando** pido recuperarla, **entonces** recibo un email con link para crear una nueva.
- Login con rate limiting. Pantallas en español y mobile-first.

## Épica: Superadmin

### HU-03 — Superadmin da de alta una barbería (3 pts) ✅
> **Hecha (Sprint 1).** Además: dirección web automática y editable, color principal, "Reenviar invitación" mientras el dueño no creó su contraseña (D-25).

**Como** superadmin **quiero** crear una barbería con su usuario dueño **para** activar a un cliente nuevo en minutos.

- **Dado** que estoy en el panel superadmin, **cuando** cargo nombre, slug y datos del dueño (nombre, email), **entonces** se crea la barbería y el dueño recibe un email para definir su contraseña.
- **Dado** un slug ya usado o reservado (`admin`, `login`, `panel`…), **cuando** lo intento guardar, **entonces** veo un error.
- **Dado** que estoy en el listado, **cuando** lo abro, **entonces** veo todas las barberías con estado y fecha de alta.

### HU-04 — Superadmin suspende / reactiva (2 pts) 🟡
> **Hecha en parte (Sprint 1, junto con HU-03):** botón suspender / activar en el listado; suspendida = sus usuarios no entran; al reactivar todo vuelve igual. **Falta:** el mensaje público "Esta barbería no está tomando turnos online", que llega con el mini sitio (HU-20).

**Como** superadmin **quiero** suspender una barbería que no pagó el abono **para** cortar el servicio sin borrar sus datos.

- **Dado** una barbería activa, **cuando** la suspendo, **entonces** su sitio muestra "Esta barbería no está tomando turnos online" y no se puede reservar.
- **Dado** una barbería suspendida, **cuando** sus usuarios intentan entrar, **entonces** no pueden (ver HU-02).
- **Dado** una barbería suspendida, **cuando** la reactivo, **entonces** todo vuelve a funcionar con sus datos intactos.

## Épica: Configuración

### HU-05 — Datos e imagen de la barbería (3 pts) ✅
> **Hecha (Sprint 1).** Pantalla `/panel/configuracion` (solo dueño). Imágenes achicadas con GD a WebP (D-18). Se ven en el sitio cuando exista (HU-20).

**Como** dueño **quiero** cargar los datos, logo, portada y color de mi barbería **para** que mi sitio se vea con mi marca.

- **Dado** que soy dueño, **cuando** guardo nombre, dirección, WhatsApp, redes, descripción y horario informativo, **entonces** se ven en mi sitio público.
- **Dado** que subo logo o portada, **cuando** la imagen es JPG/PNG/WebP de hasta 2 MB, **entonces** se guarda; si no, veo un error claro.
- **Dado** que elijo un color principal, **cuando** veo mi sitio, **entonces** botones y detalles usan ese color.

### HU-06 — Reglas de reserva (1 pt) ✅
> **Hecha (Sprint 1).** Pantalla `/panel/configuracion/reglas` (solo dueño): anticipación mínima, días máximos, límite para cancelar, turnos por WhatsApp e intervalo de turnos, con opciones fijas (D-27). Que la reserva y la cancelación las respeten se prueba en HU-11, HU-13 y HU-14.

**Como** dueño **quiero** definir anticipación mínima, máxima y límite para cancelar **para** que los turnos se adapten a cómo trabajo.

- **Dado** valores por defecto (1 h, 30 días, 2 h, 2 turnos por WhatsApp), **cuando** los cambio y guardo, **entonces** la reserva y la cancelación respetan los nuevos valores.
- Validación: valores dentro de rangos razonables (ej. anticipación máx. 1–90 días).

### HU-07 — Servicios (2 pts) ✅
> **Hecha (Sprint 1).** `/panel/servicios` (solo dueño): crear, editar, desactivar y ordenar con flechas; sin borrar; precio en pesos enteros (D-28). "Aparece en mi sitio y en la reserva" se completa con HU-12/HU-20; el precio del turno viejo se congela en el turno (D-17, HU-12).

**Como** dueño **quiero** cargar mis servicios con duración y precio **para** que el cliente sepa qué reserva y cuánto tarda.

- **Dado** que soy dueño, **cuando** creo un servicio con nombre, duración (15–240 min) y precio, **entonces** aparece en mi sitio y en la reserva.
- **Dado** un servicio desactivado, **cuando** un cliente reserva, **entonces** no lo ve; los turnos ya tomados se mantienen.
- **Dado** que cambio el precio, **cuando** miro un turno viejo, **entonces** conserva el precio que tenía.

### HU-08 — Barberos (3 pts) ✅
> **Hecha (Sprint 1).** `/panel/barberos` (solo dueño): alta con foto, presentación y servicios; email opcional que crea el usuario `barber` con invitación (D-25); "Yo también atiendo" para el dueño; desactivar sin borrar (bloquea el login del barbero, no el del dueño); orden con flechas (D-29). "Aparece en el sitio" se completa con HU-20 y "no aparece al reservar" con HU-11/12.
> **Pendiente (versión futura):** cambiar el email de un barbero que ya tiene usuario. Hoy se muestra de solo lectura; se puede reenviar la invitación.

**Como** dueño **quiero** cargar a mis barberos con foto y los servicios que hacen **para** que el cliente elija con quién atenderse.

- **Dado** que soy dueño, **cuando** creo un barbero con nombre, foto y servicios, **entonces** aparece en el sitio y solo se ofrece para esos servicios.
- **Dado** que le cargo un email, **cuando** guardo, **entonces** se le crea un usuario `barber` y recibe el email para definir contraseña.
- **Dado** que yo también corto, **cuando** me agrego como barbero, **entonces** mi usuario dueño queda vinculado a ese barbero.
- **Dado** un barbero desactivado, **cuando** un cliente reserva, **entonces** no aparece.

## Épica: Agenda

### HU-09 — Horario semanal del barbero (3 pts) ✅
> **Hecha (Sprint 1).** `/panel/barberos/{barbero}/horario` (solo dueño): por día "Atiende", hasta 4 horarios (el hueco es el descanso), "Copiar a lunes a viernes" y "Copiar a todos los días". Valida formato, minutos de a 5, inicio antes del fin y que no se pisen. El barbero ve el suyo en "Mi horario" (solo lectura). Que no se ofrezcan turnos fuera del horario se completa con el cálculo de disponibilidad (HU-11/12) (D-30).

**Como** dueño **quiero** definir los días y horarios de cada barbero, con descansos y francos, **para** que solo se ofrezcan turnos cuando realmente trabaja.

- **Dado** un barbero, **cuando** cargo para el lunes los tramos 09:00–13:00 y 14:00–20:00, **entonces** no se ofrecen turnos entre 13 y 14.
- **Dado** un día sin tramos, **cuando** un cliente mira ese día, **entonces** el barbero no tiene horarios (franco).
- **Dado** tramos que se superponen o con fin antes del inicio, **cuando** guardo, **entonces** veo un error.
- Botón "copiar a todos los días" para cargarlo rápido desde el celular.

### HU-10 — Bloqueos de agenda (2 pts) ✅
> **Hecha (Sprint 1).** `/panel/bloqueos`: de un barbero o de toda la barbería, de día completo o por horas (puede abarcar varios días), con motivo opcional. Lista con los próximos primero y los pasados ocultos ("Ver pasados"). El dueño gestiona todos; el barbero carga y borra solo los suyos y ve los de toda la barbería. Sin edición: se borra y se vuelve a cargar (D-31). **Queda para después:** que no se ofrezcan horarios bloqueados (HU-11) y el aviso con los turnos reales del período (`FindAffectedAppointments`, HU-12; la pantalla del aviso ya está).

**Como** dueño o barbero **quiero** bloquear días u horas **para** cubrir vacaciones, feriados o imprevistos.

- **Dado** un bloqueo de un barbero del 10 al 20/1, **cuando** un cliente mira esas fechas, **entonces** ese barbero no tiene horarios.
- **Dado** un bloqueo de toda la barbería (feriado), **cuando** un cliente mira ese día, **entonces** ningún barbero tiene horarios.
- **Dado** que ya hay turnos en el período que bloqueo, **cuando** guardo, **entonces** veo el aviso "Hay N turnos en ese período" con la lista para avisarles (no se cancelan solos).
- Un barbero solo puede bloquear su propia agenda.

## Épica: Reserva

### HU-11 — Cálculo de horarios disponibles (5 pts)
**Como** cliente **quiero** ver solo horarios realmente libres **para** no reservar algo que después no existe.

- **Dado** un barbero con horario, bloqueos y turnos, **cuando** pido los horarios de un día para un servicio, **entonces** obtengo los inicios cada 15 min donde el servicio entra completo sin superponerse (ver ejemplo en MODELO_DATOS §4).
- **Dado** la anticipación mínima de 1 h, **cuando** miro hoy, **entonces** no veo horarios que empiecen antes de dentro de 1 h.
- **Dado** la anticipación máxima de 30 días, **cuando** miro más adelante, **entonces** no hay horarios.
- **Dado** "cualquier barbero", **cuando** pido horarios, **entonces** veo la unión de los horarios de los barberos que hacen ese servicio.
- **Dado** un turno cancelado, **cuando** calculo, **entonces** ese horario vuelve a estar libre.
- `AvailabilityService` con tests unitarios de cada caso.

### HU-12 — Reserva pública en 4 pasos (8 pts)
**Como** cliente **quiero** reservar desde el celular en menos de un minuto y sin crear cuenta **para** no tener que escribir ni llamar.

- **Dado** que entro a `/{slug}/reservar`, **cuando** recorro servicio → barbero (o "cualquiera") → día y horario → datos, **entonces** puedo volver atrás en cualquier paso sin perder lo elegido.
- **Dado** el paso de datos, **cuando** completo nombre y WhatsApp (email opcional) y acepto el uso de mis datos, **entonces** el turno se confirma.
- **Dado** que confirmé, **cuando** veo la pantalla final, **entonces** veo el resumen, el link para cancelar y el botón "Guardar en mi WhatsApp".
- **Dado** "cualquier barbero", **cuando** confirmo, **entonces** se asigna el barbero libre con menos turnos ese día.
- **Dado** WhatsApp con formato inválido, **cuando** confirmo, **entonces** veo un error en español.
- Livewire, botones grandes, colores de la barbería.

### HU-13 — Sin doble reserva + anti-abuso (5 pts)
**Como** dueño **quiero** que nunca se pisen dos turnos ni me llenen la agenda de turnos falsos **para** confiar en el sistema.

- **Dado** un horario libre, **cuando** dos clientes confirman casi al mismo tiempo, **entonces** solo uno lo logra y el otro ve "Ese horario se acaba de ocupar, elegí otro".
- **Dado** un turno 10:00–10:30, **cuando** alguien intenta 10:15 (se superpone), **entonces** falla; **cuando** intenta 10:30, **entonces** funciona.
- **Dado** un WhatsApp con 2 turnos futuros, **cuando** intenta un tercero, **entonces** ve "Ya tenés 2 turnos reservados".
- **Dado** el formulario, **cuando** se envían muchas reservas desde la misma IP o se completa el honeypot, **entonces** se rechazan.
- Action `CreateAppointment` con transacción + `lockForUpdate` sobre el barbero (MODELO_DATOS §5). Tests obligatorios.

## Épica: Notificaciones

### HU-14 — Confirmación por email + cancelar (5 pts)
**Como** cliente **quiero** recibir la confirmación y poder cancelar con un link **para** no tener que llamar si no puedo ir.

- **Dado** que dejé email, **cuando** confirmo, **entonces** recibo un mail con barbería, servicio, barbero, día, hora, dirección y link para cancelar.
- **Dado** el link firmado, **cuando** cancelo antes del límite (ej. 2 h), **entonces** el turno pasa a `cancelled` y el horario se libera.
- **Dado** que faltan menos de 2 h, **cuando** abro el link, **entonces** veo "Ya no se puede cancelar online" y un botón de WhatsApp a la barbería.
- **Dado** un link alterado o vencido, **cuando** lo abro, **entonces** veo un error (403).
- Los mails salen por cola `database` (cron).

### HU-15 — Aviso a la barbería (2 pts)
**Como** dueño o barbero **quiero** enterarme cuando entra o se cancela un turno **para** no tener que estar mirando el panel.

- **Dado** un turno online nuevo, **cuando** se confirma, **entonces** el dueño y el barbero asignado (si tiene usuario) reciben un email.
- **Dado** que un cliente cancela, **cuando** se procesa, **entonces** reciben un email de cancelación.
- Turnos cargados a mano no generan aviso.

### HU-19 — Recordatorio automático (3 pts)
**Como** dueño **quiero** que se recuerde el turno al cliente un día antes **para** tener menos ausencias.

- **Dado** un turno `booked` con email que empieza en ~24 h, **cuando** corre el scheduler, **entonces** se envía el recordatorio con link para cancelar y se guarda `reminder_sent_at`.
- **Dado** un turno con recordatorio ya enviado o cancelado, **cuando** corre el scheduler, **entonces** no se envía nada.
- **Dado** un turno reservado con menos de 24 h de anticipación, **cuando** corre el scheduler, **entonces** no se manda recordatorio (ya tiene la confirmación).

## Épica: Panel

### HU-16 — Agenda del día y de la semana (5 pts)
**Como** dueño o barbero **quiero** ver la agenda desde el celular **para** saber quién viene entre corte y corte.

- **Dado** que soy dueño, **cuando** abro la agenda, **entonces** veo los turnos de hoy de todos los barberos, con filtro por barbero.
- **Dado** que soy barbero, **cuando** abro la agenda, **entonces** veo solo mis turnos.
- **Dado** la vista semana, **cuando** la abro, **entonces** veo los turnos por día y puedo ir a semanas anteriores o siguientes.
- **Dado** que entra un turno nuevo, **cuando** tengo la agenda abierta, **entonces** aparece en menos de 1 minuto (`wire:poll`).
- Cada turno muestra hora, cliente, servicio, barbero y estado.

### HU-17 — Carga manual de turnos (3 pts)
**Como** dueño o barbero **quiero** cargar turnos de clientes que llaman o pasan **para** tener toda la agenda en un solo lugar.

- **Dado** el panel, **cuando** cargo servicio, barbero, horario libre y nombre + WhatsApp del cliente, **entonces** se crea el turno con `source = manual`.
- **Dado** un horario ocupado, **cuando** intento cargarlo, **entonces** falla igual que en la reserva online (misma Action).
- Las reglas de anticipación no aplican a la carga manual (puede cargar un turno para dentro de 10 min).

### HU-18 — Estado del turno + botón WhatsApp (2 pts)
**Como** barbero **quiero** marcar si el cliente vino o no, y escribirle por WhatsApp **para** llevar control y avisarle cambios.

- **Dado** un turno, **cuando** lo marco como `completed`, `no_show` o lo cancelo, **entonces** cambia el estado (cancelar libera el horario).
- **Dado** un turno, **cuando** toco "WhatsApp", **entonces** se abre `wa.me` con un mensaje prellenado ("Hola Juan, te recordamos tu turno…").

## Épica: Sitio

### HU-20 — Mini sitio público (5 pts)
**Como** dueño **quiero** una página propia con mis servicios, barberos y ubicación **para** compartirla en Instagram, WhatsApp y Google.

- **Dado** `/{slug}`, **cuando** lo abro en el celular, **entonces** veo logo, portada, descripción, servicios con precio y duración, barberos con foto, horarios, dirección con link a Google Maps, redes y botón "Reservar turno".
- **Dado** que comparto el link por WhatsApp, **cuando** se genera la vista previa, **entonces** muestra nombre y logo (Open Graph).
- **Dado** un slug inexistente, **cuando** lo abro, **entonces** veo 404.
- **Dado** el panel, **cuando** voy a "Mi link", **entonces** veo y copio `/{slug}` y `/{slug}/reservar`.

### HU-21 — Privacidad y consentimiento (1 pt)
**Como** cliente **quiero** saber para qué se usan mis datos **para** reservar con confianza.

- **Dado** el último paso de la reserva, **cuando** confirmo, **entonces** tengo que aceptar "La barbería usará tus datos solo para gestionar tu turno" (con link a la página de privacidad).
- Página `/privacidad` simple, en español.

## Épica: Venta y producción

### HU-22 — Seeder "Barbería Demo" (3 pts)
**Como** superadmin **quiero** una barbería demo completa y prolija **para** mostrarla en ventas y sacar capturas.

- **Dado** `php artisan db:seed --class=DemoSeeder`, **cuando** corre, **entonces** crea "Barbería Demo" con logo, portada, 3 barberos con foto, 6 servicios, horarios, un feriado y ~40 turnos realistas en las próximas 2 semanas.
- Usuarios demo: `dueno@demo.test` y `barbero@demo.test` (clave documentada en MARKETING.md, solo para la demo).
- Se puede correr de nuevo sin duplicar.

### HU-23 — Deploy en Hostinger (3 pts)
**Como** desarrolladora **quiero** un proceso de deploy documentado **para** poner en producción la barbería piloto sin sorpresas.

- **Dado** `docs/DEPLOY.md`, **cuando** sigo los pasos, **entonces** la app queda online con SSL, `APP_DEBUG=false`, migraciones aplicadas y cache de config/rutas/vistas.
- **Dado** el cron de hPanel cada minuto, **cuando** hay mails en cola, **entonces** se envían (`schedule:run` → `queue:work --stop-when-empty`).
- **Dado** el mail SMTP del hosting, **cuando** se reserva un turno, **entonces** llega la confirmación (probado en producción).

---

## v1.1 (después de la piloto)
- Widget embebible (`<iframe>`).
- Reprogramar turno desde el link.
- Theming completo del sitio.

## v2
Pagos y señas, fidelización, estadísticas avanzadas, lista de espera, app nativa, API de WhatsApp.
