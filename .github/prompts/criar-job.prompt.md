---
agent: 'agent'
description: 'Cria Job para processamento assíncrono em fila'
tools: ['codebase', 'editFiles']
---
Crie um Job para: ${input:descricao:Descreva o processamento (ex: processar importação de CSV)}
Recurso: ${input:recurso:Nome relacionado (ex: Product, Order)}
Fila: ${input:fila:default, high, low ou nome customizado}

Gere em `app/Jobs/`:

Regras:
- Implemente `ShouldQueue` + `Dispatchable` + `InteractsWithQueue` + `Queueable`
- `$queue` definido explicitamente
- `$tries = 3` e `$backoff = [30, 60, 120]` (backoff exponencial)
- `$timeout` definido conforme expectativa da tarefa
- Método `failed(Throwable $exception)`: log detalhado + notificação se crítico
- Receba apenas IDs no constructor (nunca Models completos)
- Carregue o Model dentro do `handle()` com `findOrFail()`
- Use `WithoutOverlapping` se o job não pode rodar em paralelo para o mesmo recurso
- Teste: `Queue::fake()` + assert dispatch

Inclua também o dispatch no Service ou Action correspondente.
