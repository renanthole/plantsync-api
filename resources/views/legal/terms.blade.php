@extends('legal.layout')

@section('title', 'Termos de Uso')

@section('content')
    <h2>1. O serviço</h2>
    <p>O {{ config('legal.app_name') }} é uma plataforma de gestão de plantões para instituições de saúde. Ela permite consultar escalas, registrar ponto com biometria facial, solicitar trocas, informar indisponibilidades e registrar passagens de plantão. A plataforma é desenvolvida e operada pela {{ config('legal.provider_name') }} (CNPJ {{ config('legal.provider_document') }}).</p>

    <h2>2. Acesso</h2>
    <p>As contas são criadas pela instituição contratante. Você é responsável por manter a sua senha em sigilo e por todas as ações feitas com o seu acesso. Avise a sua instituição imediatamente se suspeitar de uso indevido.</p>

    <h2>3. Registro de ponto</h2>
    <p>O ponto deve ser registrado pessoalmente, no momento e no local do plantão. Tentar registrar ponto por outra pessoa, burlar a verificação facial ou falsificar a localização viola estes termos e pode ter consequências trabalhistas e legais.</p>

    <h2>4. Passagens de plantão</h2>
    <p>As informações clínicas registradas são de responsabilidade do profissional que as inseriu e devem seguir as normas éticas e de sigilo da sua profissão. A função "Reformular com IA" é uma sugestão de texto: revise sempre o resultado antes de enviar a passagem.</p>

    <h2>5. Uso adequado</h2>
    <p>É proibido usar a plataforma para fins ilícitos, tentar acessar dados de outros usuários sem autorização ou interferir no funcionamento do serviço.</p>

    <h2>6. Privacidade</h2>
    <p>O tratamento de dados pessoais segue a nossa <a href="{{ url('/privacidade') }}">Política de Privacidade</a>.</p>

    <h2>7. Encerramento</h2>
    <p>Você pode pedir a exclusão da sua conta a qualquer momento (<a href="{{ url('/excluir-conta') }}">saiba como</a>). A instituição contratante também pode desativar o seu acesso.</p>

    <h2>8. Alterações</h2>
    <p>Estes termos podem ser atualizados. Mudanças relevantes serão comunicadas pelo app.</p>

    <h2>9. Contato</h2>
    <p>Dúvidas sobre estes termos: @include('legal.partials.contact').</p>
@endsection
