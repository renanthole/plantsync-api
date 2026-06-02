agent: 'agent'
description: 'Cria um Controller Laravel completo com CRUD'
---
Crie um Controller Laravel para o recurso: ${input:recurso:Nome do recurso (ex: Product, Order)}

Siga estas regras:
- Herda de `App\Http\Controllers\Controller`
- Métodos: index, store, show, update, destroy
- Injete o Service correspondente via constructor
- Use Form Requests para store e update
- Retorne `JsonResponse` com status codes corretos (200, 201, 204, 404, 422)
- Docblocks apenas no cabeçalho da classe
- Sem lógica de negócio no controller; delegue tudo ao Service

Gere também:
1. O Service (`app/Services/${input:recurso}Service.php`)
2. As Form Requests (Store e Update em `app/Http/Requests/${input:recurso}/`)