<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title') – {{ config('legal.app_name') }}</title>
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            background: #f3f4f6;
            color: #1a1a1a;
            padding: 1.5rem 1rem;
        }
        .card {
            background: #fff;
            border-radius: 12px;
            box-shadow: 0 2px 16px rgba(0,0,0,.08);
            padding: 2rem;
            max-width: 760px;
            margin: 0 auto;
        }
        h1 { font-size: 1.5rem; margin-bottom: .25rem; }
        .updated { font-size: .85rem; color: #6b7280; margin-bottom: 1.5rem; }
        h2 { font-size: 1.1rem; margin: 1.5rem 0 .5rem; }
        p, li { font-size: .95rem; color: #374151; line-height: 1.6; }
        p + p { margin-top: .5rem; }
        ul, ol { padding-left: 1.25rem; margin-top: .25rem; }
        li + li { margin-top: .25rem; }
        a { color: #2563eb; }
        nav { max-width: 760px; margin: 0 auto 1rem; font-size: .9rem; }
        nav a { margin-right: 1rem; }
    </style>
</head>
<body>
<nav>
    <a href="{{ url('/privacidade') }}">Privacidade</a>
    <a href="{{ url('/termos') }}">Termos de uso</a>
    <a href="{{ url('/excluir-conta') }}">Excluir conta</a>
</nav>
<div class="card">
    <h1>@yield('title')</h1>
    <p class="updated">Última atualização: {{ config('legal.last_updated') }}</p>
    @yield('content')
</div>
</body>
</html>
