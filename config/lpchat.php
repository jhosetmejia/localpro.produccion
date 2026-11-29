<?php

// 2026-11-17 (Jhoset): LP Chat (LocalProChat). Sistemas conectados que pueden entrar a sus usuarios
// con un enlace firmado (sin registrarse) y mandar sus perfiles a "Conocer gente".
// La misma clave va en el .env del otro sistema (LPCHAT_SECRETO).
return [
    'origenes' => [
        'pfn' => ['nombre' => 'Pasto Fight Night', 'secreto' => env('LPCHAT_SECRETO_PFN'), 'volver' => 'https://pastofightnight.com'],
        'nes' => ['nombre' => 'Nariño ExpoShow', 'secreto' => env('LPCHAT_SECRETO_NES'), 'volver' => 'https://narinoexposhow.com'],
    ],
    // 2026-11-24 (Jhoset): nombre con el que sale la cuenta del administrador (la misma de NES y PFN) en LP Chat.
    'admin_nombre' => env('LPCHAT_ADMIN_NOMBRE', 'Jhoset Mejía'),
    // 2026-11-28 (Jhoset): servidor TURN propio (coturn en el VPS) para que las llamadas funcionen con datos móviles.
    // Lo deja listo deploy/activar-llamadas.sh (orden "activar-llamadas"). Sin esto las llamadas usan solo STUN gratis.
    'turn_url' => env('LPCHAT_TURN_URL'),
    'turn_secret' => env('LPCHAT_TURN_SECRET'),
    // 2026-11-29 (Jhoset): asistentes de otros sistemas (App\Support\LpChatBots). Lo que les escriben se manda firmado a "url"
    // y lo que contestan se publica como su cuenta. Sin secreto quedan quietos. La misma clave va en el .env de ECO (CHATBOT_LPCHAT_SECRETO).
    'bots' => [
        'moviservice' => [
            'nombre' => 'Moviservice Garantía Total',
            'usuario' => 'moviservice',
            'etiqueta' => 'Asistente · Garantía Total',
            'bio' => 'Activa tu Garantía Total, consulta tu garantía o reporta un daño en tus llantas.',
            'url' => env('LPCHAT_BOT_MOVISERVICE_URL', 'https://carismatrade.com/api/chatbot/lpchat'),
            'secreto' => env('LPCHAT_BOT_MOVISERVICE_SECRETO'),
        ],
    ],
    // Máximo de mensajes que alguien puede mandar mientras su solicitud no ha sido aceptada
    'max_solicitud' => 3,
    // Plan Pro: saluda hasta 100 personas nuevas al día en Conocer gente (gratis: 5)
    'pro' => [
        'precio' => 5000,
        'limite' => 100,
        'dias' => 30,
        'nequi' => env('LPCHAT_NEQUI', '304 263 4953'),
        'whatsapp' => env('LPCHAT_WHATSAPP', '573042634953'),
    ],
];
