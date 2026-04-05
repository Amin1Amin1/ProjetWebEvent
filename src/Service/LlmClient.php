<?php

namespace App\Service;

/**
 * Appels LLM : priorité Groq (gratuit avec quotas, clé sur console.groq.com), puis OpenAI.
 */
final class LlmClient
{
    private const GROQ_URL = 'https://api.groq.com/openai/v1/chat/completions';

    private const OPENAI_URL = 'https://api.openai.com/v1/chat/completions';

    /**
     * @param array{
     *     messages: list<array{role: string, content: string}>,
     *     temperature?: float,
     *     response_format?: array{type: string}|null,
     *     model_groq?: string,
     *     model_openai?: string
     * } $options
     *
     * @return array{content: string, provider: 'groq'|'openai'}|null
     */
    public function complete(array $options): ?array
    {
        $messages = $options['messages'];
        $temperature = $options['temperature'] ?? 0.5;
        $responseFormat = $options['response_format'] ?? null;
        $modelGroq = trim((string) ($_ENV['GROQ_MODEL'] ?? getenv('GROQ_MODEL') ?: ''));
        if ('' === $modelGroq) {
            $modelGroq = 'llama-3.3-70b-versatile';
        }
        $modelOpenai = $options['model_openai'] ?? 'gpt-4o-mini';

        $providers = [];
        $groqKey = trim((string) ($_ENV['GROQ_API_KEY'] ?? getenv('GROQ_API_KEY') ?: ''));
        if ('' !== $groqKey) {
            $providers[] = [
                'url' => self::GROQ_URL,
                'key' => $groqKey,
                'model' => $modelGroq,
                'provider' => 'groq',
            ];
        }
        $openaiKey = trim((string) ($_ENV['OPENAI_API_KEY'] ?? getenv('OPENAI_API_KEY') ?: ''));
        if ('' !== $openaiKey) {
            $providers[] = [
                'url' => self::OPENAI_URL,
                'key' => $openaiKey,
                'model' => $modelOpenai,
                'provider' => 'openai',
            ];
        }

        foreach ($providers as $p) {
            $attempts = [];
            $body = [
                'model' => $p['model'],
                'messages' => $messages,
                'temperature' => $temperature,
            ];
            if (null !== $responseFormat) {
                $attempts[] = array_merge($body, ['response_format' => $responseFormat]);
            }
            $attempts[] = $body;

            foreach ($attempts as $payload) {
                $raw = $this->httpPostJson($p['url'], $payload, $p['key']);
                $content = null !== $raw ? $this->extractAssistantContent($raw) : null;
                if (null !== $content && '' !== trim($content)) {
                    return [
                        'content' => $content,
                        'provider' => 'groq' === $p['provider'] ? 'groq' : 'openai',
                    ];
                }
            }
        }

        return null;
    }

    private function extractAssistantContent(string $raw): ?string
    {
        try {
            $decoded = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            return null;
        }

        $content = $decoded['choices'][0]['message']['content'] ?? null;

        return \is_string($content) ? $content : null;
    }

    /**
     * @param array<string, mixed> $body
     */
    private function httpPostJson(string $url, array $body, string $bearer): ?string
    {
        try {
            $json = json_encode($body, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            return null;
        }

        if (\function_exists('curl_init')) {
            $ch = curl_init($url);
            if (false === $ch) {
                return null;
            }
            curl_setopt_array($ch, [
                \CURLOPT_POST => true,
                \CURLOPT_HTTPHEADER => [
                    'Content-Type: application/json',
                    'Authorization: Bearer '.$bearer,
                ],
                \CURLOPT_POSTFIELDS => $json,
                \CURLOPT_RETURNTRANSFER => true,
                \CURLOPT_TIMEOUT => 60,
            ]);
            $out = curl_exec($ch);
            $code = (int) curl_getinfo($ch, \CURLINFO_HTTP_CODE);
            curl_close($ch);
            if (!\is_string($out) || $code < 200 || $code >= 300) {
                return null;
            }

            return $out;
        }

        $ctx = stream_context_create([
            'http' => [
                'method' => 'POST',
                'header' => "Content-Type: application/json\r\nAuthorization: Bearer ".$bearer."\r\n",
                'content' => $json,
                'timeout' => 60,
                'ignore_errors' => true,
            ],
        ]);
        $out = @file_get_contents($url, false, $ctx);

        return \is_string($out) ? $out : null;
    }

    public static function hasAnyCloudKey(): bool
    {
        $g = trim((string) ($_ENV['GROQ_API_KEY'] ?? getenv('GROQ_API_KEY') ?: ''));
        $o = trim((string) ($_ENV['OPENAI_API_KEY'] ?? getenv('OPENAI_API_KEY') ?: ''));

        return '' !== $g || '' !== $o;
    }
}
