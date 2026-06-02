---
agent: 'agent'
description: 'Cria DTO imutável para transferência de dados entre camadas'
tools: ['codebase', 'editFiles']
---
Crie um DTO para: ${input:descricao:Descreva o propósito (ex: dados para criar um produto)}
Camada: ${input:camada:request-to-service, service-to-repository ou api-response}
Recurso: ${input:recurso:Nome em PascalCase}

Gere o DTO em `app/DTOs/${input:recurso}/`:

Regras:
- Todas as propriedades `readonly`
- Tipagem estrita em todas as propriedades (sem mixed, sem array genérico)
- Método estático `fromRequest(FormRequest $request): self`
- Método estático `fromModel(Model $model): self` se for DTO de resposta
- Método `toArray(): array` se necessário para integração com Eloquent
- Enums PHP 8.1+ para campos de status/tipo
- Sem lógica de negócio; apenas estrutura de dados
