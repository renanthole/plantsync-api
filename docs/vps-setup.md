# Configuração do Reverb na VPS (plantsync-api)

## Pré-requisitos
- Outro projeto já roda o Reverb na porta **8080** → este projeto usará a porta **8081**
- Nginx com SSL configurado para o domínio da API

---

## 1. Configurar o `.env` de produção

No arquivo `.env` do projeto na VPS, defina:

```env
APP_ENV=production
APP_DEBUG=false
APP_URL=https://seu-dominio.com

BROADCAST_CONNECTION=reverb
QUEUE_CONNECTION=database

# Reverb – cliente (o que o Flutter e o Nginx vêem)
REVERB_APP_ID=plantsync
REVERB_APP_KEY=GERE_UMA_CHAVE_ALEATORIA
REVERB_APP_SECRET=GERE_UM_SECRET_ALEATORIO
REVERB_HOST=seu-dominio.com
REVERB_PORT=443
REVERB_SCHEME=https

# Reverb – servidor interno (porta diferente do outro projeto)
REVERB_SERVER_HOST=0.0.0.0
REVERB_SERVER_PORT=8081
```

> Para gerar chave e secret aleatórios:
> ```bash
> openssl rand -hex 20
> ```

---

## 2. Rodar as migrations e cache

```bash
php artisan migrate --force
php artisan config:cache
php artisan route:cache
php artisan event:cache
```

---

## 3. Bloco Nginx – WebSocket proxy

Dentro do `server` block do domínio da API (já com SSL), adicione:

```nginx
# Rejeita requests HTTP comuns ao endpoint WebSocket (evita TypeError no Reverb)
map $http_upgrade $reverb_upgrade {
    websocket  "Upgrade";
    default    "";
}

# WebSocket – Reverb (plantsync-api na porta 8082)
location /app/ {
    # Bloqueia requisições sem Upgrade: websocket
    if ($http_upgrade != "websocket") {
        return 426 "Upgrade Required";
    }
    proxy_pass             http://127.0.0.1:8082;
    proxy_http_version     1.1;
    proxy_set_header       Upgrade $http_upgrade;
    proxy_set_header       Connection "Upgrade";
    proxy_set_header       Host $host;
    proxy_set_header       X-Real-IP $remote_addr;
    proxy_read_timeout     60s;
    proxy_send_timeout     60s;
}

location /apps/ {
    proxy_pass             http://127.0.0.1:8082;
    proxy_http_version     1.1;
    proxy_set_header       Upgrade $http_upgrade;
    proxy_set_header       Connection "Upgrade";
    proxy_set_header       Host $host;
    proxy_set_header       X-Real-IP $remote_addr;
    proxy_read_timeout     60s;
    proxy_send_timeout     60s;
}
```

Após editar:
```bash
nginx -t && systemctl reload nginx
```

---

## 4. Iniciar o Reverb com Supervisor

Crie o arquivo `/etc/supervisor/conf.d/plantsync-reverb.conf`:

```ini
[program:plantsync-reverb]
command=php /var/www/plantsync-api/artisan reverb:start --host=0.0.0.0 --port=8081 --no-interaction
directory=/var/www/plantsync-api
autostart=true
autorestart=true
user=www-data
redirect_stderr=true
stdout_logfile=/var/www/plantsync-api/storage/logs/reverb.log
stopwaitsecs=10
```

Ative:
```bash
supervisorctl reread
supervisorctl update
supervisorctl start plantsync-reverb
```

Verificar se está rodando:
```bash
supervisorctl status plantsync-reverb
```

---

## 5. Iniciar o worker de filas (para notificações)

Crie `/etc/supervisor/conf.d/plantsync-worker.conf`:

```ini
[program:plantsync-worker]
command=php /var/www/plantsync-api/artisan queue:work --sleep=3 --tries=3 --max-time=3600
directory=/var/www/plantsync-api
autostart=true
autorestart=true
user=www-data
redirect_stderr=true
stdout_logfile=/var/www/plantsync-api/storage/logs/worker.log
stopwaitsecs=10
```

Ative:
```bash
supervisorctl reread
supervisorctl update
supervisorctl start plantsync-worker
```

---

## 6. Verificar funcionamento

Testar se o WebSocket está acessível:
```bash
curl -I https://seu-dominio.com/app/REVERB_APP_KEY?protocol=7&client=js&version=8.0.0&flash=false
```
Deve retornar HTTP 200 ou 101.

---

## Portas em uso na VPS após configuração

| Projeto       | Porta interna | Acesso externo        |
|---------------|---------------|------------------------|
| Outro projeto | 8080          | wss://outro-dominio.com|
| plantsync-api | 8081          | wss://seu-dominio.com  |
