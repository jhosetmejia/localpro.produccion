<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'mailgun' => [
        'domain' => env('MAILGUN_DOMAIN'),
        'secret' => env('MAILGUN_SECRET'),
        'endpoint' => env('MAILGUN_ENDPOINT', 'api.mailgun.net'),
        'scheme' => 'https',
    ],

    'postmark' => [
        'token' => env('POSTMARK_TOKEN'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    // Cobro de planes de LocalPro con Wompi (Colombia). Llaves en el panel de Wompi > Desarrolladores.
    // Facebook e Instagram para "Mis redes" (app de Meta de LocalPro)
    'meta' => [
        'app_id' => env('META_APP_ID'),
        'app_secret' => env('META_APP_SECRET'),
        'verify_token' => env('META_VERIFY_TOKEN'),
        'config_id' => env('META_CONFIG_ID'),
        'version' => env('META_GRAPH_VERSION', 'v24.0'),
        // true cuando la app de Meta ya está publicada (modo en vivo); mientras no, Meta no avisa en tiempo real los mensajes de los clientes
        'en_vivo' => (bool) env('META_EN_VIVO', false),
    ],

    // YouTube para "Mis redes" (proyecto de Google Cloud de LocalPro con YouTube Data API v3).
    // También se pueden poner desde Admin → Planes y cobros (tienen prioridad las del panel).
    'youtube' => [
        'client_id' => env('YOUTUBE_CLIENT_ID'),
        'client_secret' => env('YOUTUBE_CLIENT_SECRET'),
    ],

    'wompi' => [
        'public_key' => env('WOMPI_PUBLIC_KEY'),
        'private_key' => env('WOMPI_PRIVATE_KEY'),
        'integrity_secret' => env('WOMPI_INTEGRITY_SECRET'),
        'events_secret' => env('WOMPI_EVENTS_SECRET'),
    ],

    // Giro 360: código que da el operador después de cobrar (del tercer video en adelante)
    'giro360' => [
        'codigo' => env('GIRO360_CODIGO', '360pasto'),
    ],

    // Asistente IA de la página (Groq, gratis): la misma llave sirve para LocalProo, PFN y NES
    'groq' => [
        'key' => env('GROQ_API_KEY'),
        'model' => env('GROQ_MODEL', 'openai/gpt-oss-120b'),
        'model_respaldo' => env('GROQ_MODEL_RESPALDO', 'openai/gpt-oss-20b'),
        'max_dia' => (int) env('GROQ_MAX_DIA', 900),
    ],

    // 2026-11-30: Centro de control (/admin/centro) → ECO (carismatrade.com). Misma clave que CENTRO_LP_SECRETO del .env de ECO.
    'centro' => [
        'eco' => env('LPCHAT_SECRETO_ECO'),
    ],

];
