# Integração Flutter – Notificações em tempo real via Reverb

## Visão geral

O backend usa o protocolo **Pusher** (compatível com Reverb). Cada usuário se inscreve em um canal privado:

```
private-App.Models.User.{uuid-do-usuario}
```

Quando qualquer notificação é criada no servidor, o evento `notification.new` é emitido nesse canal com os dados da notificação.

---

## 1. Dependência

Adicione ao `pubspec.yaml`:

```yaml
dependencies:
  pusher_channels_flutter: ^2.1.0
```

```bash
flutter pub get
```

---

## 2. Permissões Android

Em `android/app/src/main/AndroidManifest.xml`, confirme que existe:

```xml
<uses-permission android:name="android.permission.INTERNET" />
```

---

## 3. Serviço de WebSocket

Crie `lib/services/realtime_service.dart`:

```dart
import 'dart:convert';
import 'package:pusher_channels_flutter/pusher_channels_flutter.dart';

class RealtimeService {
  static final RealtimeService _instance = RealtimeService._internal();
  factory RealtimeService() => _instance;
  RealtimeService._internal();

  final PusherChannelsFlutter _pusher = PusherChannelsFlutter.getInstance();
  PusherChannel? _channel;

  Future<void> connect({
    required String userId,
    required String token,
  }) async {
    await _pusher.init(
      apiKey: 'REVERB_APP_KEY',         // mesmo valor do .env
      cluster: 'mt1',                    // obrigatório pela lib, ignorado pelo Reverb
      host: 'seu-dominio.com',           // REVERB_HOST
      wsPort: 80,
      wssPort: 443,
      useTLS: true,
      authEndpoint: 'https://seu-dominio.com/api/v1/broadcasting/auth',
      authParams: PusherAuthParams(
        headers: {
          'Authorization': 'Bearer $token',
          'Accept': 'application/json',
        },
      ),
      onError: (message, code, error) {
        // log de erros
      },
    );

    await _pusher.connect();

    _channel = await _pusher.subscribe(
      channelName: 'private-App.Models.User.$userId',
      onEvent: _onEvent,
    );
  }

  void _onEvent(PusherEvent event) {
    if (event.eventName == 'notification.new') {
      final data = jsonDecode(event.data as String) as Map<String, dynamic>;
      // data contém: id, title, message, type, is_read, created_at
      onNotificationReceived?.call(data);
    }
  }

  /// Callback chamado quando uma notificação chega
  void Function(Map<String, dynamic> notification)? onNotificationReceived;

  Future<void> disconnect() async {
    if (_channel != null) {
      await _pusher.unsubscribe(channelName: _channel!.channelName);
    }
    await _pusher.disconnect();
  }
}
```

---

## 4. Conectar após o login

No seu fluxo de autenticação, após obter o token e o id do usuário:

```dart
await RealtimeService().connect(
  userId: user.id,
  token: authToken,
);

RealtimeService().onNotificationReceived = (notification) {
  // Exibir snackbar, atualizar badge, tocar som, etc.
  print('Nova notificação: ${notification['title']}');
};
```

---

## 5. Tipos de notificação (`type`)

| Valor                    | Situação                              |
|--------------------------|---------------------------------------|
| `shift_assigned`         | Plantão atribuído ao colaborador      |
| `shift_cancelled`        | Plantão cancelado                     |
| `unavailability_approved`| Grade de indisponibilidade aprovada   |
| `unavailability_rejected`| Grade de indisponibilidade recusada   |
| `schedule_published`     | Escala publicada                      |
| `payment_processed`      | Pagamento processado                  |
| `reminder`               | Lembrete genérico                     |
| `alert`                  | Alerta geral                          |

---

## 6. Estrutura do payload recebido

```json
{
  "id": "uuid-da-notificacao",
  "title": "Novo Plantão Atribuído",
  "message": "Você recebeu um plantão em 2026-06-01 (Manhã) no setor UTI.",
  "type": "shift_assigned",
  "is_read": false,
  "created_at": "2026-05-29T14:00:00.000000Z"
}
```

---

## 7. Endpoint REST de notificações (já existentes)

| Método | Rota                              | Descrição                        |
|--------|-----------------------------------|----------------------------------|
| GET    | `/api/v1/notifications`           | Listar notificações paginadas    |
| PATCH  | `/api/v1/notifications/{id}/read` | Marcar uma como lida             |
| PATCH  | `/api/v1/notifications/read-all`  | Marcar todas como lidas          |

Parâmetro de filtro: `?is_read=false` para buscar só as não lidas.

---

## 8. Desconectar ao fazer logout

```dart
await RealtimeService().disconnect();
```
