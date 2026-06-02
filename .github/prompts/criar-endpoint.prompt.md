---
agent: 'agent'
description: 'Cria um endpoint completo: Route, FormRequest, Controller, Service, Repository, Resource, DTO e teste'
tools: ['codebase', 'editFiles', 'search']
---
Crie um endpoint completo para: ${input:descricao:Descreva o endpoint (ex: listar produtos paginados com filtro por categoria)}

Método HTTP: ${input:metodo:GET, POST, PUT, PATCH ou DELETE}
Recurso: ${input:recurso:Nome do recurso em PascalCase (ex: Product)}
Auth: ${input:auth:sanctum, passport, public ou ambos}

Gere na seguinte ordem:
1. **DTO** em `app/DTOs/${input:recurso}/` com propriedades readonly
2. **Form Request** em `app/Http/Requests/${input:recurso}/` com regras de validação
3. **Repository** em `app/Repositories/${input:recurso}Repository.php` (interface + implementação)
4. **Service** em `app/Services/${input:recurso}Service.php` usando o Repository
5. **Action** em `app/Actions/${input:recurso}/` com lógica isolada (se aplicável)
6. **API Resource** em `app/Http/Resources/${input:recurso}Resource.php`
7. **Controller** em `app/Http/Controllers/Api/${input:recurso}Controller.php` delegando ao Service
8. **Rota** no arquivo de rotas correto (`routes/api.php`)
9. **Teste Pest** em `tests/Feature/Api/${input:recurso}/`

Regras:
- Controller só chama Service; nunca acessa Repository ou Model diretamente
- Service só conhece Repository e dispara Events/Jobs se necessário
- DTO é imutável (propriedades readonly); nunca é um array
- Resource transforma o Model/DTO; nunca expõe campos desnecessários
- Resposta usa trait ApiResponse: `$this->successResponse($data, 'Mensagem')`
- IDs expostos na API usem UUID (`$table->uuid('id')->primary()`)
