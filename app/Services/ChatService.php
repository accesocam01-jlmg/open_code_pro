<?php
declare(strict_types=1);

namespace App\Services;

final class ChatService
{
    /** @param array<int,array{role:string,content:string}> $messages */
    public static function reply(array $messages): array
    {
        $key = trim((string)(getenv('CHAT_API_KEY') ?: getenv('OPENROUTER_API_KEY') ?: getenv('OPENAI_API_KEY') ?: ''));
        $baseDefault = getenv('OPENROUTER_API_KEY') ? 'https://openrouter.ai/api/v1' : 'https://api.openai.com/v1';
        $base = rtrim((string)(getenv('CHAT_API_BASE') ?: getenv('OPENAI_BASE_URL') ?: $baseDefault), '/');
        $model = trim((string)(getenv('CHAT_MODEL') ?: (getenv('OPENROUTER_API_KEY') ? 'openai/gpt-4o-mini' : 'gpt-4o-mini')));
        if ($key === '') {
            return ['ok'=>false,'error'=>'Chat no configurado. Define CHAT_API_KEY / OPENROUTER_API_KEY en el entorno del servidor (sin guardarla en BD).'];
        }
        $payload = json_encode([
            'model'=>$model,
            'messages'=>array_values($messages),
            'temperature'=>0.2,
            'max_tokens'=>(int)(getenv('CHAT_MAX_TOKENS') ?: 200),
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        $ch = curl_init($base . '/chat/completions');
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER=>true,
            CURLOPT_POST=>true,
            CURLOPT_TIMEOUT=>60,
            CURLOPT_CONNECTTIMEOUT=>10,
            CURLOPT_HTTPHEADER=>[
                'Content-Type: application/json',
                'Authorization: Bearer ' . $key,
            ],
            CURLOPT_POSTFIELDS=>$payload,
        ]);
        $body = curl_exec($ch);
        $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err = curl_error($ch);
        curl_close($ch);
        if ($body === false) return ['ok'=>false,'error'=>'Error de red: '.$err];
        $json = json_decode((string)$body, true);
        if ($status >= 400) {
            $msg = is_array($json) ? ($json['error']['message'] ?? ('HTTP '.$status)) : ('HTTP '.$status);
            return ['ok'=>false,'error'=>'API chat: '.$msg];
        }
        $content = $json['choices'][0]['message']['content'] ?? null;
        if (!is_string($content) || trim($content) === '') {
            return ['ok'=>false,'error'=>'Respuesta vacía del modelo.'];
        }
        return ['ok'=>true,'content'=>$content,'model'=>$json['model'] ?? $model];
    }
}
