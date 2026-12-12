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
    // 2026-11-29 (Jhoset): asistentes de otros sistemas (ver App\Support\LpChatBots). Se les escribe en localproo.com/chat/<clave>.
    // El secreto va en el .env o se crea solo (lo ve el súper admin en /chat/bots/admin) y el mismo va en el otro sistema.
    'bots' => [
        // 2026-12-12 (Jhoset): cuenta oficial de LocalPro (patrocinador de PFN/NES). La atiende la IA de LocalPro (App\Support\LpChatVendedora).
        'localpro' => [
            'nombre' => 'LocalPro',
            'bio' => 'Software para tu negocio: caja, inventario, facturación DIAN, tienda en línea y más. ¡Escríbenos!',
            'etiqueta' => 'Software para negocios · Patrocinador PFN y NES',
            'usuario' => 'localpro',
            'email' => 'chat@localproo.com',
            'foto' => resource_path('lpchat/localpro-logo.png'),
            'interno' => true,
        ],
        'moviservice' => [
            'nombre' => 'Moviservice Garantía Total',
            'bio' => 'Activa tu Garantía Total, consulta cómo va o reporta un daño en tus llantas.',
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
