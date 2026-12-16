# Revisión del MVP (Sprint 0)

> Revisión del MVP de `CLAUDE.md` para una **primera versión vendible** a una barbería piloto.
> Al aprobarse, la sección "MVP" de `CLAUDE.md` se reemplaza por la versión ajustada (punto 4).

## 1. Veredicto

El MVP está bien enfocado: resuelve el problema central (reservar solo, sin dobles turnos) y deja afuera lo caro (pagos, WhatsApp API, app). Pero **le faltan 6 piezas esenciales** que no están escritas y que igual vamos a tener que construir, y **3 cosas se pueden postergar** para llegar antes a la piloto.

## 2. Lo que FALTA (esencial)

| # | Falta | Por qué es esencial | Esfuerzo |
|---|---|---|---|
| F1 | **Login y roles** (dueño, barbero, superadmin) + recuperar contraseña | Está implícito pero no figura. Sin esto no hay panel. Barbero solo ve su agenda (Policy). | Bajo (Breeze o auth propio, a decidir en paso 6) |
| F2 | **Panel superadmin mínimo**: alta de barbería + usuario dueño, activar/suspender | Es cómo vendemos y cobramos el abono. Barbería suspendida → el sitio muestra "no disponible" y no acepta reservas. | Bajo |
| F3 | **Aviso a la barbería cuando entra o se cancela un turno** | Hoy solo se notifica al cliente. Si el dueño no se entera, sigue mirando WhatsApp. Propuesta: email al dueño/barbero + agenda que se refresca sola (`wire:poll` cada 60 s). | Bajo |
| F4 | **Qué pasa si el cliente no deja email** | El email es opcional, pero confirmación, recordatorio y link de cancelar dependen del email. Propuesta: (a) la pantalla final muestra el link de cancelar y un botón "Guardar en WhatsApp" que se manda el resumen a sí mismo; (b) el botón WhatsApp del panel cubre el recordatorio manual. | Bajo |
| F5 | **Protección anti-abuso** además del rate limit | Sin cuenta, alguien puede llenar la agenda de turnos falsos. Propuesta: máximo N turnos futuros por número de WhatsApp (ej. 2) + honeypot en el formulario (gratis, sin captcha). | Bajo |
| F6 | **Texto legal mínimo** | Guardamos nombre, teléfono y email de terceros (Ley 25.326 de datos personales). Basta un checkbox/leyenda "Acepto que la barbería use mis datos para gestionar el turno" + página de privacidad simple. | Muy bajo |

**Recomendado pero no bloqueante:** meta tags Open Graph en `/{slug}` (logo + nombre) para que el link se vea lindo al compartirlo por WhatsApp/Instagram. Es casi gratis y suma mucho en la venta.

## 3. Lo que SOBRA (postergar a v1.1 / v2)

| # | Sobra | Por qué postergarlo | Alternativa en el MVP |
|---|---|---|---|
| S1 | **Widget embebible (`<iframe>`)** | Pocas barberías chicas tienen web propia. Suma trabajo de seguridad (cabeceras `X-Frame-Options`/CSP por ruta) y pruebas en sitios ajenos. | El link directo `/{slug}/reservar` cubre el 95% de los casos (bio de Instagram, WhatsApp, Google). |
| S2 | **Reprogramar** desde el link | Es una segunda reserva con reglas extra (límites, liberar el turno viejo en la misma transacción). | "Cancelar" + botón "Reservar otro turno" que lleva al flujo normal. |
| S3 | **Colores personalizados completos** | Theming entero lleva tiempo de diseño y pruebas. | Un solo **color principal** + logo + foto de portada. Alcanza para que se vea "de la barbería". |

**Simplificación (no se saca, se aclara):** el "horario general de la barbería" del punto 1 es **solo informativo** (se muestra en el mini sitio). La disponibilidad real sale **únicamente del horario de cada barbero**. Así evitamos dos fuentes de verdad.

**Estados del turno:** se mantienen los 4. `completed` y `no_show` los marca el barbero a mano (no hace falta automatizarlo en el MVP).

## 4. MVP ajustado (propuesta para reemplazar en CLAUDE.md)

1. **Acceso**: login, recuperar contraseña, roles dueño / barbero / superadmin. *(nuevo)*
2. **Superadmin**: alta de barbería + dueño, activar/suspender. *(nuevo)*
3. Configuración de la barbería: datos, logo, portada, **color principal**, horario informativo, reglas (anticipación mín/máx, límite de cancelación).
4. Servicios: nombre, duración, precio, activo.
5. Barberos: foto, servicios que realiza, horario semanal, descansos, francos.
6. Bloqueos de agenda: vacaciones, feriados, imprevistos.
7. Reserva pública en máximo 4 pasos + consentimiento de datos + anti-abuso (rate limit, honeypot, máx. turnos por WhatsApp).
8. Email de confirmación al cliente + **link firmado para cancelar** + **aviso a la barbería** de turnos nuevos y cancelados.
9. Recordatorio automático por email (24 h antes) + botón WhatsApp en el panel.
10. Panel de agenda (día y semana, por barbero, con refresco automático) + carga manual de turnos + cambio de estado.
11. Mini sitio público `/{slug}` + link directo `/{slug}/reservar` + Open Graph.
12. Seeder "Barbería Demo" completa.

**Pasa a v1.1:** widget `<iframe>`, reprogramar, theming completo.

## 5. Para decidir (Paola)

1. ¿Aprobás pasar **widget** y **reprogramar** a v1.1?
2. ¿El **email** del cliente sigue opcional (con la solución F4) o lo hacemos obligatorio? *Recomiendo opcional*: en Argentina mucha gente no deja mail para un corte, y pedirlo baja la conversión.
3. ¿Límite de turnos futuros por WhatsApp: 2 te parece bien?
