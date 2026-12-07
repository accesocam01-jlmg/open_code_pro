<?php
declare(strict_types=1);

namespace App\Services;

final class GitHubService
{
    /** @return array<string,mixed> */
    public static function syncRepo(string $fullName): array
    {
        $fullName = trim($fullName);
        if (!preg_match('#^[A-Za-z0-9_.-]+/[A-Za-z0-9_.-]+$#', $fullName)) {
            throw new \RuntimeException('Nombre de repositorio inválido. Usa owner/repo.');
        }

        $repo = self::get('/repos/' . $fullName);
        $languages = self::get('/repos/' . $fullName . '/languages');
        $readme = self::getReadme($fullName);
        $topics = $repo['topics'] ?? [];
        $license = null;
        if (is_array($repo['license'] ?? null)) {
            $license = $repo['license']['spdx_id'] ?? $repo['license']['name'] ?? null;
            if ($license === 'NOASSERTION') {
                $license = $repo['license']['name'] ?? $license;
            }
        }

        return [
            'full_name' => (string) ($repo['full_name'] ?? $fullName),
            'html_url' => (string) ($repo['html_url'] ?? ('https://github.com/' . $fullName)),
            'description' => $repo['description'] ?? null,
            'default_branch' => $repo['default_branch'] ?? null,
            'license' => $license,
            'language' => $repo['language'] ?? null,
            'languages' => is_array($languages) ? $languages : [],
            'stars' => (int) ($repo['stargazers_count'] ?? 0),
            'forks' => (int) ($repo['forks_count'] ?? 0),
            'open_issues' => (int) ($repo['open_issues_count'] ?? 0),
            'topics' => is_array($topics) ? $topics : [],
            'readme' => $readme,
            'pushed_at' => $repo['pushed_at'] ?? null,
            'updated_at_github' => $repo['updated_at'] ?? null,
            'archived' => (bool) ($repo['archived'] ?? false),
            'disabled' => (bool) ($repo['disabled'] ?? false),
            'visibility' => $repo['visibility'] ?? null,
        ];
    }

    /** @return mixed */
    private static function get(string $path): mixed
    {
        $url = rtrim((string) config('github.api_url', 'https://api.github.com'), '/') . $path;
        $headers = [
            'Accept: application/vnd.github+json',
            'User-Agent: OpenCode-Enterprise',
            'X-GitHub-Api-Version: 2022-11-28',
        ];
        $token = self::token();
        if ($token !== null) {
            $headers[] = 'Authorization: Bearer ' . $token;
        }

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 20,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_SSL_VERIFYPEER => true,
        ]);
        $body = curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err = curl_error($ch);
        curl_close($ch);

        if ($body === false) {
            throw new \RuntimeException('Error de red al consultar GitHub: ' . $err);
        }
        $json = json_decode((string) $body, true);
        if ($status >= 400) {
            $msg = is_array($json) && isset($json['message']) ? (string) $json['message'] : 'HTTP ' . $status;
            if ($status === 403 && str_contains(strtolower($msg), 'rate limit')) {
                $msg .= ' (configura GITHUB_TOKEN para mayor límite).';
            }
            throw new \RuntimeException('GitHub API: ' . $msg);
        }
        return $json;
    }

    private static function getReadme(string $fullName): ?string
    {
        $url = rtrim((string) config('github.api_url', 'https://api.github.com'), '/') . '/repos/' . $fullName . '/readme';
        $headers = [
            'Accept: application/vnd.github.raw+json',
            'User-Agent: OpenCode-Enterprise',
            'X-GitHub-Api-Version: 2022-11-28',
        ];
        $token = self::token();
        if ($token !== null) {
            $headers[] = 'Authorization: Bearer ' . $token;
        }
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 20,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_SSL_VERIFYPEER => true,
        ]);
        $body = curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        if ($body === false || $status >= 400) {
            return null;
        }
        $text = (string) $body;
        if (mb_strlen($text) > 20000) {
            $text = mb_substr($text, 0, 20000) . "\n\n[README truncado]";
        }
        return $text;
    }

    private static function token(): ?string
    {
        $envName = (string) (setting('github_token_env', config('github.token_env', 'GITHUB_TOKEN')) ?: 'GITHUB_TOKEN');
        $val = getenv($envName);
        if (!is_string($val) || trim($val) === '') {
            return null;
        }
        return trim($val);
    }
}
