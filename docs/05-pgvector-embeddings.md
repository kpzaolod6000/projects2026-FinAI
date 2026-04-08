# 05 — pgvector (Búsqueda Semántica con Vectores)

## Qué es y por qué implementarlo
**pgvector** es una extensión de PostgreSQL que permite almacenar y buscar vectores de alta dimensión. Esto habilita **búsqueda semántica**: en lugar de buscar por palabras exactas, buscas por significado.

En FinAI, cada fragmento de documento financiero se convierte en un vector (embedding) y se almacena en PostgreSQL. Cuando el auditor hace una pregunta, se convierte en vector y se buscan los fragmentos más relevantes (RAG — Retrieval Augmented Generation).

**Prerequisito**: PostgreSQL 16 ya instalado. pgvector es una extensión que se agrega.

## Qué cambia en el proyecto
| Antes (sin pgvector) | Después (pgvector) |
|---|---|
| Búsqueda por texto exacto (LIKE, full-text) | Búsqueda por similitud semántica |
| Sin columnas vector | Columnas `vector(1536)` en documentos |
| Sin migración de extensión | Migración `enable_pgvector` |

## Pasos de implementación

### 1. Habilitar pgvector en PostgreSQL
Tu contenedor de PostgreSQL necesita la extensión. Si usas la imagen oficial `pgvector/pgvector`:
```yaml
# En tu docker-compose de PostgreSQL
services:
  postgres:
    image: pgvector/pgvector:pg16
```

Si ya tienes PostgreSQL corriendo, verifica:
```sql
SELECT * FROM pg_available_extensions WHERE name = 'vector';
```

### 2. Instalar el paquete PHP
```bash
composer require pgvector/pgvector
```

### 3. Crear migración para habilitar la extensión
```bash
php artisan make:migration enable_pgvector
```

```php
public function up(): void
{
    DB::statement('CREATE EXTENSION IF NOT EXISTS vector');
}

public function down(): void
{
    DB::statement('DROP EXTENSION IF EXISTS vector');
}
```

**Esta migración debe ejecutarse ANTES que cualquier tabla que use columnas vector.**

### 4. Agregar columna vector a la tabla de documentos
En la migración `create_documents_table` (o una nueva):
```php
$table->vector('embedding', 1536)->nullable(); // 1536 = dimensión de OpenAI ada-002/text-embedding-3-small
```

### 5. Crear índice para búsqueda eficiente
```php
// Índice IVFFlat para búsqueda aproximada (más rápido)
DB::statement('CREATE INDEX documents_embedding_idx ON documents USING ivfflat (embedding vector_cosine_ops) WITH (lists = 100)');

// O índice HNSW (más preciso, más memoria)
DB::statement('CREATE INDEX documents_embedding_idx ON documents USING hnsw (embedding vector_cosine_ops)');
```

### 6. Buscar por similitud en Eloquent
```php
use Pgvector\Laravel\Vector;

// Buscar los 5 documentos más similares
$embedding = new Vector($queryVector); // array de floats
$documents = Document::query()
    ->selectRaw("*, embedding <=> ? as distance", [$embedding])
    ->orderByRaw("embedding <=> ?", [$embedding])
    ->limit(5)
    ->get();
```

Operadores de distancia:
- `<=>` — distancia coseno (recomendado para embeddings de texto)
- `<->` — distancia L2 (euclidiana)
- `<#>` — producto interno negativo

### 7. Value Object EmbeddingVector (Domain)
```php
// src/Domain/Document/EmbeddingVector.php
readonly class EmbeddingVector
{
    public function __construct(
        public array $values, // float[]
        public int $dimensions = 1536,
    ) {
        if (count($values) !== $dimensions) {
            throw new \InvalidArgumentException("Expected {$dimensions} dimensions");
        }
    }
}
```

## Precauciones
- Los índices IVFFlat requieren datos existentes para ser efectivos. Créalos después de insertar datos iniciales, o usa HNSW.
- Embeddings de 1536 dimensiones ocupan ~6KB por fila. Planifica el almacenamiento.
- La generación de embeddings requiere OpenAI (ver `docs/06-openai-integration.md`).

## Referencias
- pgvector: https://github.com/pgvector/pgvector
- pgvector PHP/Laravel: https://github.com/pgvector/pgvector-php
- PostgreSQL + pgvector Docker: https://hub.docker.com/r/pgvector/pgvector
- Documentación de operadores: https://github.com/pgvector/pgvector#querying
- Índices IVFFlat vs HNSW: https://github.com/pgvector/pgvector#indexing

## Estado actual en FinAI — IMPLEMENTADO
- `pgvector/pgvector` instalado en `composer.json`
- PostgreSQL externo usa imagen `pgvector/pgvector:pg16` (en `~/Project/postgresql/`)
- Migración `2026_04_03_000001_enable_pgvector.php` — `CREATE EXTENSION IF NOT EXISTS vector`
- Migración `2026_04_03_000003_create_documents_table.php` — columna `vector(1536)` + índice HNSW
- Value Object `src/Domain/Document/EmbeddingVector.php` con validación de dimensiones
- Contrato `DocumentRepositoryInterface::searchByEmbedding()` en Domain
- Implementación `EloquentDocumentRepository::searchByEmbedding()` con operador `<=>` (cosine distance)
- Cast `Pgvector\Laravel\Vector` en `DocumentModel`
- `InMemoryDocumentRepository` para tests unitarios
- Tests: `EmbeddingVectorTest`, `GenerateEmbeddingHandlerTest`, `SearchDocumentsByEmbeddingHandler`
