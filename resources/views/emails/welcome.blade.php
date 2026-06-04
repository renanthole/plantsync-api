<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bem-vindo ao MovGuard!</title>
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
        .section-title {
            font-size: 16px;
            font-weight: bold;
            color: #2e7d32;
            margin: 28px 0 10px;
        }
        .steps {
            background-color: #f9f9f9;
            border-left: 4px solid #2e7d32;
            border-radius: 4px;
            padding: 16px 20px;
            margin-bottom: 20px;
        }
        .steps ol {
            margin: 0;
            padding-left: 20px;
        }
        .steps li {
            font-size: 14px;
            line-height: 1.8;
            color: #444444;
        }
        .download-buttons {
            display: flex;
            gap: 16px;
            flex-wrap: wrap;
            margin: 24px 0;
        }
        .btn {
            display: inline-block;
            padding: 12px 24px;
            border-radius: 6px;
            font-size: 14px;
            font-weight: bold;
            text-decoration: none;
            text-align: center;
        }
        .btn-android {
            background-color: #34a853;
            color: #ffffff;
        }
        .btn-ios {
            background-color: #000000;
            color: #ffffff;
        }
        .divider {
            border: none;
            border-top: 1px solid #eeeeee;
            margin: 28px 0;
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
            <h1>Bem-vindo ao MovGuard!</h1>
        </div>

        <div class="body">
            <p>Olá, <strong>{{ $user->name }}</strong>!</p>

            <p>
                Seu cadastro foi realizado com sucesso. Para começar a usar o aplicativo,
                faça o download em sua loja de aplicativos preferida:
            </p>

            <div class="download-buttons">
                <a href="{{ config('app.store_android_url', '#') }}" class="btn btn-android">
                    &#9654; Google Play (Android)
                </a>
                <a href="{{ config('app.store_ios_url', '#') }}" class="btn btn-ios">
                    &#63743; App Store (iOS)
                </a>
            </div>

            <hr class="divider">

            <p class="section-title">1. Atualize seus dados pessoais</p>
            <div class="steps">
                <ol>
                    <li>Abra o aplicativo e faça login com o e-mail e senha (12345678) cadastrados.</li>
                    <li>Acesse o menu <strong>Perfil</strong> no canto inferior direito.</li>
                    <li>Toque em <strong>Editar dados</strong> e preencha todas as informações solicitadas.</li>
                    <li>Salve as alterações.</li>
                </ol>
            </div>

            <p class="section-title">2. Cadastre sua biometria facial</p>
            <div class="steps">
                <ol>
                    <li>No menu <strong>Perfil</strong>, acesse a opção <strong>Biometria Facial</strong>.</li>
                    <li>Posicione seu rosto dentro da moldura indicada na tela.</li>
                    <li>Mantenha boa iluminação e siga as instruções exibidas.</li>
                    <li>Aguarde a confirmação do cadastro da biometria.</li>
                </ol>
            </div>

            <hr class="divider">

            <p>
                Caso tenha qualquer dúvida ou dificuldade, entre em contato com o suporte da sua unidade.
            </p>

            <p>Seja bem-vindo(a) à equipe!</p>
        </div>

        <div class="footer">
            &copy; {{ date('Y') }} MovGuard &mdash; Este é um e-mail automático, por favor não responda.
        </div>
    </div>
</body>
</html>
