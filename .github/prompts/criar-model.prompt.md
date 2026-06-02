---
agent: 'agent'
description: 'Cria Model Eloquent completo com Migration, Factory e Seeder'
tools: ['codebase', 'editFiles']
---
Crie um Model Eloquent para: ${input:recurso:Nome em PascalCase (ex: Product)}

Campos: ${input:campos:Liste os campos com tipo (ex: name:string, price:decimal, status:enum(active,inactive))}
Relações: ${input:relacoes:Descreva as relações (ex: pertence a Category, tem muitos OrderItems)}

Gere:
1. **Model** em `app/Models/${input:recurso}.php`
   - `$fillable` explícito (nunca `$guarded = []`)
   - Casts para tipos corretos (decimal, enum, datetime, json)
   - Scopes para filtros frequentes
   - Relações Eloquent tipadas
   - Atributos computados com `Attribute::make()` (Laravel 11)
   - Soft deletes se fizer sentido para o domínio

2. **Migration** em `database/migrations/`
   - `down()` sempre implementado
   - Índices nas colunas de FK e nas usadas em `where()` frequente
   - UUID como PK: `$table->uuid('id')->primary()`

3. **Factory** em `database/factories/`
   - Faker realista para cada campo
   - States para variações (ex: `->active()`, `->inactive()`)

4. **Seeder** em `database/seeders/`
   - Exemplo com 10 registros via Factory
