<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Redefinição de senha – MovGuard</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background-color: #f4f4f4;
            margin: 0;
            padding: 0;
            color: #333333;
        }
        .container {
            max-width: 600px;
            margin: 40px auto;
            background-color: #ffffff;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 2px 8px rgba(0,0,0,0.08);
        }
        .header {
            background-color: #2e7d32;
            padding: 32px 40px;
            text-align: center;
        }
        .header h1 {
            color: #ffffff;
            margin: 0;
            font-size: 26px;
            letter-spacing: 0.5px;
        }
        .body {
            padding: 32px 40px;
        }
        .body p {
            font-size: 15px;
            line-height: 1.7;
            margin: 0 0 16px;
        }
        .action {
            text-align: center;
            margin: 28px 0;
        }
        .btn {
            display: inline-block;
            padding: 12px 28px;
            border-radius: 6px;
            background-color: #2e7d32;
            color: #ffffff;
            font-size: 15px;
            font-weight: bold;
            text-decoration: none;
        }
        .divider {
            border: none;
            border-top: 1px solid #eeeeee;
            margin: 28px 0;
        }
        .fallback {
            font-size: 13px;
            color: #666666;
            word-break: break-all;
        }
        .footer {
            background-color: #f4f4f4;
            padding: 20px 40px;
            text-align: center;
            font-size: 12px;
            color: #888888;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>Redefinição de senha</h1>
        </div>

        <div class="body">
            <p>Olá, <strong>{{ $user->name }}</strong>!</p>

            <p>
                Você está recebendo este e-mail porque recebemos uma solicitação de
                redefinição de senha para a sua conta.
            </p>

            <div class="action">
                <a href="{{ $url }}" class="btn">Redefinir senha</a>
            </div>

            <p>
                Este link de redefinição de senha expira em {{ $expire }} minutos.
            </p>

            <p>
                Se você não solicitou a redefinição de senha, nenhuma ação é necessária.
            </p>

            <hr class="divider">

            <p class="fallback">
                Se você tiver problemas ao clicar no botão "Redefinir senha", copie e cole
                o endereço abaixo no seu navegador:<br>
                <a href="{{ $url }}">{{ $url }}</a>
            </p>
        </div>

        <div class="footer">
            &copy; {{ date('Y') }} MovGuard &mdash; Este é um e-mail automático, por favor não responda.
        </div>
    </div>
</body>
</html>
