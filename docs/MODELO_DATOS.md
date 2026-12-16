# Modelo de datos — Barbería

> Laravel 13 + PHP 8.3 + MySQL/MariaDB. Multi-barbería en una sola base: `barbershop_id` + global scope.
> Nombres de tablas y campos en inglés; textos al usuario en español.

## 1. Diagrama

```mermaid
erDiagram
    barbershops ||--o{ users : "tiene (dueño, barberos)"
    barbershops ||--o{ barbers : tiene
    barbershops ||--o{ services : ofrece
    barbershops ||--o{ customers : tiene
    barbershops ||--o{ appointments : tiene
    barbershops ||--o{ time_offs : "bloqueos generales"
    users |o--o| barbers : "login del barbero (opcional)"
    barbers }o--o{ services : "barber_service"
    barbers ||--o{ barber_schedules : "horario semanal"
    barbers ||--o{ time_offs : "bloqueos propios"
    barbers ||--o{ appointments : atiende
    services ||--o{ appointments : ""
    customers ||--o{ appointments : reserva
```

## 2. Tablas

Todas tienen `id` y `timestamps`. Las marcadas con 🔒 llevan `barbershop_id` + global scope.

### `barbershops`
| Campo | Tipo | Notas |
|---|---|---|
| name | string | "Barbería El Tano" |
| slug | string, **unique** | URL pública `/{slug}` |
| phone, whatsapp, email | string nullable | contacto público |
| address, city | string nullable | |
| maps_url, instagram_url, facebook_url | string nullable | |
| description | text nullable | texto del mini sitio |
| logo_path, cover_path | string nullable | archivos en `storage/app/public` |
| primary_color | string(7) | ej. `#C8102E` |
| opening_hours_text | json nullable | **solo informativo** para el sitio |
| min_advance_minutes | smallint, def. 60 | anticipación mínima |
| max_advance_days | smallint, def. 30 | anticipación máxima |
| cancel_limit_minutes | smallint, def. 120 | hasta cuándo puede cancelar el cliente |
| max_future_bookings_per_phone | tinyint, def. 2 | anti-abuso |
| slot_interval_minutes | tinyint, def. 15 | cada cuánto se ofrecen horarios |
| is_active | boolean, def. true | false = suspendida (sin reservas) |

### `users` (sin global scope)
| Campo | Tipo | Notas |
|---|---|---|
| barbershop_id | FK nullable | `null` solo para superadmin |
| name, email (unique), password, remember_token | | estándar Laravel |
| role | enum `superadmin`, `owner`, `barber` | autorización con Policies |
| is_active | boolean | |

> `users` no lleva global scope porque el login tiene que encontrar al usuario antes de saber su barbería. Se protege con Policies.

### `barbers` 🔒
| Campo | Tipo | Notas |
|---|---|---|
| user_id | FK nullable, unique | si el barbero entra al panel. El dueño que corta también tiene su fila acá. |
| name | string | |
| photo_path | string nullable | |
| bio | string nullable | |
| is_active | boolean | |
| sort_order | smallint | orden en el sitio |

### `services` 🔒
| Campo | Tipo | Notas |
|---|---|---|
| name | string | "Corte + barba" |
| description | string nullable | |
| duration_minutes | smallint | 15–240 |
| price | decimal(10,2) | pesos |
| is_active | boolean | |
| sort_order | smallint | |

### `barber_service` (pivot)
`barber_id`, `service_id` (PK compuesta). Se valida en el Form Request que ambos sean de la misma barbería.

### `barber_schedules` 🔒 (horario semanal)
| Campo | Tipo | Notas |
|---|---|---|
| barber_id | FK | |
| weekday | tinyint 1–7 | ISO: 1 = lunes |
| start_time, end_time | time | |

**Descansos y francos sin tablas extra:**
- **Varios tramos por día** = descanso en el medio. Ej: lunes 09:00–13:00 y 14:00–20:00 → almuerzo 13 a 14.
- **Día sin filas** = franco.

### `time_offs` 🔒 (bloqueos)
| Campo | Tipo | Notas |
|---|---|---|
| barber_id | FK **nullable** | `null` = bloquea a **toda la barbería** (feriado) |
| starts_at, ends_at | datetime | vacaciones de días o un imprevisto de 2 h |
| reason | string nullable | "Vacaciones", "Feriado 25/5" |

### `customers` 🔒
| Campo | Tipo | Notas |
|---|---|---|
| name | string | |
| whatsapp | string | normalizado (ej. `5491122334455`) |
| email | string nullable | |
| | **unique** (`barbershop_id`, `whatsapp`) | el mismo teléfono en otra barbería es otro cliente |

> Se crea o actualiza solo al reservar (sin cuenta ni contraseña). Sirve para el límite anti-abuso y para ver el historial del cliente.

### `appointments` 🔒
| Campo | Tipo | Notas |
|---|---|---|
| public_id | ulid, unique | se usa en URLs (no expone el id) |
| barber_id, service_id, customer_id | FK | |
| starts_at, ends_at | datetime | `ends_at` = inicio + duración |
| status | enum `booked`, `cancelled`, `completed`, `no_show` | |
| source | enum `online`, `manual` | manual = cargado desde el panel |
| duration_minutes, price | snapshot | si mañana cambia el precio, el turno guarda el que tenía |
| notes | string nullable | |
| cancelled_at | datetime nullable | |
| cancelled_by | enum `customer`, `shop` nullable | |
| reminder_sent_at | datetime nullable | evita mandar dos recordatorios |

**Índices:** (`barber_id`, `starts_at`), (`barbershop_id`, `starts_at`), (`customer_id`, `status`).

