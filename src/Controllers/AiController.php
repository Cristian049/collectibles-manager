<?php

namespace App\Controllers;

use App\Core\Controller;

class AiController extends Controller
{
    private string $apiKey;
    private string $apiBase = 'https://generativelanguage.googleapis.com/v1beta/models';

    public function __construct()
    {
        $this->apiKey = $_ENV['GEMINI_API_KEY'] ?? '';
    }

    public function generateDescription(array $_params): void
    {
        $this->requireAuth();

        $name         = trim($this->input('name', ''));
        $category     = trim($this->input('category', ''));
        $condition    = trim($this->input('condition', ''));
        $year         = trim($this->input('year', ''));
        $manufacturer = trim($this->input('manufacturer', ''));
        $tags         = trim($this->input('tags', ''));

        if (!$name || !$category) {
            $this->json(['error' => 'Name and category are required.'], 400);
            return;
        }

        $prompt = "Write a concise 2–3 sentence description for a collectible item with the following details:\n"
            . "Name: {$name}\n"
            . "Category: {$category}\n"
            . ($condition    ? "Condition: {$condition}\n"    : '')
            . ($year         ? "Year: {$year}\n"              : '')
            . ($manufacturer ? "Manufacturer: {$manufacturer}\n" : '')
            . ($tags         ? "Tags/keywords: {$tags}\n"     : '')
            . "\nFocus on what makes this item interesting to collectors. Be factual and concise. Plain text only, no markdown.";

        $result = $this->callGemini($prompt, [
            'model'           => 'gemini-2.5-flash-lite',
            'temperature'     => 0.7,
            'maxOutputTokens' => 300,
        ]);

        if (isset($result['error'])) {
            $this->json(['error' => $result['error']], 500);
            return;
        }

        $this->json(['description' => $result['text']]);
    }

    public function estimateValue(array $_params): void
    {
        $this->requireAuth();

        $name          = trim($this->input('name', ''));
        $category      = trim($this->input('category', ''));
        $condition     = trim($this->input('condition', ''));
        $year          = trim($this->input('year', ''));
        $manufacturer  = trim($this->input('manufacturer', ''));
        $tags          = trim($this->input('tags', ''));
        $purchasePrice = trim($this->input('purchase_price', ''));

        $currency = strtoupper(trim($this->input('currency', 'USD')));
        if (!in_array($currency, ['USD', 'EUR', 'RON'], true)) {
            $currency = 'USD';
        }

        if (!$name || !$category) {
            $this->json(['error' => 'Name and category are required.'], 400);
            return;
        }

        $today = date('Y-m-d');
        $prompt = "You are a professional collectibles appraiser. Estimate the current secondary-market value of the item below.\n"
            . "Use Google Search to find RECENT SOLD prices and active listings for this exact item, or the closest comparable. "
            . "Prefer completed/sold results (eBay sold, auction results, price guides) over asking prices. Today is {$today}.\n\n"
            . "ITEM\n"
            . "Name: {$name}\n"
            . "Category: {$category}\n"
            . ($year          ? "Year: {$year}\n"                     : '')
            . ($manufacturer  ? "Manufacturer/Publisher: {$manufacturer}\n" : '')
            . ($condition     ? "Condition: {$condition}\n"           : '')
            . ($tags          ? "Tags/keywords: {$tags}\n"            : '')
            . ($purchasePrice !== '' ? "Owner originally paid: {$purchasePrice} {$currency}\n" : '')
            . "\nRULES\n"
            . "- Report all figures in {$currency}.\n"
            . "- Adjust for the stated condition — a Mint item is worth far more than a Poor one.\n"
            . "- 'estimate' MUST be between 'min' and 'max'.\n"
            . "- 'confidence': \"low\" if no close comparable was found, \"medium\" if a few loosely related, "
            . "\"high\" if several recent sold prices agree.\n"
            . "- 'comparables': up to 3 real results you actually found, each as \"description — ~price — source\".\n\n"
            . "Respond with ONLY a raw JSON object (no markdown, no code fences):\n"
            . '{"min": <number>, "max": <number>, "estimate": <number>, "currency": "' . $currency . '", '
            . '"confidence": "low|medium|high", "comparables": ["...", "..."], "reasoning": "<= 2 sentences"}';

        $result = $this->callGemini($prompt, [
            'model'           => 'gemini-2.5-flash-lite',
            'temperature'     => 0.2,
            'maxOutputTokens' => 1200,
            'grounding'       => true,
        ]);

        if (isset($result['error'])) {
            $this->json(['error' => $result['error']], 500);
            return;
        }

        $decoded = $this->extractJson($result['text']);
        if (!$decoded || !isset($decoded['estimate']) || !is_numeric($decoded['estimate'])) {
            $this->json(['error' => 'Could not parse AI response. Try again.'], 500);
            return;
        }

        $est = (float) $decoded['estimate'];
        $min = isset($decoded['min']) && is_numeric($decoded['min']) ? (float) $decoded['min'] : $est;
        $max = isset($decoded['max']) && is_numeric($decoded['max']) ? (float) $decoded['max'] : $est;
        if ($min > $max) {
            [$min, $max] = [$max, $min];
        }
        $est = max($min, min($max, $est));

        $confidence = strtolower((string) ($decoded['confidence'] ?? 'low'));
        if (!in_array($confidence, ['low', 'medium', 'high'], true)) {
            $confidence = 'low';
        }

        $comparables = [];
        foreach ((array) ($decoded['comparables'] ?? []) as $c) {
            if (is_string($c) && trim($c) !== '') {
                $comparables[] = trim($c);
            }
        }

        $this->json([
            'min'         => round($min, 2),
            'max'         => round($max, 2),
            'estimate'    => round($est, 2),
            'currency'    => $decoded['currency'] ?? $currency,
            'confidence'  => $confidence,
            'comparables' => array_slice($comparables, 0, 3),
            'reasoning'   => (string) ($decoded['reasoning'] ?? ''),
            'sources'     => $result['sources'] ?? [],
        ]);
    }

