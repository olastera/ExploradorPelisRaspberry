# Explorador de Vídeos

Explorador web para navegar y reproducir vídeos desde cualquier dispositivo en la red local. Construido con PHP vanilla, Bootstrap 5 y ffmpeg.

## Características

- **Navegación** — Explora carpetas y archivos de vídeo con vista de tabla (admin) o tarjetas (usuarios)
- **Reproducción en navegador** — Reproduce vídeos directamente con un reproductor HTML5 integrado
- **Conversión a MP4** — Convierte cualquier formato (MKV, AVI, MOV, etc.) a MP4 H.264 mediante ffmpeg con cola de conversión y barra de progreso
- **Pósters IMDb** — Carga automática de carátulas, puntuación y sinopsis desde IMDb
- **Portapapeles** — Copia, corta y pega archivos entre carpetas
- **Gestión de usuarios** — Roles de administrador y visualizador con autenticación por sesión
- **Acceso seguro** — Todo el contenido se sirve a través de un proxy autenticado; los archivos no son accesibles directamente

## Requisitos

- PHP 8.x (sin extensión curl — usa `file_get_contents`)
- Apache 2 con mod_rewrite, mod_headers
- ffmpeg + ffprobe (para conversión de vídeo)
- Bootstrap 5.3 (cargado vía CDN)

## Instalación

```bash
git clone https://github.com/olastera/ExploradorPelisRaspberry.git
cd ExploradorPelisRaspberry
```

Configura Apache para servir el directorio:

```apache
DocumentRoot /ruta/a/ExploradorPelisRaspberry
<Directory /ruta/a/ExploradorPelisRaspberry>
    AllowOverride All
    Require all granted
</Directory>
```

En el primer acceso, se crea `.users.json` con los usuarios por defecto.

## Usuarios por defecto

| Usuario | Contraseña | Rol |
|---|---|---|
| `PiOscar` | `X89klt_2026` | Administrador |
| `Familia!` | `movi556` | Visualizador |

## Uso

1. Accede vía web al servidor Apache
2. Inicia sesión con credenciales de administrador o visualizador
3. Navega por las carpetas para explorar los vídeos
4. Haz clic en **Reproducir** para ver un vídeo en el navegador
5. Como administrador, usa **Convertir a MP4** para generar una copia compatible con el navegador desde cualquier formato
6. La página **Conversiones** muestra el progreso en tiempo real

## Licencia

Uso personal y educativo.
