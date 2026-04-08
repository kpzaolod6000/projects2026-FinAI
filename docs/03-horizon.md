# 03 — Laravel Horizon (Queue Monitoring)

## Qué es y por qué implementarlo
Laravel Horizon es un **dashboard y gestor de colas** para Redis/Valkey. Proporciona:

- Panel web para ver jobs pendientes, completados y fallidos
- Métricas de throughput y tiempos de ejecución
- Configuración declarativa de workers (cuántos procesos, en qué colas)
- Balanceo automático de workers entre colas
- Reintentos y gestión de jobs fallidos

**Prerequisito**: Necesitas tener Valkey/Redis configurado primero (ver `docs/02-valkey-cache-queues.md`).

## Qué cambia en el proyecto
| Antes (solo Valkey) | Después (Horizon) |
|---|---|
| `php artisan queue:work` manual | `php artisan horizon` gestiona todo |
| Sin visibilidad de jobs | Dashboard en `/horizon` |
| Configuración de workers en CLI | Configuración declarativa en `config/horizon.php` |

## Pasos de implementación

### 1. Instalar Horizon
```bash
composer require laravel/horizon
php artisan horizon:install
```
Esto publica `config/horizon.php` y los assets del dashboard.

### 2. Configurar workers en `config/horizon.php`
```php
'environments' => [
    'production' => [
        'supervisor-1' => [
            'maxProcesses' => 10,
            'balanceMaxShift' => 1,
            'balanceCooldown' => 3,
        ],
    ],
    'local' => [
        'supervisor-1' => [
            'maxProcesses' => 3,
        ],
    ],
],
```

### 3. Agregar contenedor Horizon a docker-compose.yml
```yaml
services:
  horizon:
    image: finai-app  # reutiliza la misma imagen de la app
    command: php artisan horizon
    env_file: .env
    volumes:
      - .:/var/www/html
      - vendor_data:/var/www/html/vendor
    depends_on:
      - app
      - valkey
    networks:
      - finai_net
    restart: unless-stopped
```

Horizon no necesita puertos expuestos — el dashboard se accede a través de la app principal en `/horizon`.

### 4. Proteger el dashboard
En `app/Providers/HorizonServiceProvider.php` (se crea con `horizon:install`):
```php
protected function gate(): void
{
    Gate::define('viewHorizon', function ($user) {
        return in_array($user->email, [
            'admin@tudominio.com',
        ]);
    });
}
```

### 5. Acceder al dashboard
Visita `http://localhost/horizon` (requiere autenticación).

## Precauciones
- Horizon **reemplaza** `queue:work` — no ejecutes ambos a la vez.
- En producción, Horizon debe ejecutarse como un servicio supervisado (ya lo hace Docker con `restart: unless-stopped`).
- Si cambias `config/horizon.php`, necesitas reiniciar Horizon: `php artisan horizon:terminate`.

## Referencias
- Documentación oficial: https://laravel.com/docs/12.x/horizon
- Repositorio: https://github.com/laravel/horizon

## Estado actual en FinAI
El proyecto base tiene:
- `laravel/horizon` ya en `composer.json`
- Sin contenedor `horizon` en `docker-compose.yml`

Para implementar: primero completar `docs/02-valkey-cache-queues.md`, luego agregar servicio `horizon` a `docker-compose.yml` y publicar `config/horizon.php`.
