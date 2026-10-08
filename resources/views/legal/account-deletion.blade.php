@extends('legal.layout')

@section('title', 'Excluir sua conta')

@section('content')
    <p>Você pode pedir a exclusão da sua conta do {{ config('legal.app_name') }} e dos dados associados a ela.</p>

    <h2>Pelo aplicativo</h2>
    <ol>
        <li>Abra o {{ config('legal.app_name') }} e faça login.</li>
        <li>Toque em <strong>Configurações</strong>.</li>
        <li>Toque em <strong>Excluir minha conta</strong> e confirme.</li>
    </ol>

    <h2>Sem acesso ao aplicativo</h2>
    <p>Envie o pedido @include('legal.partials.contact'), informando o e-mail cadastrado. Vamos confirmar que o pedido é seu antes de prosseguir.</p>

    <h2>O que acontece depois do pedido</h2>
    <ul>
        <li><strong>Na hora:</strong> o seu acesso é desativado em todos os aparelhos, e a sua biometria facial (foto de referência e modelo facial) é apagada.</li>
        <li><strong>Em até 30 dias:</strong> a instituição conclui a exclusão da conta e dos dados cadastrais (telefone, CPF, registro profissional e notificações).</li>
        <li><strong>Mantidos pelo prazo legal:</strong> registros de ponto, escalas e passagens de plantão, que a instituição precisa guardar por obrigação trabalhista, previdenciária e sanitária. Depois desse prazo, são eliminados ou anonimizados.</li>
    </ul>

    <p>Mais detalhes na nossa <a href="{{ url('/privacidade') }}">Política de Privacidade</a>.</p>
@endsection
