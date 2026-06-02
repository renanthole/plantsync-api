---
name: auth-patterns
description: Padrões de autenticação Sanctum (mobile) e Passport (OAuth) neste projeto
---

## Sanctum — Login do app Flutter

```php
// routes/api.php
Route::post('/auth/login',    [AuthController::class, 'login']);
Route::post('/auth/register', [AuthController::class, 'register']);

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/auth/logout',     [AuthController::class, 'logout']);
    Route::post('/auth/logout-all', [AuthController::class, 'logoutAll']);
    Route::get('/auth/me',          [AuthController::class, 'me']);
});
```

```php
public function login(LoginRequest $request): JsonResponse
{
    $user = User::where('email', $request->email)->firstOrFail();

    if (! Hash::check($request->password, $user->password)) {
        throw ValidationException::withMessages([
            'email' => ['Credenciais inválidas.'],
        ]);
    }

    $token = $user->createToken(
        name:      $request->device_name ?? 'mobile',
        abilities: ['*'],
        expiresAt: now()->addDays(30),
    )->plainTextToken;

    return $this->successResponse([
        'token' => $token,
        'user'  => new UserResource($user),
    ], 'Login realizado com sucesso.');
}

public function logout(Request $request): JsonResponse
{
    $request->user()->currentAccessToken()->delete();
    return $this->noContentResponse();
}

public function logoutAll(Request $request): JsonResponse
{
    $request->user()->tokens()->delete();
    return $this->noContentResponse();
}
```

---

## Passport — OAuth para integrações

```php
// Guard api usa Passport (config/auth.php)
'api' => ['driver' => 'passport', 'provider' => 'users'],

// Rota protegida por Passport
Route::middleware('auth:api')->group(function () {
    Route::get('/oauth/resource', [OAuthResourceController::class, 'index']);
});
```

Scopes Passport:
```php
// AppServiceProvider::boot()
Passport::tokensCan([
    'read-products'  => 'Ler produtos',
    'write-products' => 'Criar e editar produtos',
    'read-orders'    => 'Ler pedidos',
]);
```

Verificar scope:
```php
$request->user()->tokenCan('write-products');
// ou via middleware:
Route::middleware(['auth:api', 'scope:write-products'])->...
```

---

## Diferença de guards no projeto

| Situação                        | Guard    | Middleware        |
|---------------------------------|----------|-------------------|
| App Flutter (login/token)       | sanctum  | `auth:sanctum`    |
| OAuth third-party               | passport | `auth:api`        |
| Admin web (Livewire)            | web      | `auth`            |
| Rotas públicas da API           | —        | `throttle:60,1`   |

---

## Notificações Push (FCM) para Flutter

```php
final class OrderApprovedNotification extends Notification
{
    public function __construct(
        private readonly Order $order,
    ) {}

    public function via(object $notifiable): array
    {
        return ['database', 'fcm'];
    }

    public function toFcm(object $notifiable): array
    {
        return [
            'title' => 'Pedido aprovado!',
            'body'  => "Seu pedido #{$this->order->number} foi aprovado.",
            'data'  => [
                'type'          => 'order_approved',
                'resource_uuid' => $this->order->uuid,
                'screen'        => 'order_detail', // deep link GoRouter
            ],
        ];
    }

    public function toDatabase(object $notifiable): array
    {
        return [
            'type'          => 'order_approved',
            'message'       => "Pedido #{$this->order->number} aprovado.",
            'resource_uuid' => $this->order->uuid,
            'read_at'       => null,
        ];
    }
}
```

O app Flutter usa `data.screen` + `data.resource_uuid` para navegar via GoRouter.
