# Instruções — Projeto PHP

Stack: PHP 8.3, Laravel 13, MySQL 8, PostgreSQL, Oracle ou SQLite, Redis.
Arquitetura: Domain-Driven Design. Services ficam em `app/Services`.
Padrão de resposta: responda em português (pt-BR).
Padrões de código: PSR-12. Use `declare(strict_types=1);` em todos os arquivos PHP. Inglês: use inglês para nomes de classes, métodos e variáveis. Use português para mensagens de erro e comentários. Use camelCase para métodos, variáveis e classes. Use conceitos DRY e KISS. Evite código duplicado e complexidade desnecessária. Use injeção de dependência para facilitar testes e manutenção.
Conceitos de domínio: use termos do domínio para nomear classes e métodos. Evite termos genéricos como "Manager" ou "Helper". Use namespaces para organizar o código por contexto de domínio. Exemplo: `App\Services\AuthenticationService` em vez de `App\Services\UserManager`. 
Sempre use type hints estritos. Nunca use `mixed` sem justificativa.
Testes: Somente se solicitados.
Evite comentários óbvios; prefira nomes de métodos auto-explicativos.
Migrações: sempre reversíveis (down() implementado).