---
name: laravel-api-patterns
description: Padrões arquiteturais completos da API Laravel: DTO, Repository, Service, Action, Resource e envelope de resposta
---

## Envelope de resposta padrão

Toda resposta usa a trait `ApiResponse`:

```php
return $this->successResponse($resource, 'Produto criado com sucesso.', 201);
return $this->noContentResponse();
return $this->errorResponse('Estoque insuficiente.', 422);
```

Estrutura JSON retornada:
```json
{
  "data": { ... },
  "message": "Produto criado com sucesso.",
  "errors": null
}
```

---

## DTO canônico

```php
final readonly class CreateProductDTO
{
    public function __construct(
        public string $name,
        public int    $priceInCents,
        public string $categoryUuid,
        public ProductStatus $status,
    ) {}

    public static function fromRequest(StoreProductRequest $request): self
    {
        return new self(
            name:         $request->string('name')->trim()->value(),
            priceInCents: (int) ($request->float('price') * 100),
            categoryUuid: $request->string('category_uuid')->value(),
            status:       ProductStatus::from($request->string('status')->value()),
        );
    }
}
```

---

## Repository canônico

```php
interface ProductRepositoryInterface
{
    public function findByUuid(string $uuid): Product;
    public function paginate(int $perPage, array $filters): LengthAwarePaginator;
    public function create(CreateProductDTO $dto): Product;
    public function update(Product $product, UpdateProductDTO $dto): Product;
    public function delete(Product $product): void;
}

final class EloquentProductRepository implements ProductRepositoryInterface
{
    public function findByUuid(string $uuid): Product
    {
        return Product::where('uuid', $uuid)->firstOrFail();
    }

    public function paginate(int $perPage, array $filters): LengthAwarePaginator
    {
        return Product::query()
            ->with(['category'])
            ->when($filters['status'] ?? null, fn($q, $v) => $q->where('status', $v))
            ->when($filters['search'] ?? null, fn($q, $v) => $q->where('name', 'like', "%{$v}%"))
            ->latest()
            ->paginate($perPage);
    }
}
```

Binding no `AppServiceProvider`:
```php
$this->app->bind(ProductRepositoryInterface::class, EloquentProductRepository::class);
```

---

## Service canônico

```php
final class ProductService
{
    public function __construct(
        private readonly ProductRepositoryInterface $repository,
    ) {}

    public function create(CreateProductDTO $dto): Product
    {
        $product = $this->repository->create($dto);
        event(new ProductCreated($product));
        return $product;
    }
}
```

---

## Action canônica

```php
final class CreateProductAction
{
    public function __construct(
        private readonly ProductRepositoryInterface $repository,
        private readonly CategoryRepositoryInterface $categoryRepository,
    ) {}

    public function handle(CreateProductDTO $dto): Product
    {
        $category = $this->categoryRepository->findByUuid($dto->categoryUuid);
        $product  = $this->repository->create($dto);
        dispatch(new SyncProductToSearchIndex($product->uuid));
        return $product;
    }
}
```

---

## Controller canônico

```php
final class ProductController extends Controller
{
    use ApiResponse;

    public function __construct(
        private readonly ProductService $service,
    ) {}

    public function store(StoreProductRequest $request): JsonResponse
    {
        $dto     = CreateProductDTO::fromRequest($request);
        $product = $this->service->create($dto);

        return $this->successResponse(
            new ProductResource($product),
            'Produto criado com sucesso.',
            201,
        );
    }
}
```

---

## API Resource canônico

```php
final class ProductResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'uuid'       => $this->uuid,
            'name'       => $this->name,
            'price'      => $this->price_in_cents,
            'status'     => $this->status->value,
            'category'   => new CategoryResource($this->whenLoaded('category')),
            'created_at' => $this->created_at->toISOString(),
            'updated_at' => $this->updated_at->toISOString(),
        ];
    }
}
```

---

## Paginação para o Flutter

```php
public function index(IndexProductRequest $request): JsonResponse
{
    $products = $this->service->paginate(
        perPage: $request->integer('per_page', 15),
        filters: $request->only(['status', 'search', 'category_uuid']),
    );

    return $this->successResponse(
        ProductResource::collection($products)->response()->getData(),
    );
}
```

JSON retornado:
```json
{
  "data": [ { ... }, { ... } ],
  "meta": {
    "current_page": 1,
    "last_page": 5,
    "per_page": 15,
    "total": 73
  },
  "links": {
    "first": "...", "last": "...", "prev": null, "next": "..."
  }
}
```