### Tablas estándar de Laravel
`password_reset_tokens`, `sessions`, `cache`, `jobs`, `job_batches`, `failed_jobs` (driver `database`).

## 3. Multi-barbería (aislamiento)

- Trait `BelongsToBarbershop` en los modelos 🔒:
  - **Global scope** `where barbershop_id = barbershop actual`.
  - Al crear, completa `barbershop_id` solo.
- ¿Cuál es la "barbería actual"?
  - **Panel**: la del usuario logueado (middleware).
  - **Sitio público**: la del `{slug}` de la URL (middleware). Si `is_active = false` → página "no disponible".
  - **Superadmin**: no tiene barbería; usa `withoutGlobalScope` solo en su panel.
  - **Jobs/cron** (recordatorios): recorren por barbería y fijan la actual explícitamente.
- **Test obligatorio**: con dos barberías en la base, un dueño de A nunca ve ni modifica barberos, servicios, clientes ni turnos de B (listados y acceso directo por id → 404/403).

## 4. Cómo se calculan los horarios disponibles

Lo hace una clase `AvailabilityService` (no el controlador). Entrada: barbería, servicio, fecha y barbero (o "cualquiera").

**Paso a paso para UN barbero y UN día:**

1. **Ventana permitida**: el horario tiene que estar entre `ahora + min_advance_minutes` y `hoy + max_advance_days`. Si el día está afuera → sin horarios.
2. **Tramos de trabajo**: se leen las filas de `barber_schedules` de ese día de la semana. Sin filas → franco → sin horarios.
3. **Ocupado**: se juntan los intervalos que tapan ese día:
   - `time_offs` del barbero **y** los de toda la barbería (`barber_id = null`).
   - `appointments` del barbero con `status != cancelled`.
4. **Generar candidatos**: dentro de cada tramo, desde el inicio y cada `slot_interval_minutes`, se propone un horario `[inicio, inicio + duración)`. Se descarta si:
   - termina después del fin del tramo,
   - empieza antes de `ahora + anticipación mínima`,
   - **se superpone** con algo ocupado.
5. **Superposición** (la regla clave): dos intervalos A y B chocan si `A.inicio < B.fin` **y** `B.inicio < A.fin`. (Si uno termina 10:30 y el otro empieza 10:30, no chocan.)

**Ejemplo:** barbero lunes 09:00–13:00, servicio de 40 min, intervalo 15 min, turno existente 10:00–10:30.
- 09:00 ✅ (09:00–09:40) · 09:15 ✅ (09:15–09:55) · 09:30 ❌ (termina 10:10, choca) · 09:45 ❌ · 10:00 ❌ · 10:15 ❌ · **10:30 ✅** · … · **12:15 ✅** (termina 12:55) · 12:30 ❌ (termina 13:10, se pasa del tramo).

**"Cualquier barbero":** se calcula lo anterior para cada barbero activo que hace ese servicio y se muestra la **unión** de horarios. Al confirmar, se asigna el barbero libre en ese horario con **menos turnos ese día** (reparte el trabajo).

**Rendimiento:** son 2–3 consultas por barbero y día (horarios, bloqueos, turnos), todo en PHP. Para una barbería de 3–6 barberos es instantáneo; no hace falta caché.

## 5. Cómo se evita la doble reserva

Mostrar solo horarios libres **no alcanza**: dos clientes pueden ver el mismo horario libre al mismo tiempo y confirmar casi juntos. La protección real está **al confirmar**, en la Action `CreateAppointment`:

```text
DB::transaction:
  1. Bloquear la fila del barbero:   barbers WHERE id = X  ... lockForUpdate()
     → cualquier otra reserva para ESE barbero espera acá hasta que esta termine.
  2. Volver a validar TODO dentro del lock:
     - el horario cae dentro de un tramo de trabajo,
     - no choca con un bloqueo,
     - no se superpone con un turno no cancelado (regla de superposición),
     - respeta anticipación mínima/máxima,
     - el cliente no supera el máximo de turnos futuros.
  3. Si algo falla → excepción → "Ese horario se acaba de ocupar, elegí otro."
  4. Si todo está bien → crear customer (o actualizarlo) + appointment.
  5. Commit → se libera el lock → recién ahí se encola el email.
```

**¿Por qué bloquear al barbero y no a los turnos?** Porque el turno que choca **todavía no existe**: no se puede bloquear una fila que no está. La fila del barbero siempre existe y funciona como "semáforo" por barbero. Barberos distintos no se esperan entre sí.

**¿Por qué no un índice único (`barber_id`, `starts_at`)?** Porque los servicios duran distinto: un turno 10:00–10:40 y otro 10:30–11:00 no tienen el mismo inicio pero se pisan. El índice único no lo detecta; la regla de superposición sí. (Además, un turno cancelado bloquearía volver a reservar ese horario.)

**Lo mismo aplica a la carga manual** desde el panel: usa la misma Action, así no hay dos caminos.

**Tests obligatorios:**
- Reservar un horario ya tomado (mismo inicio) → falla.
- Reservar un horario que se superpone en parte → falla.
- Reservar justo cuando termina otro (10:30 tras 10:00–10:30) → funciona.
- Un turno cancelado libera el horario.
- El mismo horario con **otro barbero** → funciona.
- Superar 2 turnos futuros con el mismo WhatsApp → falla.

## 6. Fechas y zona horaria

- La app usa `America/Argentina/Buenos_Aires` y los `datetime` se guardan en **hora local**. Argentina no tiene horario de verano hoy, así que no hay saltos de hora. (Si algún día se vende fuera del país, se agrega `timezone` por barbería; queda anotado en DECISIONES.)
