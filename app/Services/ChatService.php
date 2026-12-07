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
        $model = trim((string)(getenv('CHAT_MODEL') ?: (getenv('OPENROUTER_API_KEY') ? 'openrouter/auto' : 'gpt-4o-mini')));
        if ($key === '') {
            return ['ok'=>false,'error'=>'Chat no configurado. Define CHAT_API_KEY / OPENROUTER_API_KEY en el entorno del servidor (sin guardarla en BD).'];
        }

        $fallbacks = array_values(array_filter(array_map('trim', explode(',', (string)(getenv('CHAT_FALLBACK_MODELS') ?: 'openrouter/free,meta-llama/llama-3.2-3b-instruct:free,google/gemma-3-4b-it:free,mistralai/mistral-7b-instruct:free')))));
        $models = array_values(array_unique(array_merge([$model], $fallbacks)));
        $maxTokens = (int)(getenv('CHAT_MAX_TOKENS') ?: 120);
        $lastError = null;

        foreach ($models as $m) {
            $payload = json_encode([
                'model'=>$m,
                'messages'=>array_values($messages),
                'temperature'=>0.2,
                'max_tokens'=>$maxTokens,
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
            if ($body === false) { $lastError = 'Error de red: '.$err; continue; }
            $json = json_decode((string)$body, true);
            if ($status >= 400) {
                $msg = is_array($json) ? ($json['error']['message'] ?? ('HTTP '.$status)) : ('HTTP '.$status);
                $lastError = 'API chat: '.$msg;
                $lower = mb_strtolower((string)$msg);
                // retry on quota/credits/rate limit/model unavailable
                if (str_contains($lower,'credit') || str_contains($lower,'token') || str_contains($lower,'rate limit') || str_contains($lower,'quota') || str_contains($lower,'not a valid model') || str_contains($lower,'no endpoints') || str_contains($lower,'temporarily') || str_contains($lower,'unavailable') || str_contains($lower,'provider returned error')) {
                    continue;
                }
                return ['ok'=>false,'error'=>$lastError,'model'=>$m];
            }
            $content = $json['choices'][0]['message']['content'] ?? null;
            if (!is_string($content) || trim($content) === '') {
                $lastError = 'Respuesta vacía del modelo.';
                continue;
            }
            return ['ok'=>true,'content'=>$content,'model'=>is_string($json['model'] ?? null) ? $json['model'] : $m, 'fallback_used'=>($m !== $model)];
        }
        return ['ok'=>false,'error'=>$lastError ?? 'No se pudo obtener respuesta del chat.'];
    }
}
