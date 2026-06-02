---
agent: 'agent'
description: 'Cria uma Action de responsabilidade única'
tools: ['codebase', 'editFiles']
---
Crie uma Action para: ${input:descricao:Descreva a operação (ex: processar pagamento de pedido)}
Recurso: ${input:recurso:Nome em PascalCase}

Gere em `app/Actions/${input:recurso}/`:

Regras:
- Nome da Action descreve a operação: `CreateProductAction`, `ProcessPaymentAction`
- Um único método público `handle(DTO $dto): ResultDTO`
- Recebe DTO; retorna DTO ou void
- Pode disparar Events, Jobs e Notifications
- Sem acesso direto a Model ou DB; use o Repository injetado
- Pode ser chamada por Controller, Job, Command ou outro Service
- Teste unitário isolado: mocke todas as dependências

Estrutura esperada:
```php
final class ${input:recurso}Action
{
    public function __construct(
        private readonly ${input:recurso}Repository $repository,
    ) {}

    public function handle(${input:recurso}DTO $dto): ${input:recurso}DTO
    {
        // lógica isolada
    }
}
```
