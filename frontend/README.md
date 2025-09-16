# SaurioGames — Frontend y API mínima

## Estructura

```
frontend\
  api\
    Database.php
    Usuario.php
    Partida.php
    index.php
  assets\
    js\
      auth.js
      api.js
      game\
        createGame.js
        game.js
      windows\
        toggleWindow.js
    css\
      *.css
    img\
      ...
  pages\
    game.html
    rules.html
  index.html
  README.md (este archivo)
```

### Descripción rápida
- `api/`: Endpoints PHP simples. `index.php` actúa como router mínimo (GET/POST) y responde JSON.
- `assets/js/`: Scripts de la app. `auth.js` maneja login, `api.js` utilidades para usuarios, `game/` lógica del juego.
- `assets/css/` y `assets/img/`: estilos e imágenes.
- `pages/`: vistas secundarias.
- `index.html`: página principal.

## Endpoints clave
- `GET /frontend/api/index.php?entity=usuarios` → lista usuarios.
- `GET /frontend/api/index.php?entity=usuarios&nombre=<texto>` → busca por nombre/correo.
- `POST /frontend/api/index.php?action=login` (JSON `{ nombre_usuario, contraseña }`) → login.
- `POST /frontend/api/index.php?entity=usuarios` (JSON `{ correo, nombre_usuario, contraseña }`) → crear usuario.
- `POST /frontend/api/index.php?entity=partida` (JSON `{ puntaje_partida, can_jugadores, estado }`) → crear partida.

## Puesta en marcha
1. Iniciá XAMPP (Apache + MySQL) y asegurá que `http://localhost/sauriogames/` esté disponible.
2. Base de datos: `SaurioGamesBD` (configurable en `api/Database.php`).
3. Abrí `frontend/index.html` en el navegador.

## Convenciones
- Responder siempre JSON desde PHP (usar `send_json()` en `api/index.php`).
- No imprimir HTML en errores.
- Archivos/carpetas en `kebab-case`, variables/funciones en `camelCase`.

## Notas
- El login del frontend (`assets/js/auth.js`) apunta a `http://localhost/sauriogames/frontend/api/index.php`.
- Si cambiás la carpeta del proyecto, actualizá las URLs en `auth.js` y `api.js`.


