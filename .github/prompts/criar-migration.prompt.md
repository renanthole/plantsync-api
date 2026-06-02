agent: 'agent'
description: 'Cria migration Laravel com boas práticas'
---
Crie uma migration para: ${input:descricao:Descreva a tabela/alteração}

Regras:
- Use `php artisan make:migration` para gerar o arquivo base
- Use ulids para chaves primárias (`ulidMorphs` para relações polimórficas)
- Sempre implemente o método `down()` com rollback correto
- Use `foreignId` para chaves estrangeiras, com `constrained()` e `cascadeOnDelete()` quando fizer sentido
- Colunas de auditoria: `timestamps()` + `softDeletes()`
- Índices: adicione em colunas usadas em `where()` frequente
- Coluna enum: prefira `string` com check constraint ou tabela de lookup a `enum` nativo