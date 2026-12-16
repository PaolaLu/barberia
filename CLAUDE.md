# Barbería — Sistema de turnos online para barberías

Contexto del proyecto para Claude Code. Las reglas generales están en `REGLAS_BASE.md` (global en `~/.claude/CLAUDE.md`). Si algo de acá contradice las reglas base, manda este archivo.

## Qué es
Sistema web para que las barberías reciban turnos online las 24 hs, organicen la agenda de cada barbero y tengan su mini sitio web propio con botón de reserva. Es un producto para vender a muchas barberías (abono mensual).

## Usuarios
- Dueño/a de la barbería (admin): configura la barbería, servicios, barberos y horarios; ve todo.
- Barbero: ve y gestiona su propia agenda.
- Cliente final: reserva desde el celular, sin registrarse (nombre + WhatsApp + email opcional).
- Yo (superadmin): doy de alta barberías y las activo o desactivo.

## Decisiones de arquitectura (confirmar en Sprint 0)
- Multi-barbería en una sola instalación: columna `barbershop_id` en las tablas + global scope. Sin paquetes de tenancy.
- URL pública por slug: `midominio.com/{slug}` (ej. `/barberia-el-tano`).
- Sin pagos online en esta versión (nada de Mercado Pago).
- Notificaciones gratuitas: email por SMTP del hosting + botón de WhatsApp (`wa.me`) con mensaje prellenado. Sin APIs pagas.
- Frontend: Blade + Livewire + Alpine + Tailwind.
- Recordatorios por cola `database` + scheduler por cron.

## Integración con sitio web
1. Mini sitio público por barbería (`/{slug}`): logo, portada, servicios con precio y duración, barberos con foto, horarios, dirección (link a Google Maps), redes y botón "Reservar turno".
2. Link directo de reserva (`/{slug}/reservar`) para la bio de Instagram, WhatsApp y Google.
3. (v1.1) Widget embebible (`<iframe>`) para barberías que ya tienen web propia, con el código para copiar desde el panel.

## MVP (ajustado en Sprint 0, ver docs/REVISION_MVP.md)
1. Acceso: login, recuperar contraseña, roles dueño / barbero / superadmin.
2. Superadmin: alta de barbería + dueño, activar/suspender (suspendida = sitio "no disponible", sin reservas).
3. Configuración de la barbería: datos, logo, portada, color principal, horario informativo, reglas (anticipación mín/máx, límite de cancelación).
4. Servicios (nombre, duración, precio, activo).
5. Barberos (foto, servicios que realiza, horario semanal, descansos, francos).
6. Bloqueos de agenda (vacaciones, feriados, imprevistos).
7. Reserva pública en máximo 4 pasos: servicio → barbero (o "cualquiera") → día y horario → datos y confirmación. Con consentimiento de datos y anti-abuso (rate limit, honeypot, máx. 2 turnos futuros por WhatsApp).
8. Email de confirmación al cliente + link firmado para cancelar + aviso a la barbería de turnos nuevos y cancelados. Email del cliente opcional: sin email, la pantalla final muestra el link de cancelar y un botón para guardarse el resumen por WhatsApp.
9. Recordatorio automático por email (24 h antes) + botón WhatsApp en el panel para avisar manualmente.
10. Panel de agenda del día y de la semana, por barbero (refresco con `wire:poll`); carga manual de turnos; cambio de estado.
11. Estados del turno: `booked`, `cancelled`, `completed`, `no_show` (`completed` y `no_show` se marcan a mano).
12. Mini sitio público `/{slug}` + link directo `/{slug}/reservar` + meta tags Open Graph.
13. Página de privacidad simple.
14. Seeder de demo: "Barbería Demo" completa.

## Fuera del MVP
- v1.1: widget embebible (`<iframe>`), reprogramar turno, theming completo.
- v2: pagos y señas, fidelización o puntos, estadísticas avanzadas, lista de espera, app nativa, API de WhatsApp.

## Reglas de negocio críticas
- Nunca dos turnos superpuestos para el mismo barbero. Validar del lado del servidor dentro de una transacción con `lockForUpdate` al confirmar. Hay que tener test de esto.
- Horarios disponibles = horario del barbero − descansos − bloqueos − turnos existentes, según la duración del servicio.
- Anticipación mínima (ej. 1 h) y máxima (ej. 30 días), configurables por barbería.
- Límite para cancelar (ej. hasta 2 h antes), configurable.
- Rate limiting + honeypot en el formulario de reserva; máximo 2 turnos futuros por número de WhatsApp (configurable).
- Una barbería nunca ve datos de otra (test obligatorio).

## UX
- Mobile-first; botones grandes; muy pocos textos.
- El cliente no crea cuenta ni contraseña.
- Colores y logo de cada barbería en su mini sitio.
- Panel pensado para usarse desde el celular entre corte y corte.

## Marketing
Al cerrar cada sprint, actualizar `docs/MARKETING.md`. Al final del proyecto se usa para generar video e imágenes de venta.

## Estado actual
- Sprint: 1
- Historia en curso: —
- Último hecho: HU-10 bloqueos ✅ (tabla `time_offs`; `/panel/bloqueos` para dueño y barbero: de un barbero o de toda la barbería, día completo o por horas, varios días, motivo opcional; próximos primero y pasados ocultos; el barbero gestiona solo los suyos; aviso de turnos preparado en `FindAffectedAppointments` para HU-12; 128 tests). Ver D-31. Antes: HU-09 horario (D-30), HU-08 barberos (D-29), HU-07 servicios (D-28), HU-06 reglas (D-27), HU-05 datos e imagen (D-18, D-26), HU-03 alta (D-25), HU-04 en parte, HU-02 login (D-20), HU-01 multi-barbería (D-24).
- Datos locales: `php artisan db:seed` corre `DevSeeder` (solo con `APP_ENV=local`): superadmin@, dueno@, barbero@ y suspendido@barberia.test, todos con contraseña `password`; Barbería El Tano con datos completos, reglas por defecto, 6 servicios (uno inactivo), 3 barberos con foto, horario semanal y bloqueos de ejemplo relativos a hoy (Lucas = barbero@, Marcelo = el dueño que también atiende, Nico sin usuario) y logo/portada dibujados con GD. Requiere `php artisan storage:link` una vez. Los emails van a `storage/logs` (`MAIL_MAILER=log`).
- Próximo paso: HU-11 cálculo de horarios disponibles.
- Nota local: correr Pint y tests con el PHP 8.3 de Laragon (`php` del PATH apunta al 8.2 de XAMPP).
