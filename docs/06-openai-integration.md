# 06 — OpenAI API (Embeddings + RAG Auditor Agent)

## Qué es y por qué implementarlo
La integración con OpenAI proporciona dos capacidades clave:

1. **Embeddings**: convertir texto en vectores numéricos para búsqueda semántica (requiere pgvector, ver `docs/05-pgvector-embeddings.md`)
2. **Auditor Agent (RAG)**: un agente con tool-calling que responde preguntas financieras usando documentos del usuario como contexto

**Prerequisito**: pgvector configurado para almacenar embeddings.

## Qué cambia en el proyecto
| Antes (sin OpenAI) | Después (OpenAI) |
|---|---|
| Sin procesamiento semántico | Embeddings automáticos al subir documentos |
| Sin chat auditor | Agente RAG con streaming |
| Sin dependencia externa de AI | API key de OpenAI requerida |

## Pasos de implementación

### 1. Instalar el paquete
```bash
composer require openai-php/laravel
php artisan vendor:publish --provider="OpenAI\Laravel\ServiceProvider"
```

### 2. Variables de entorno
```env
OPENAI_API_KEY=sk-...
OPENAI_ORGANIZATION=org-...  # opcional
```

### 3. Implementar EmbeddingPort (Strategy pattern)
La interfaz vive en Application (puerto):
```php
// src/Application/Ports/EmbeddingPort.php
interface EmbeddingPort
{
    /** @return float[] */
    public function embed(string $text): array;
}
```

La implementación vive en Infrastructure:
```php
// src/Infrastructure/AI/OpenAIEmbeddingAdapter.php
use OpenAI\Laravel\Facades\OpenAI;

readonly class OpenAIEmbeddingAdapter implements EmbeddingPort
{
    public function embed(string $text): array
    {
        $response = OpenAI::embeddings()->create([
            'model' => 'text-embedding-3-small',
            'input' => $text,
        ]);

        return $response->embeddings[0]->embedding;
    }
}
```

### 4. Registrar binding en AppServiceProvider
```php
$this->app->bind(EmbeddingPort::class, OpenAIEmbeddingAdapter::class);
```

### 5. Implementar AuditAgentPort
```php
// src/Application/Ports/AuditAgentPort.php
interface AuditAgentPort
{
    /** @return \Generator<string> — yields streaming chunks */
    public function ask(string $question, array $context): \Generator;
}
```

```php
// src/Infrastructure/AI/OpenAIAuditAgentAdapter.php
readonly class OpenAIAuditAgentAdapter implements AuditAgentPort
{
    public function ask(string $question, array $context): \Generator
    {
        $stream = OpenAI::chat()->createStreamed([
            'model' => 'gpt-4o',
            'messages' => [
                ['role' => 'system', 'content' => $this->buildSystemPrompt($context)],
                ['role' => 'user', 'content' => $question],
            ],
        ]);

        foreach ($stream as $response) {
            $delta = $response->choices[0]->delta->content;
            if ($delta !== null) {
                yield $delta;
            }
        }
    }
}
```

### 6. Flujo RAG completo
```
1. Usuario hace pregunta
2. Pregunta → EmbeddingPort::embed() → vector
3. Vector → búsqueda pgvector → top-K fragmentos relevantes
4. Fragmentos + pregunta → AuditAgentPort::ask() → streaming response
5. Streaming → SSE/WebSocket → React frontend
```

### 7. Tool-calling (agente avanzado)
OpenAI soporta tool-calling para que el modelo ejecute funciones:
```php
$response = OpenAI::chat()->create([
    'model' => 'gpt-4o',
    'messages' => $messages,
    'tools' => [
        [
            'type' => 'function',
            'function' => [
                'name' => 'search_documents',
                'description' => 'Search financial documents by semantic query',
                'parameters' => [
                    'type' => 'object',
                    'properties' => [
                        'query' => ['type' => 'string', 'description' => 'Search query'],
                    ],
                    'required' => ['query'],
                ],
            ],
        ],
    ],
]);
```

## Precauciones
- **Nunca** instanciar adapters directamente (`new OpenAIEmbeddingAdapter()`). Siempre inyectar la interfaz.
- Rate limits de OpenAI: implementar retry con backoff exponencial.
- Costos: `text-embedding-3-small` es barato (~$0.02/1M tokens), pero `gpt-4o` es más costoso. Monitorear uso.
- En tests, usar implementaciones in-memory de los ports, nunca llamar a la API real.

## Referencias
- OpenAI PHP Laravel: https://github.com/openai-php/laravel
- OpenAI Embeddings: https://platform.openai.com/docs/guides/embeddings
- OpenAI Chat Completions: https://platform.openai.com/docs/guides/text-generation
- OpenAI Tool/Function calling: https://platform.openai.com/docs/guides/function-calling
- RAG pattern: https://platform.openai.com/docs/tutorials/web-qa-embeddings

## Estado actual en FinAI — IMPLEMENTADO
- `openai-php/laravel` instalado en `composer.json`
- `config/openai.php` publicado
- Variables en `.env`: `OPENAI_API_KEY`, `OPENAI_ORGANIZATION`
- Puertos en Application: `EmbeddingPort`, `AuditAgentPort`
- Adapters en Infrastructure/AI:
  - `OpenAIEmbeddingAdapter` — `text-embedding-3-small` (1536 dims)
  - `OpenAIAuditAgentAdapter` — `gpt-4o` con streaming, system prompt de auditor financiero
  - `FakeEmbeddingAdapter` — zero-vectors para tests
- Bindings en `AppServiceProvider`: `EmbeddingPort → OpenAIEmbeddingAdapter`, `AuditAgentPort → OpenAIAuditAgentAdapter`
- RAG pipeline completo en `AskAuditorHandler`: embed query → pgvector search → GPT stream
- Endpoint SSE en `AuditController::ask()` con `StreamedResponse`
- Frontend: `Audit/Chat.tsx` con streaming via `fetch` + `ReadableStream`
- Tests: `AskAuditorHandlerTest` con fake agent, `GenerateEmbeddingHandlerTest` con `FakeEmbeddingAdapter`