    /**
     * @param array{model?:string,temperature?:float,maxOutputTokens?:int,grounding?:bool,thinkingBudget?:int} $opts
     * @return array{text?:string,sources?:array,error?:string}
     */
    private function callGemini(string $prompt, array $opts = []): array
    {
        if (!$this->apiKey) {
            return ['error' => 'Gemini API key not configured.'];
        }

        $model = $opts['model'] ?? 'gemini-2.5-flash-lite';

        $generationConfig = [
            'temperature'     => $opts['temperature'] ?? 0.7,
            'maxOutputTokens' => $opts['maxOutputTokens'] ?? 300,
        ];
        if (array_key_exists('thinkingBudget', $opts)) {
            $generationConfig['thinkingConfig'] = ['thinkingBudget' => $opts['thinkingBudget']];
        }

        $body = [
            'contents'         => [['parts' => [['text' => $prompt]]]],
            'generationConfig' => $generationConfig,
        ];
        if (!empty($opts['grounding'])) {
            // Google Search grounding — lets the model cite real, current market data
            $body['tools'] = [['google_search' => new \stdClass()]];
        }

        $ch = curl_init("{$this->apiBase}/{$model}:generateContent?key={$this->apiKey}");
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => json_encode($body),
            CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
            CURLOPT_TIMEOUT        => 30,
        ]);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlErr  = curl_error($ch);
        unset($ch);

        if ($response === false) {
            return ['error' => 'Could not reach Gemini API' . ($curlErr ? ": {$curlErr}" : '.')];
        }

        $data = json_decode($response, true);

        if ($httpCode !== 200) {
            return ['error' => $data['error']['message'] ?? 'Gemini API error.'];
        }

        $parts = $data['candidates'][0]['content']['parts'] ?? [];
        $text  = '';
        foreach ($parts as $part) {
            if (isset($part['text'])) {
                $text .= $part['text'];
            }
        }
        $text = trim($text);
        if ($text === '') {
            return ['error' => 'Empty response from AI.'];
        }

        // Grounding citations (present only when search was used)
        $sources = [];
        $chunks  = $data['candidates'][0]['groundingMetadata']['groundingChunks'] ?? [];
        foreach ($chunks as $chunk) {
            if (isset($chunk['web']['uri'])) {
                $sources[] = [
                    'title' => $chunk['web']['title'] ?? $chunk['web']['uri'],
                    'uri'   => $chunk['web']['uri'],
                ];
            }
        }

        return ['text' => $text, 'sources' => $sources];
    }

    /**
     * Best-effort JSON extraction from a model response that may wrap it in prose or fences.
     */
    private function extractJson(string $text): ?array
    {
        $text = trim($text);
        $text = preg_replace('/^\s*```(?:json)?|```\s*$/im', '', $text);

        $decoded = json_decode(trim($text), true);
        if (is_array($decoded)) {
            return $decoded;
        }

        if (preg_match('/\{.*\}/s', $text, $m)) {
            $decoded = json_decode($m[0], true);
            if (is_array($decoded)) {
                return $decoded;
            }
        }

        return null;
    }
}
