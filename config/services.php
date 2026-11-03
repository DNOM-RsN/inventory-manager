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
        'token' => env('POSTMARK_TOKEN'),
    ],

    'resend' => [
        'key' => env('RESEND_KEY'),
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

    // Token secreto para autenticar el microservicio del bot de WhatsApp
    'bot' => [
        'api_token' => env('BOT_API_TOKEN'),
        'url' => env('BOT_MICROSERVICE_URL', 'http://127.0.0.1:3000'),
    ],

    // Configuración del Agente de Inteligencia Artificial para WhatsApp CRM
    'whatsapp_ai' => [
        'enabled' => env('WHATSAPP_AI_ENABLED', false),
        'provider' => env('WHATSAPP_AI_PROVIDER', 'openai'), // openai, gemini, ollama, openrouter, joingonka, none
        'api_key' => env('WHATSAPP_AI_API_KEY'),
        'model' => env('WHATSAPP_AI_MODEL', 'gpt-4o-mini'),
        'ollama_url' => env('WHATSAPP_AI_OLLAMA_URL', 'http://127.0.0.1:11434'),
        'system_prompt' => env('WHATSAPP_AI_SYSTEM_PROMPT', 'Eres un asistente virtual amable, conciso y profesional del área de atención al cliente y soporte de la empresa.'),
        'knowledge_base' => env('WHATSAPP_AI_KNOWLEDGE_BASE', ''),
    ],

];
