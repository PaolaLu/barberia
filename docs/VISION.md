# VISIÓN — Barbería (nombre comercial a definir)

> Sistema de turnos online para barberías, con mini sitio web propio por barbería.
> Se vende como servicio con abono mensual. Sin pagos online en esta versión.

## 1. El problema

Hoy la mayoría de las barberías chicas y medianas dan turnos por **WhatsApp, teléfono o cuaderno**. Eso genera:

- **Tiempo perdido**: el dueño o el barbero contesta mensajes entre corte y corte ("¿tenés lugar mañana a las 6?").
- **Turnos perdidos fuera de horario**: el cliente escribe a las 23 h, nadie responde y reserva en otra barbería.
- **Errores y dobles reservas**: dos clientes anotados a la misma hora, o un turno que "se olvidó" anotar.
- **Ausencias sin aviso**: el cliente no se acuerda del turno y el hueco queda vacío.
- **Poca presencia online**: muchas barberías solo tienen Instagram; no tienen una página con servicios, precios, horarios y ubicación.
- **Sin datos**: no saben cuántos turnos dan por semana, qué barbero trabaja más ni qué servicio se pide más.

## 2. Usuarios

| Rol | Quién es | Qué necesita |
|---|---|---|
| **Dueño/a de barbería** (admin de la barbería) | Quien contrata el abono. Muchas veces también corta. | Configurar su barbería (servicios, precios, horarios, barberos), ver la agenda de todos, tener un sitio lindo para compartir, dejar de contestar WhatsApp. |
| **Barbero/a** | Empleado o socio que atiende. | Ver *su* agenda del día desde el celular, bloquear horarios (franco, almuerzo), saber quién viene y a qué. |
| **Cliente final** | La persona que se corta el pelo. No se registra. | Reservar en 1 minuto desde el celular, elegir barbero y horario, recibir confirmación y poder cancelar sin llamar. |
| **Superadmin** (nosotras) | Quien vende y opera el producto. | Dar de alta barberías, activar/suspender por falta de pago del abono, ver el estado general, armar la demo. |

## 3. Propuesta de valor

**"Tu barbería recibe turnos sola, las 24 horas, y vos te dedicás a cortar."**

- El cliente reserva solo, desde un link (Instagram, WhatsApp, Google Maps, QR en el local).
- La barbería tiene su **mini sitio propio** con servicios, precios, barberos, horarios y ubicación.
- La agenda **nunca se pisa**: el sistema solo ofrece horarios realmente libres.
- Cada barbero ve su agenda del día en el celular.
- Confirmación y recordatorio por mail, con link para cancelar sin llamar.
- Precio fijo mensual, sin comisión por turno y sin instalar nada.

## 4. Diferencial frente a dar turnos por WhatsApp

| | WhatsApp / cuaderno | Barbería (nuestro sistema) |
|---|---|---|
| Disponibilidad | Solo cuando alguien contesta | 24/7, el cliente reserva solo |
| Tiempo del dueño | Minutos por cada turno | Cero: el turno entra solo |
| Dobles reservas | Frecuentes | Imposibles (validado por el sistema) |
| Horarios libres | El cliente tiene que preguntar | Los ve en pantalla al instante |
| Cancelaciones | Mensaje (o no avisa) | Link de cancelación en el mail; el hueco se libera solo |
| Recordatorios | Manual o ninguno | Automáticos |
| Imagen | Chat informal | Sitio propio, profesional, con su marca |
| Datos | Ninguno | Turnos por día, por barbero y por servicio |

**WhatsApp no desaparece**: el link de reserva se comparte *por* WhatsApp e Instagram. No competimos con el canal, le sacamos el trabajo manual.

## 5. Qué NO es (en esta versión)

- No cobra online (sin señas ni pagos con tarjeta).
- No es un marketplace de barberías: cada barbería tiene su propio sitio y sus clientes.
- No es app nativa: es web mobile-first (se puede "agregar a inicio" en el celular).
- No envía WhatsApp automáticos (APIs pagas): notificaciones por mail.

## 6. Ideas de nombre comercial

1. **TurnoListo** — directo, dice qué hace, fácil de recordar y de decir en voz alta. ("¿Reservaste en TurnoListo?")
2. **Navaja** — corto, de barbería, con identidad fuerte para redes. Ej: "Navaja — turnos para barberías".
3. **ElSillón** — cercano y rioplatense, evoca el lugar del corte. Ej: "Reservá tu sillón".

> Antes de elegir: chequear disponibilidad de dominio (.com / .com.ar) y usuario de Instagram.

## 7. Métrica de éxito del MVP

- 1 barbería piloto usándolo en producción durante 4 semanas.
- Al menos el **50% de los turnos** de la piloto entran por el sistema (no por WhatsApp).
- El dueño dice que lo pagaría (y cuánto).
