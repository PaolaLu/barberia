# Plan de sprints — Barbería (hasta la piloto en producción)

> Sprints de 1 semana (lunes a viernes). Historias de `docs/BACKLOG.md`.
> **Supuesto de capacidad:** 1 punto ≈ medio día → **~10 pts por semana a tiempo completo**.
> Semanas con feriados (Navidad, Año Nuevo, Carnaval) se planifican con ~6 pts.
> **Revisar la velocidad real al cerrar el Sprint 3** y reajustar las fechas.

## Resumen

| Sprint | Fechas | Objetivo | Historias | Pts |
|---|---|---|---|---|
| 0 | 14–18 dic | Definición + proyecto base | Docs + setup | — |
| 1 | 21–24 dic 🎄 | Base segura multi-barbería | HU-01, HU-02 | 6 |
| 2 | 28 dic–1 ene 🥂 | Superadmin + primer deploy | HU-03, HU-04, HU-23a | 6 |
| 3 | 4–8 ene | La barbería se configura sola | HU-05, HU-06, HU-07, HU-08 | 9 |
| 4 | 11–15 ene | Agenda y horarios libres | HU-09, HU-10, HU-11 | 10 |
| 5 | 18–22 ene | El cliente reserva | HU-12, HU-21 | 9 |
| 6 | 25–29 ene | Reserva confiable + mails | HU-13, HU-14 | 10 |
| 7 | 1–5 feb | Panel para el día a día | HU-15, HU-16, HU-17 | 10 |
| 8 | 8–12 feb 🎭 | Menos ausencias | HU-18, HU-19 | 5 |
| 9 | 15–19 feb | Sitio público + demo de venta | HU-20, HU-22 | 8 |
| 10 | 22–26 feb | **Piloto en producción** | HU-23b + alta piloto | 2 + buffer |
| 11 | 1–5 mar | Piloto en uso | Ajustes y feedback | buffer |

**Hitos**
- 🟢 **1 ene** — la app ya corre en Hostinger (vacía, pero desplegada). Se elimina el riesgo de hosting temprano.
- 🟢 **22 ene** — se puede reservar de punta a punta (sin mails). Buen momento para **mostrársela al dueño de la piloto**.
- 🟢 **19 feb** — **demo vendible** completa ("Barbería Demo").
- 🚀 **26 feb** — **barbería piloto en producción**.
- 📊 **fin de marzo** — 4 semanas de piloto → métrica de éxito (VISION §7).

---

## Sprint 0 — Definición y proyecto base (14–18 dic)
**Objetivo:** dejar todo listo para empezar a construir sin dudas.
- Docs: VISION ✅, revisión MVP ✅, MODELO_DATOS ✅, BACKLOG ✅, PLAN_SPRINTS, DECISIONES.
- Proyecto Laravel 13 + PHP 8.3 en Laragon, repo privado, rama `main`, Pint y PHPUnit andando.
- Tailwind + Vite + Livewire + Alpine instalados (consultando cada paquete).
- `CLAUDE.md` en la raíz del repo con el estado actual.
- **Fuera del código:** conseguir la **barbería piloto** (charla corta, ver si acepta probarlo gratis 1–2 meses).

## Sprint 1 — Base segura multi-barbería (21–24 dic, semana corta)
**Objetivo:** que dos barberías puedan convivir sin verse y que cada uno entre con su rol.
- HU-01 Base multi-barbería y aislamiento (3)
- HU-02 Login, roles y recuperar contraseña (3)
- **Demo de cierre:** test de aislamiento en verde; login de dueño y de barbero ven cosas distintas.

## Sprint 2 — Superadmin + primer deploy (28 dic–1 ene, semana corta)
**Objetivo:** poder dar de alta clientes y comprobar que el hosting funciona.
- HU-03 Alta de barbería (3)
- HU-04 Suspender / reactivar (2)
- HU-23a **Deploy esqueleto** a un subdominio de prueba (1): PHP 8.3 activado por SSH, `.env`, migraciones, cron de `schedule:run`, SMTP de prueba. Primera versión de `docs/DEPLOY.md`.
- **Demo de cierre:** crear una barbería desde el panel superadmin **en Hostinger**.

