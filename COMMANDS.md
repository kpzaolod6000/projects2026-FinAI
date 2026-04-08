# COMMANDS.md — FinAI-Basic

Referencia rápida de comandos para desarrollo.

## Prerequisitos

- Docker y Docker Compose instalados
- PostgreSQL externo corriendo en `~/Project/postgresql/`

```bash
# Iniciar PostgreSQL (si no está corriendo)
docker start postgres
```

## Setup inicial (primera vez)

```bash
make setup
```

Esto ejecuta: build containers → npm install → up → migrate.
La app queda disponible en **http://localhost**.

## Desarrollo diario

```bash
make up                # Levantar containers (app:80 + node:5173)
make down              # Detener containers
make restart           # Reiniciar todo
make logs              # Ver logs de todos los containers
make shell             # Abrir bash en el container app
make tinker            # Abrir Laravel Tinker
```

## Base de datos

```bash
make migrate           # Ejecutar migraciones pendientes
make migrate-fresh     # Borrar todo y re-migrar
make migrate-fresh-seed # Borrar, migrar y seedear
make seed              # Ejecutar seeders
make rollback          # Revertir última migración
```

## Tests

```bash
make test              # Todos los tests
make test-unit         # Solo tests unitarios (Domain + Application)
make test-feature      # Solo tests de feature (HTTP)
make test-parallel     # Tests en paralelo
make test-filter NAME=DocumentTest  # Un test específico
```

## Código

```bash
make pint              # Formatear código con Laravel Pint
make pint-check        # Verificar formato sin aplicar cambios
make routes            # Listar todas las rutas
make cache-clear       # Limpiar todos los caches
```

## Dependencias

```bash
make composer-install  # Instalar dependencias PHP
make composer-update   # Actualizar dependencias PHP
make npm-install       # Instalar dependencias Node
make npm-build         # Build de producción del frontend
```

## Comandos artisan arbitrarios

```bash
make artisan CMD="route:list"
make artisan CMD="migrate:status"
make artisan CMD="make:model Foo"
```

## Docker

```bash
make build             # Rebuild containers
make build-no-cache    # Rebuild sin cache
```

## Comandos Docker manuales (sin Make)

Si prefieres no usar Make:

```bash
# Levantar
docker compose -f docker-compose.yml -f docker-compose.dev.yml up -d

# Migraciones
docker compose -f docker-compose.yml -f docker-compose.dev.yml exec app php artisan migrate

# Tests
docker compose -f docker-compose.yml -f docker-compose.dev.yml exec app php artisan test

# Pint
docker compose -f docker-compose.yml -f docker-compose.dev.yml exec app ./vendor/bin/pint

# Node dependencies (usar run, no exec)
docker compose -f docker-compose.yml -f docker-compose.dev.yml run --rm node npm install --legacy-peer-deps
```

## URLs

| Servicio | URL                                             |
| -------- | ----------------------------------------------- |
| App      | http://localhost                                |
| Vite HMR | http://localhost:5173                           |
| pgAdmin  | http://localhost:5050 (admin@admin.com / admin) |

## Variables de entorno importantes (.env)

```
DB_HOST=postgres          # Nombre del container PostgreSQL
OPENAI_API_KEY=sk-...     # Requerido para embeddings y chat auditor
QUEUE_CONNECTION=sync     # Jobs se ejecutan inmediatamente
CACHE_STORE=file          # Cache en disco local
```
