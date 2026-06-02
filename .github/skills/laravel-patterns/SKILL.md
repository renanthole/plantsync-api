name: laravel-patterns
description: Padrões arquiteturais e convenções Laravel usados neste projeto
---

## Estrutura de Service

Todos os Services herdam de `App\Services\BaseService`.
Services ficam em `app/Services/<Dominio>/`.

Exemplo canônico:
```php
final class ProductService extends BaseService
{
    public function __construct(
        private readonly ProductRepository $repository,
        private readonly CacheService $cache,
    ) {}

    public function findById(int $id): Product
    {
        return $this->cache->remember(
            key: "product:{$id}",
            ttl: 3600,
            callback: fn() => $this->repository->findOrFail($id)
        );
    }
}
```

## Estrutura de Repository

Repositories ficam em `app/Repositories/`.
Interface em `app/Repositories/Contracts/`.
Binding no `AppServiceProvider`.

## Tratamento de Erros

Exceptions customizadas em `app/Exceptions/`.
Sempre extendem `DomainException` ou `RuntimeException`.
Handler em `app/Exceptions/Handler.php` trata e formata para JSON.