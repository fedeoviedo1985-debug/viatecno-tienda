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

    'postmark' => [
        'key' => env('POSTMARK_API_KEY'),
    ],

    'resend' => [
        'key' => env('RESEND_API_KEY'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    // Token compartido con el AGENTE LAN (puente Tango↔web). Mismo valor en el
    // agente y en la web. Si está vacío, la API del agente rechaza todo.
    'agente' => [
        'token'   => env('AGENTE_LAN_TOKEN'),
        // URL de la web a la que el agente le pega (VPS en prod; local para probar).
        'web_url' => env('AGENTE_WEB_URL'),
        // Opcional: forzar la resolución del host de web_url a esta IP (cuando la PC del
        // agente resuelve el dominio al server viejo por caché DNS). Vacío = resolución normal.
        'resolve_ip' => env('AGENTE_RESOLVE_IP'),
    ],

    // Avisos de pedidos nuevos al equipo. CADA canal se PRENDE solo si tiene sus
    // datos: si están vacíos, no se manda nada (queda "armado pero apagado" hasta
    // cargar las casillas de Hostinger / el bot de Telegram). El aviso al vendedor
    // del cliente sale a su email (User.email), aparte de estas casillas fijas.
    'avisos' => [
        'emails'         => array_values(array_filter(array_map('trim', explode(',', (string) env('AVISOS_EMAILS', ''))))),
        'telegram_token' => env('AVISOS_TELEGRAM_TOKEN'),
        'telegram_chat'  => env('AVISOS_TELEGRAM_CHAT'),
    ],

];
