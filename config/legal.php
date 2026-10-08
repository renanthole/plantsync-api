<?php

/*
| Dados exibidos nas páginas públicas exigidas pelas lojas (política de
| privacidade, termos de uso e exclusão de conta).
*/

return [
    'app_name'          => 'MovGuard',
    'provider_name'     => env('LEGAL_PROVIDER_NAME', 'RTHDev'),
    'provider_document' => env('LEGAL_PROVIDER_DOCUMENT', '56.688.978/0001-42'),
    // Canal do titular/encarregado (LGPD art. 41). Obrigatório em produção.
    'contact_email'     => env('PRIVACY_CONTACT_EMAIL'),
    'last_updated'      => '08/10/2026',
];