## Sprint 3 — La barbería se configura sola (4–8 ene)
**Objetivo:** el dueño carga todo lo suyo sin ayuda.
- HU-05 Datos e imagen (3) · HU-06 Reglas de reserva (1) · HU-07 Servicios (2) · HU-08 Barberos (3)
- **Demo de cierre:** desde el celular, cargar una barbería con 2 barberos y 4 servicios.
- 📏 **Revisar velocidad** de los sprints 1–3 y reajustar el plan.

## Sprint 4 — Agenda y horarios libres (11–15 ene)
**Objetivo:** el sistema sabe exactamente qué horarios están libres.
- HU-09 Horario semanal (3) · HU-10 Bloqueos (2) · HU-11 Cálculo de disponibilidad (5)
- **Demo de cierre:** tests del `AvailabilityService` en verde con el ejemplo de MODELO_DATOS §4.
- ⚠️ Sprint con la lógica más delicada: no agregar nada más.

## Sprint 5 — El cliente reserva (18–22 ene)
**Objetivo:** reservar de punta a punta desde el celular.
- HU-12 Reserva pública en 4 pasos (8) · HU-21 Privacidad y consentimiento (1)
- **Demo de cierre:** reservar un turno real en el celular en menos de 1 minuto. **Mostrárselo a la piloto** y anotar feedback.

## Sprint 6 — Reserva confiable + mails (25–29 ene)
**Objetivo:** que no se pisen turnos y que el cliente reciba su confirmación.
- HU-13 Sin doble reserva + anti-abuso (5) · HU-14 Confirmación por email + cancelar (5)
- **Demo de cierre:** dos reservas al mismo horario → solo una entra; mail con link de cancelar funcionando (Mailtrap).

## Sprint 7 — Panel para el día a día (1–5 feb)
**Objetivo:** el barbero maneja su día desde el celular.
- HU-15 Aviso a la barbería (2) · HU-16 Agenda día/semana (5) · HU-17 Carga manual (3)
- **Demo de cierre:** entra un turno online y aparece solo en la agenda abierta; cargar un turno de alguien que llamó.

## Sprint 8 — Menos ausencias (8–12 feb, Carnaval 8 y 9)
**Objetivo:** recordar los turnos y registrar quién vino.
- HU-18 Estado del turno + WhatsApp (2) · HU-19 Recordatorio automático (3)
- **Demo de cierre:** el recordatorio sale solo con el cron; marcar un `no_show`.

## Sprint 9 — Sitio público + demo de venta (15–19 feb)
**Objetivo:** tener algo lindo para mostrar y vender.
- HU-20 Mini sitio público (5) · HU-22 Seeder "Barbería Demo" (3)
- **Demo de cierre:** abrir `/barberia-demo` en el celular y compartir el link por WhatsApp (vista previa con logo).
- Primera versión completa de `docs/MARKETING.md` + capturas.

## Sprint 10 — Piloto en producción (22–26 feb)
**Objetivo:** la barbería piloto recibe turnos reales.
- HU-23b Deploy final (2): dominio definitivo, SSL, `APP_DEBUG=false`, caches, cron, SMTP real, backup de la base desde hPanel.
- Alta de la piloto: cargar sus datos **junto con el dueño** (sirve de capacitación de 30 min).
- Link en la bio de Instagram de la piloto + QR impreso en el local.
- Resto de la semana: **buffer** para lo que se haya atrasado.

## Sprint 11 — Piloto en uso (1–5 mar)
**Objetivo:** aprender de uso real.
- Bugs y ajustes chicos que pida la piloto.
- Medir: % de turnos que entran online vs. WhatsApp.
- Decidir qué entra en v1.1 (widget, reprogramar, theming) según lo que pida la piloto.

---

## Riesgos y cómo los cubrimos

| Riesgo | Mitigación |
|---|---|
| Hostinger no se comporta como en local (PHP 8.3, cron, SMTP) | Deploy esqueleto en el Sprint 2, no al final. |
| La disponibilidad o la doble reserva tienen bugs | Sprints 4 y 6 dedicados, con tests obligatorios. |
| Mails a spam (SMTP compartido) | Configurar SPF/DKIM del dominio en hPanel en el Sprint 2; probar con Gmail y Hotmail. |
| Feriados de fin de año bajan la capacidad | Sprints 1 y 2 planificados con 6 pts. |
| Dedicación menor a tiempo completo | Revisar velocidad en el Sprint 3; las fechas se corren pero el orden se mantiene. |
| No conseguir piloto a tiempo | Buscarla desde el Sprint 0 y mostrar avances en el Sprint 5. |
