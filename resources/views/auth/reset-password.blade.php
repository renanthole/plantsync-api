<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Redefinir senha – PlantSync</title>
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            background: #f3f4f6;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 1rem;
        }
        .card {
            background: #fff;
            border-radius: 12px;
            box-shadow: 0 2px 16px rgba(0,0,0,.08);
            padding: 2rem;
            width: 100%;
            max-width: 420px;
        }
        h1 { font-size: 1.4rem; color: #1a1a1a; margin-bottom: .25rem; }
        p.subtitle { font-size: .9rem; color: #6b7280; margin-bottom: 1.5rem; }
        label { display: block; font-size: .85rem; font-weight: 600; color: #374151; margin-bottom: .4rem; }
        input[type="password"], input[type="email"] {
            width: 100%;
            padding: .6rem .85rem;
            border: 1px solid #d1d5db;
            border-radius: 8px;
            font-size: .95rem;
            margin-bottom: 1rem;
            outline: none;
            transition: border-color .2s;
        }
        input:focus { border-color: #4ade80; }
        .error { color: #dc2626; font-size: .82rem; margin-top: -.7rem; margin-bottom: .8rem; }
        button {
            width: 100%;
            padding: .75rem;
            background: #16a34a;
            color: #fff;
            font-size: 1rem;
            font-weight: 600;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            transition: background .2s;
        }
        button:hover { background: #15803d; }
    </style>
</head>
<body>
<div class="card">
    <h1>Redefinir senha</h1>
    <p class="subtitle">Digite sua nova senha abaixo.</p>

    <form method="POST" action="{{ route('password.update') }}">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">

        <label for="email">E-mail</label>
        <input type="email" id="email" name="email" value="{{ old('email', $email) }}" required autocomplete="email">
        @error('email') <p class="error">{{ $message }}</p> @enderror

        <label for="password">Nova senha</label>
        <input type="password" id="password" name="password" required autocomplete="new-password">
        @error('password') <p class="error">{{ $message }}</p> @enderror

        <label for="password_confirmation">Confirmar nova senha</label>
        <input type="password" id="password_confirmation" name="password_confirmation" required autocomplete="new-password">

        <button type="submit">Redefinir senha</button>
    </form>
</div>
</body>
</html>
