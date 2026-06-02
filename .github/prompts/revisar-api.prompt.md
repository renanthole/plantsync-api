---
agent: 'agent'
description: 'Revisa endpoint de API focado em segurança, performance e compatibilidade com Flutter'
tools: ['codebase', 'search']
---
Revise o endpoint ou arquivo: ${input:alvo:Caminho do arquivo ou rota (ex: app/Http/Controllers/Api/ProductController.php)}

Verifique obrigatoriamente:

**Segurança**
- Autenticação presente e correta (sanctum/passport)
- Autorização via Policy (não lógica inline no controller)
- Mass assignment protegido (`$fillable` explícito)
- IDs inteiros não expostos na resposta
- Inputs via Form Request (nunca `$request->all()` direto)
- Rate limiting na rota

**Performance**
- N+1 queries (relações sem `with()`)
- Paginação em listagens (nunca `->get()` sem limite)
- Cache em consultas pesadas e repetitivas
- Índices de DB para os filtros usados

**Padrões do projeto**
- Controller delega ao Service (sem lógica de negócio no controller)
- Resposta usa envelope padrão `{ data, message }`
- Datas em ISO 8601

**Compatibilidade com Flutter**
- Estrutura JSON consistente (sem tipos variáveis para o mesmo campo)
- Campos opcionais sempre presentes (mesmo que null)
- Paginação com metadados: `current_page`, `last_page`, `per_page`, `total`

Para cada problema: severidade (BLOCKER / ATENÇÃO / MELHORIA), localização e correção sugerida.
