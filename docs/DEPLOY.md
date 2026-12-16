# DEPLOY — Barbería

Ver pasos completos en `REGLAS_BASE.md` (sección 12).

## Específico de este proyecto
- Activar **PHP 8.3** por SSH (Laravel 13 lo requiere).
- Cron único en hPanel, cada minuto:
  `php /home/USUARIO/ruta/artisan schedule:run`
  (procesa la cola `database` con `queue:work --stop-when-empty`).

## Imágenes: `storage:link` (D-26)
En Hostinger la función PHP `symlink()` viene desactivada por defecto.

1. **Prueba rápida por SSH** (2 minutos), desde la carpeta del proyecto:
   ```bash
   php artisan storage:link
   ls -l public/storage          # tiene que mostrar: public/storage -> .../storage/app/public
   ```
2. **Si da "symlink() has been disabled":**
   - hPanel → Websites → Manage site → **PHP Configuration → PHP options** → sacar `symlink` de `disableFunctions` → guardar → repetir el paso 1; **o**
   - crear el enlace a mano: `ln -s "$(pwd)/storage/app/public" public/storage`.
3. **Si nada funciona:** plan B de D-26 (`'root' => public_path('storage')` en el disco `public`).
4. Verificar: subir un logo desde `/panel/configuracion` y abrir la imagen en el navegador.

> Ojo: si `public_html` no es la carpeta `public/` de Laravel (se define en HU-23), el enlace tiene que quedar dentro de la carpeta que sirve LiteSpeed.

También verificar en el servidor: `php -r "var_dump(function_exists('imagewebp'));"` (GD con WebP) y `php -r "echo ini_get('memory_limit');"`.
