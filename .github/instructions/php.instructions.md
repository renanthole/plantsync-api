applyTo: "**/*.php"

Use PHP 8.3: readonly properties, enums, match expressions, fibers quando aplicável.
Sempre declare `declare(strict_types=1)` no topo.
Injection: use constructor injection; evite service locator.
Exceptions: crie exceptions específicas em `app/Exceptions/`.
Queries Eloquent: prefira scopes a queries inline. Evite N+1 (use `with()`).