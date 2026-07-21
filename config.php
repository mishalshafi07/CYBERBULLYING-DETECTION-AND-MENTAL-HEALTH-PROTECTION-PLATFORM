<?php
function env_value(string $key, ?string $default = null): ?string
{
    $value = getenv($key);
    return $value === false ? $default : $value;
}

$config = [
    'db' => [
        'host' => env_value('DB_HOST', 'sakura.proxy.rlwy.net'),
        'port' => env_value('DB_PORT', '59341'),
        'name' => env_value('DB_NAME', 'railway'),
        'user' => env_value('DB_USER', 'root'),
        'pass' => env_value('DB_PASS', ''),
    ],
    'neural_engine_url' => rtrim(
        env_value(
            'NEURAL_ENGINE_URL',
            getenv('VERCEL')
            ? 'https://' . $_SERVER['HTTP_HOST'] . '/api'
            : 'http://localhost:5000'
        ),
        '/'
    ),
    'gemini_api_key' => env_value('GEMINI_API_KEY', ''),
    'gemini_model' => env_value('GEMINI_MODEL', 'gemini-flash-latest'),
];
?>