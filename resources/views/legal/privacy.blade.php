@extends('legal.layout')

@section('title', 'Política de Privacidade')

@section('content')
    <p>Esta política explica como o {{ config('legal.app_name') }} trata dados pessoais, em conformidade com a Lei Geral de Proteção de Dados (Lei nº 13.709/2018 — LGPD).</p>

    <h2>1. Quem trata os seus dados</h2>
    <p>O {{ config('legal.app_name') }} é uma plataforma de gestão de plantões usada por instituições de saúde. A instituição que contratou a plataforma e cadastrou o seu acesso é a <strong>controladora</strong> dos seus dados: é ela quem decide para que eles são usados.</p>
    <p>A {{ config('legal.provider_name') }} (CNPJ {{ config('legal.provider_document') }}) desenvolve e opera a plataforma e atua como <strong>operadora</strong>, tratando os dados apenas conforme as instruções da instituição contratante.</p>

    <h2>2. Dados que coletamos</h2>
    <ul>
        <li><strong>Cadastro:</strong> nome, e-mail, telefone, CPF, número de registro profissional, especialidade, tipo de contrato e valores de plantão.</li>
        <li><strong>Biometria facial:</strong> uma foto de referência do seu rosto e o modelo facial gerado a partir dela, usados para confirmar a sua identidade no registro de ponto. As fotos tiradas em cada check-in/check-out servem só para essa comparação e são descartadas logo depois.</li>
        <li><strong>Localização:</strong> as coordenadas do aparelho no momento do check-in e do check-out. O app não acompanha a sua localização em segundo plano.</li>
        <li><strong>Escalas e ponto:</strong> plantões, horários de entrada e saída, justificativas, indisponibilidades e trocas de plantão.</li>
        <li><strong>Passagens de plantão:</strong> as informações que você registra para a equipe seguinte, que podem incluir nome e leito de pacientes e dados clínicos.</li>
        <li><strong>Dados técnicos:</strong> identificador para notificações push, endereço IP e modelo do aparelho no login, e relatórios de falhas do app (dados do erro e do aparelho, sem nome, e-mail ou CPF), usados para corrigir problemas.</li>
    </ul>

    <h2>3. Para que usamos os dados e com qual base legal</h2>
    <ul>
        <li><strong>Escala, ponto e pagamento dos plantões</strong> — execução do contrato e cumprimento de obrigações legais e trabalhistas (LGPD, art. 7º, II e V).</li>
        <li><strong>Biometria facial</strong> — com o seu consentimento específico, pedido no app antes do cadastro do rosto (art. 11, I). Você pode revogá-lo a qualquer momento; nesse caso o ponto passa a ser registrado sem biometria, conforme as regras da sua instituição.</li>
        <li><strong>Localização no ponto</strong> — legítimo interesse da instituição em comprovar onde o ponto foi registrado e prevenir fraudes (art. 7º, IX).</li>
        <li><strong>Dados de pacientes nas passagens de plantão</strong> — tutela da saúde, em procedimento realizado por profissionais de saúde (art. 11, II, f).</li>
        <li><strong>Notificações</strong> — avisos de escala, trocas e lembretes de plantão.</li>
    </ul>
    <p>Não vendemos dados pessoais e não os usamos para publicidade.</p>

    <h2>4. Com quem compartilhamos</h2>
    <p>Usamos prestadores de serviço que tratam os dados em nosso nome, sob contrato:</p>
    <ul>
        <li><strong>Amazon Web Services (AWS)</strong> — hospedagem, armazenamento da foto de referência e reconhecimento facial (Amazon Rekognition).</li>
        <li><strong>Google Firebase</strong> — envio de notificações push e relatórios de falhas do app (Firebase Crashlytics).</li>
        <li><strong>OpenAI</strong> — somente quando você toca em "Reformular com IA" numa passagem de plantão. Nesse caso, apenas o texto do item é enviado para ser reescrito; nome e leito do paciente não são enviados. O app pede a sua autorização antes do primeiro uso.</li>
    </ul>
    <p>Alguns desses prestadores processam dados fora do Brasil. Essas transferências seguem o art. 33 da LGPD, com cláusulas contratuais que garantem um nível de proteção adequado.</p>
    <p>Os dados também podem ser compartilhados com autoridades quando a lei exigir.</p>

    <h2>5. Por quanto tempo guardamos</h2>
    <ul>
        <li><strong>Fotos de verificação do ponto:</strong> descartadas logo após a comparação.</li>
        <li><strong>Biometria de referência:</strong> até você revogar o consentimento, pedir a exclusão da conta ou deixar a instituição.</li>
        <li><strong>Registros de ponto, escalas e passagens de plantão:</strong> pelo prazo exigido pela legislação trabalhista, previdenciária e sanitária. Depois disso, são eliminados ou anonimizados.</li>
    </ul>

    <h2>6. Seus direitos</h2>
    <p>Você pode pedir a confirmação de que tratamos seus dados, acesso, correção, anonimização, portabilidade e eliminação, além de informações sobre compartilhamento e a revogação do consentimento (LGPD, art. 18).</p>
    <p>Para exercer esses direitos, fale conosco @include('legal.partials.contact'). Para excluir a sua conta, veja <a href="{{ url('/excluir-conta') }}">como excluir sua conta</a>.</p>
    <p>Você também pode registrar uma reclamação na Autoridade Nacional de Proteção de Dados (ANPD).</p>

    <h2>7. Segurança</h2>
    <p>Os dados trafegam por conexões criptografadas (HTTPS). O acesso é protegido por senha, os perfis de colaborador e administrador têm permissões diferentes e as credenciais ficam armazenadas de forma segura no aparelho.</p>

    <h2>8. Crianças e adolescentes</h2>
    <p>O {{ config('legal.app_name') }} é destinado a profissionais maiores de 18 anos e não coleta intencionalmente dados de menores.</p>

    <h2>9. Alterações</h2>
    <p>Podemos atualizar esta política. Quando a mudança for relevante, avisaremos pelo app. A data da última atualização fica no topo desta página.</p>

    <h2>10. Contato</h2>
    <p>Dúvidas sobre privacidade e solicitações do titular: @include('legal.partials.contact').</p>
@endsection
