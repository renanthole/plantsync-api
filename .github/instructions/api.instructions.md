---
applyTo: "**/Http/**/*.php,**/Actions/**/*.php,**/Services/**/*.php"
---
Toda resposta de API usa a trait `ApiResponse` com envelope padrão.
Status codes: 200 (ok), 201 (created), 204 (no content), 422 (validation), 401 (unauthenticated), 403 (forbidden), 404 (not found).
Nunca exponha IDs inteiros na API; use UUIDs ou HashIds.
Rate limiting: aplique `throttle` em todas as rotas públicas.
Rotas autenticadas por Sanctum: middleware `auth:sanctum`.
Rotas OAuth: middleware `auth:api` (Passport).
Paginação: sempre `->paginate()` em listagens; nunca `->get()` em coleções grandes.
