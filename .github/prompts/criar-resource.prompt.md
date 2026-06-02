---
agent: 'agent'
description: 'Cria API Resource para transformar Model/DTO em JSON para o Flutter'
tools: ['codebase', 'editFiles', 'search']
---
Crie um API Resource para o modelo: ${input:recurso:Nome do Model em PascalCase}

O Resource será consumido pelo app Flutter. Leia o Model `app/Models/${input:recurso}.php` antes de criar.

Gere:
1. **${input:recurso}Resource** em `app/Http/Resources/`
   - Nunca exponha: `id` inteiro, `password`, `remember_token`, campos internos
   - Use UUID no lugar do ID
   - Formate datas como ISO 8601: `$this->created_at->toISOString()`
   - Valores monetários em centavos (int)
   - Relações: use `->whenLoaded()` para evitar N+1
   - Campos condicionais: `->when($condition, $value)`

2. **${input:recurso}Collection** se aplicável (listagens paginadas)
   - Metadados de paginação no `with()` se necessário

Estrutura JSON esperada pelo Flutter:
```json
{
  "data": {
    "uuid": "...",
    "name": "...",
    "status": "active",
    "created_at": "2026-01-15T10:30:00.000Z"
  }
}
```
