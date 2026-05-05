# Proyecto base: ML + Dashboard en PHP (Laragon)

Proyecto basico para investigacion cientifica sobre economia, problemas sociales y escenarios similares, con:

- Backend en PHP 8.1+
- Base de datos MySQL (Laragon)
- Machine Learning con `php-ai/php-ml`
- Dashboard web con actualizacion automatica
- Grafica en tiempo real con Chart.js

## 1) Requisitos

- Laragon (Apache o Nginx + MySQL)
- PHP 8.1 o superior
- Composer

## 2) Extensiones PHP necesarias

En `php.ini` habilita (si no estan activas):

- `extension=pdo_mysql`
- `extension=mbstring`
- `extension=openssl`
- `extension=curl`
- `extension=fileinfo`
- `extension=intl`
- `extension=json`

Luego reinicia Laragon.

## 3) Instalacion

1. Copia este proyecto dentro de `C:\laragon\www\` (o crea un virtual host apuntando aqui).
2. En la raiz del proyecto:

```bash
composer install
copy .env.example .env
php scripts/setup_database.php
php scripts/seed_data.php
```

Si usas Laragon, tambien puedes abrirlo desde el menu:

- `Menu > www > ml-economia-dashboard`
- o activar virtual host automatico para entrar por `http://ml-economia-dashboard.test`

## 4) Ejecutar

Si usas Laragon con host virtual, abre la URL del proyecto.
Si prefieres servidor embebido:

```bash
php -S 127.0.0.1:8000 -t public
```

Luego abre:

- `http://127.0.0.1:8000/`

## 5) Endpoints API

- `GET /api/latest` -> Ultimos 50 datos historicos
- `GET /api/tick` -> Inserta una nueva observacion simulada (usado por el dashboard cada 5s)
- `GET /api/predict?inflation=5.1&unemployment=6.2&poverty=36.0` -> Prediccion ML del indice de conflicto social

## 6) Ideas para investigacion cientifica real

- Sustituir simulacion por ingestion real desde APIs (Banco Mundial, CEPAL, INEGI, etc.)
- Agregar variables de educacion, violencia, empleo informal y salud
- Versionar datasets y experimentar modelos (regresion, clasificacion, clustering)
- Incluir trazabilidad metodologica y reportes reproducibles

## 7) Solucion de problemas comunes

- Si `composer install` falla por SSL/certificado:
  - En Laragon, ve a `Menu > PHP > php.ini` y verifica `extension=openssl`
  - Revisa que la fecha/hora del sistema sea correcta
  - Actualiza certificados CA en Windows o en tu entorno PHP
- Si no conecta a MySQL, valida usuario/clave en `.env`
- Si la grafica no carga, abre la consola del navegador para revisar errores de red
