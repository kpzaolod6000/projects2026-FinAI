# 01 — Laravel Octane + FrankenPHP

## Qué es y por qué implementarlo
Laravel Octane ejecuta tu aplicación en un **worker persistente** en memoria. En lugar de inicializar el framework en cada request (como hace PHP-FPM), Octane bootea la app una vez y sirve requests desde ese proceso. El resultado: **latencia 2-10x menor** y mayor throughput.

FrankenPHP es un servidor de aplicaciones PHP moderno escrito en Go, basado en Caddy. Soporta HTTP/2, HTTP/3, early hints, y modo worker nativamente. Es la opción recomendada por Laravel para Octane en producción.

## Qué cambia en el proyecto
| Antes (base) | Después (Octane) |
|---|---|
| `php artisan serve` | `php artisan octane:frankenphp` |
| PHP procesa y destruye estado en cada request | Worker persistente en memoria |
| Imagen Docker genérica PHP 8.4 | `dunglas/frankenphp:1-php8.4-alpine` |
| Sin HTTPS automático | Caddy maneja TLS automático |

## Pasos de implementación

### 1. Instalar Octane
```bash
composer require laravel/octane
php artisan octane:install --server=frankenphp
```

### 2. Actualizar Dockerfile
Cambiar la imagen base de PHP genérica a FrankenPHP:
```dockerfile
FROM dunglas/frankenphp:1-php8.4-alpine AS base

RUN apk add --no-cache \
    libpq-dev libzip-dev git unzip \
    && install-php-extensions \
        pdo_pgsql pgsql zip opcache intl pcntl

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
WORKDIR /var/www/html
```

### 3. Cambiar el CMD del contenedor
```dockerfile
CMD ["php", "artisan", "octane:frankenphp", "--host=0.0.0.0", "--port=80", "--admin-port=2019"]
```

### 4. Actualizar docker-compose.yml
```yaml
services:
  app:
    build:
      context: .
      dockerfile: Dockerfile
      target: development
    ports:
      - "80:80"
      - "443:443"
      - "2019:2019"  # Caddy admin API
```

### 5. Variables de entorno
```env
OCTANE_SERVER=frankenphp
```

### 6. Configurar `config/octane.php`
```bash
php artisan vendor:publish --tag=octane-config
```

## Precauciones importantes
- **No usar estado global/estático** que persista entre requests (singletons mutables, variables estáticas).
- **Cuidado con service containers**: algunos servicios se resuelven una vez y se reutilizan. Usa `$this->app->forgetScopedInstances()` si es necesario.
- **File watchers en dev**: Octane puede recargar automáticamente en desarrollo:
  ```bash
  php artisan octane:frankenphp --watch
  ```
  Requiere `chokidar` (`npm install -g chokidar-cli`).

## Referencias
- Documentación oficial Laravel Octane: https://laravel.com/docs/12.x/octane
- FrankenPHP: https://frankenphp.dev/
- Repositorio FrankenPHP Docker: https://github.com/dunglas/frankenphp
- Laravel Octane + FrankenPHP guide: https://laravel.com/docs/12.x/octane#frankenphp

## Estado actual en FinAI
El proyecto base usa:
- `Dockerfile` con `php:8.4-cli-alpine` y `php artisan serve`
- Puerto 80 expuesto
- `composer.json` ya incluye `laravel/octane: ^2.5`
- `config/octane.php` ya está publicado

Para implementar: cambiar imagen base a `dunglas/frankenphp:1-php8.4-alpine`, instalar extensión `redis` en Dockerfile, cambiar CMD a `octane:frankenphp`, y exponer puertos 443 y 2019.
