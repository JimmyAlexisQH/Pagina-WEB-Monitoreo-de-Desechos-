# TuAlerta — prototipo académico local

Aplicación de demostración en Laravel 12, PHP 8.2, Blade, Tailwind/Vite y SQLite. No es un sistema de producción y utiliza únicamente cuentas y reportes ficticios.

## Inicio local

Desde esta carpeta (`sistema/`), abre dos terminales:

```powershell
php artisan serve
```

```powershell
npm run dev
```

Visita http://127.0.0.1:8000. Para preparar una instalación local nueva, configura `.env` con `DB_CONNECTION=sqlite`, asegúrate de que exista `database/database.sqlite` y ejecuta:

```powershell
php artisan migrate --seed
```

Para validar el prototipo:

```powershell
php artisan test
npm run build
```

## Cuentas de demostración

Contraseña común: `DemoEco2026!`

- Ciudadano: `ciudadano@ecoalerta.test`
- Personal ambiental: `personal@ecoalerta.test`
- Administrador: `admin@ecoalerta.test`

Al volver a ejecutar los seeders, las cuentas de demostración reciben esta contraseña local. No usar estas credenciales ni datos de ejemplo fuera de la demo.

## Flujos disponibles

- Registro ciudadano e inicio/cierre de sesión.
- Reportes con categorías ilustrativas, ubicación y hasta tres imágenes privadas.
- Consulta ciudadana de reportes propios; personal ambiental ve solo reportes asignados; administración ve y administra reportes, asignaciones y roles.
- Actualización de estados e historial, y registro administrativo de actividad.
- Lista pública sanitizada: no muestra texto libre, nombres, direcciones, coordenadas ni fotos. La publicación real de fotos queda pendiente de controles aprobados.
- Mapas de reportes y selección de ubicación: MapTiler SDK JS (MapLibre GL JS) con Streets v4 cuando `MAPTILER_API_KEY` está configurada; Leaflet/CARTO se conserva como respaldo temporal hasta completar la verificación visual.
- La selección de un punto solicita Reverse Geocoding en MapTiler con solo longitud/latitud y `language=es`; no se envían datos personales ni contenido del reporte. La persona puede conservar o editar la referencia manualmente.

## Límites conocidos

- Los mapas consultan al proveedor externo las teselas de la zona visible y la IP del navegador. La clave de MapTiler se entrega al cliente para solicitar estilos/teselas y debe restringirse por origen HTTP y cuotas desde MapTiler Cloud; no es un secreto una vez usada en el navegador.
- Reverse Geocoding envía las coordenadas seleccionadas a MapTiler cuando el usuario elige o cambia el punto. La última comprobación del estilo de mapa respondió HTTP 403 con credencial rechazada; el servicio de geocodificación necesita que la clave y sus permisos/orígenes se corrijan antes de validar respuestas reales.
- Para activar MapTiler, configura `MAPTILER_API_KEY` en `.env` y restringe sus orígenes permitidos; `MAPTILER_MAP_STYLE` usa `streets-v4` de manera predeterminada. No compartas ni versionas la clave. Sin clave MapTiler se mantiene el proveedor CARTO existente si está configurado.
- La comparación visual de calles, caminos, nombres y puntos de interés de Urubamba a distintos niveles de zoom queda pendiente de validación interactiva con la clave y el navegador de desarrollo.
- No están definidas ni implementadas transiciones institucionales: los estados de demostración pueden seleccionarse sin reglas de transición.
- Categorías y registros son ficticios. No se han implementado gestión visual de categorías, revisión automática de privacidad de imágenes, eliminación EXIF ni escaneo de archivos.
- Las fotos permanecen en almacenamiento local privado y solo se sirven a cuentas autorizadas según pertenencia/asignación o rol administrativo.
- No usar con reportes reales, información personal, fotografías reales ni despliegues públicos.
