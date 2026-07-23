# Explorador de Vídeos

Explorador web per navegar i reproduir vídeos des de qualsevol dispositiu de la xarxa local. Construït amb PHP vanilla, Bootstrap 5 i ffmpeg.

## Característiques

- **Navegació** — Explora carpetes i arxius de vídeo amb vista de taula (admin) o targetes (usuaris)
- **Reproducció al navegador** — Reprodueix vídeos directament amb un reproductor HTML5 integrat
- **Conversió a MP4** — Converteix qualsevol format (MKV, AVI, MOV, etc.) a MP4 H.264 mitjançant ffmpeg amb cua de conversió i barra de progrés
- **Pòsters IMDb** — Càrrega automàtica de caràtules, puntuació i sinopsi des d'IMDb
- **Porta-retalls** — Copia, retalla i enganxa arxius entre carpetes
- **Gestió d'usuaris** — Rols d'administrador i visualitzador amb autenticació per sessió
- **Accés segur** — Tot el contingut es serveix a través d'un proxy autenticat; els arxius no són accessibles directament

## Requisits

- PHP 8.x (sense extensió curl — usa `file_get_contents`)
- Apache 2 amb mod_rewrite, mod_headers
- ffmpeg + ffprobe (per a conversió de vídeo)
- Bootstrap 5.3 (carregat via CDN)

## Instal·lació

```bash
git clone https://github.com/olastera/ExploradorPelisRaspberry.git
cd ExploradorPelisRaspberry
```

Configura Apache per servir el directori:

```apache
DocumentRoot /ruta/a/ExploradorPelisRaspberry
<Directory /ruta/a/ExploradorPelisRaspberry>
    AllowOverride All
    Require all granted
</Directory>
```

Al primer accés, es crea `.users.json` amb els usuaris per defecte.

## Ús

1. Accedeix via web al servidor Apache
2. Inicia sessió amb les credencials d'administrador o visualitzador
3. Navega per les carpetes per explorar els vídeos
4. Fes clic a **Reproduir** per veure un vídeo al navegador
5. Com a administrador, usa **Convertir a MP4** per generar una còpia compatible amb el navegador des de qualsevol format
6. La pàgina **Conversiones** mostra el progrés en temps real

## Llicència

Ús personal i educatiu.
