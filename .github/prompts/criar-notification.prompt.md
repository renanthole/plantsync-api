---
agent: 'agent'
description: 'Cria Notification multicanal (push FCM, email, database)'
tools: ['codebase', 'editFiles']
---
Crie uma Notification para: ${input:descricao:Descreva o evento (ex: pedido aprovado, pagamento recebido)}
Canais: ${input:canais:push (FCM), email, database — informe quais}
Recurso relacionado: ${input:recurso:Nome em PascalCase}

Gere em `app/Notifications/`:

Para canal **push (FCM)**:
- Método `toFcm()` com `title`, `body` e `data`
- `data` deve conter: `type`, `resource_uuid`, `screen` (para deep link no Flutter via GoRouter)

Para canal **email**:
- Markdown Mailable em `resources/views/emails/`
- Assunto descritivo e localizado (pt-BR)

Para canal **database**:
- Array com `type`, `message`, `resource_uuid` e `read_at: null`
- Usado para histórico de notificações no app

Inclua também:
- Disparo no evento/action correspondente com `$user->notify()`
- Teste com `Notification::fake()` + assert sent
