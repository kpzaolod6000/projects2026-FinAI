# 04 — Laravel Reverb (WebSockets)

## Qué es y por qué implementarlo
Laravel Reverb es el **servidor WebSocket oficial** de Laravel. Permite comunicación bidireccional en tiempo real entre el servidor y el navegador. En FinAI se usa para:

- Streaming de respuestas del auditor AI en tiempo real
- Notificaciones push (documento procesado, anomalía detectada)
- Actualizaciones de estado sin polling

**Prerequisito**: Necesitas Valkey/Redis (ver `docs/02-valkey-cache-queues.md`) porque Reverb usa pub/sub internamente.

## Qué cambia en el proyecto
| Antes (sin Reverb) | Después (Reverb) |
|---|---|
| Polling HTTP o SSE | WebSocket bidireccional |
| Sin tiempo real | Push instantáneo al cliente |
| Sin contenedor extra | Contenedor `reverb` en Docker |

## Pasos de implementación

### 1. Instalar Reverb
```bash
composer require laravel/reverb
php artisan reverb:install
```
Esto publica `config/reverb.php` y configura broadcasting.

### 2. Instalar Laravel Echo (frontend)
```bash
npm install laravel-echo pusher-js
```

### 3. Configurar `resources/js/echo.ts`
```typescript
import Echo from 'laravel-echo';
import Pusher from 'pusher-js';

window.Pusher = Pusher;

window.Echo = new Echo({
    broadcaster: 'reverb',
    key: import.meta.env.VITE_REVERB_APP_KEY,
    wsHost: import.meta.env.VITE_REVERB_HOST,
    wsPort: import.meta.env.VITE_REVERB_PORT,
    wssPort: import.meta.env.VITE_REVERB_PORT,
    forceTLS: false,
    enabledTransports: ['ws', 'wss'],
});
```

### 4. Agregar contenedor Reverb a docker-compose.yml
```yaml
services:
  reverb:
    image: finai-app
    command: php artisan reverb:start --host=0.0.0.0 --port=8080 --no-interaction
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

En `docker-compose.dev.yml`:
```yaml
services:
  reverb:
    ports:
      - "8080:8080"

  node:
    environment:
      VITE_REVERB_HOST: "localhost"
      VITE_REVERB_PORT: "8080"
```

### 5. Variables de entorno
```env
BROADCAST_CONNECTION=reverb
REVERB_APP_ID=finai-local
REVERB_APP_KEY=finai-key
REVERB_APP_SECRET=finai-secret
REVERB_HOST=reverb
REVERB_PORT=8080

VITE_REVERB_APP_KEY="${REVERB_APP_KEY}"
VITE_REVERB_HOST="localhost"
VITE_REVERB_PORT="8080"
```

### 6. Crear un evento broadcast (ejemplo)
```php
class DocumentProcessed implements ShouldBroadcast
{
    public function __construct(
        public readonly string $documentId,
        public readonly string $status,
    ) {}

    public function broadcastOn(): array
    {
        return [new PrivateChannel('tenant.' . $this->tenantId)];
    }
}
```

### 7. Escuchar en el frontend
```typescript
Echo.private(`tenant.${tenantId}`)
    .listen('DocumentProcessed', (e) => {
        console.log('Document processed:', e.documentId);
    });
```

## Precauciones
- Reverb necesita su propio proceso/contenedor — no corre dentro de la app principal.
- En producción, coloca Reverb detrás de un proxy reverso (Nginx/Caddy) con soporte WebSocket.
- Autorización de canales privados se define en `routes/channels.php`.

## Referencias
- Documentación oficial: https://laravel.com/docs/12.x/reverb
- Laravel Broadcasting: https://laravel.com/docs/12.x/broadcasting
- Laravel Echo: https://laravel.com/docs/12.x/broadcasting#client-side-installation
- Repositorio: https://github.com/laravel/reverb

## Estado actual en FinAI
El proyecto base tiene:
- `laravel/reverb` ya en `composer.json`
- Sin contenedor `reverb` en `docker-compose.yml`
- Sin variables VITE_REVERB_* en `docker-compose.dev.yml`

Para implementar: primero completar `docs/02-valkey-cache-queues.md`, luego agregar servicio `reverb` a `docker-compose.yml`, exponer puerto 8080 en `docker-compose.dev.yml`, y configurar variables de Reverb en `.env`.
