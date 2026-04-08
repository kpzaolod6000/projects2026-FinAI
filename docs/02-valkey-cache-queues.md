# 02 — Valkey (Redis) para Cache y Queues

## Qué es y por qué implementarlo
**Valkey** es un fork BSD-3 de Redis, 100% compatible con el protocolo Redis. Laravel lo soporta nativamente usando el driver `redis`. Reemplazar el cache en archivos y las colas síncronas por Valkey te da:

- **Cache en memoria**: ~100x más rápido que cache en disco (`file` driver)
- **Colas asíncronas**: los jobs se ejecutan en background, el usuario no espera
- **Pub/Sub**: necesario para broadcasting (Reverb lo usa internamente)

## Qué cambia en el proyecto
| Antes (base) | Después (Valkey) |
|---|---|
| `CACHE_STORE=file` | `CACHE_STORE=redis` |
| `QUEUE_CONNECTION=sync` | `QUEUE_CONNECTION=redis` |
| Jobs ejecutan inline | Jobs ejecutan en background via workers |
| Sin contenedor extra | Contenedor `valkey` en Docker Compose |

## Pasos de implementación

### 1. Instalar Predis
```bash
composer require predis/predis
```

### 2. Agregar servicio Valkey a docker-compose.yml
```yaml
services:
  valkey:
    image: valkey/valkey:8-alpine
    command: valkey-server --appendonly yes
    volumes:
      - valkey_data:/data
    networks:
      - finai_net
    healthcheck:
      test: ["CMD", "valkey-cli", "ping"]
      interval: 5s
      timeout: 3s
      retries: 10
    restart: unless-stopped

volumes:
  valkey_data:
```

En `docker-compose.dev.yml`, exponer el puerto:
```yaml
services:
  valkey:
    ports:
      - "6379:6379"
```

### 3. Hacer que la app dependa de Valkey
```yaml
services:
  app:
    depends_on:
      valkey:
        condition: service_healthy
```

### 4. Instalar extensión Redis en PHP (Dockerfile)
Agregar `redis` a las extensiones PHP:
```dockerfile
RUN install-php-extensions ... redis
```

### 5. Variables de entorno
```env
CACHE_STORE=redis
QUEUE_CONNECTION=redis
REDIS_HOST=valkey
REDIS_PORT=6379
REDIS_PASSWORD=null
```

### 6. Configurar `config/database.php`
Laravel ya trae la configuración de Redis por defecto. Solo verificar que `redis.default.host` use `env('REDIS_HOST', '127.0.0.1')`.

### 7. Ejecutar queue workers
Con Valkey como queue backend, necesitas un worker que procese los jobs:
```bash
php artisan queue:work redis --tries=3
```
En Docker, esto se puede hacer con un contenedor separado o con Horizon (ver `docs/03-horizon.md`).

## Precauciones
- **Valkey es volátil por defecto**: usa `--appendonly yes` para persistir datos en disco.
- **En desarrollo**, si reiniciar cache es aceptable, puedes no persistir: `command: valkey-server` sin `--appendonly`.
- **No usar `Redis::class` directamente** en el código — siempre usar facades `Cache` o `Queue` para mantener la abstracción.

## Referencias
- Valkey (fork de Redis): https://valkey.io/
- Laravel Redis: https://laravel.com/docs/12.x/redis
- Laravel Queues: https://laravel.com/docs/12.x/queues
- Laravel Cache: https://laravel.com/docs/12.x/cache
- Predis: https://github.com/predis/predis
- Imagen Docker Valkey: https://hub.docker.com/r/valkey/valkey

## Estado actual en FinAI
El proyecto base usa:
- `CACHE_STORE=file` y `QUEUE_CONNECTION=sync` en `.env`
- Sin contenedor Valkey en `docker-compose.yml`
- `predis/predis` ya está en `composer.json`

Para implementar: agregar servicio `valkey` a `docker-compose.yml`, instalar extensión `redis` en Dockerfile, agregar `depends_on` en app, y cambiar variables en `.env`.
