<?php

namespace App\Controllers;

use App\Core\Controller;

class AiController extends Controller
{
    private string $apiKey;
    private string $apiUrl = 'https://generativelanguage.googleapis.com/v1beta/models/gemini-2.5-flash-lite:generateContent';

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

        $result = $this->callGemini($prompt);

        if (isset($result['error'])) {
            $this->json(['error' => $result['error']], 500);
            return;
        }

        $this->json(['description' => $result['text']]);
    }

    public function estimateValue(array $_params): void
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

        $prompt = "You are a collectibles market expert. Estimate the current market value in USD for this collectible:\n"
            . "Name: {$name}\n"
            . "Category: {$category}\n"
            . ($condition    ? "Condition: {$condition}\n"    : '')
            . ($year         ? "Year: {$year}\n"              : '')
            . ($manufacturer ? "Manufacturer: {$manufacturer}\n" : '')
            . ($tags         ? "Tags/keywords: {$tags}\n"     : '')
            . "\nRespond with ONLY a JSON object in this exact format (no markdown, no explanation):\n"
            . "{\"min\": 10, \"max\": 25, \"estimate\": 18, \"reasoning\": \"One sentence explanation.\"}";

        $result = $this->callGemini($prompt);

        if (isset($result['error'])) {
            $this->json(['error' => $result['error']], 500);
            return;
        }

        $text = $result['text'];
        // Strip possible markdown code fences
        $text = preg_replace('/```(?:json)?\s*/i', '', $text);
        $text = str_replace('```', '', $text);

        $decoded = json_decode(trim($text), true);
        if (!$decoded || !isset($decoded['estimate'])) {
            $this->json(['error' => 'Could not parse AI response. Try again.'], 500);
            return;
        }

        $this->json($decoded);
    }

    private function callGemini(string $prompt): array
    {
        if (!$this->apiKey) {
            return ['error' => 'Gemini API key not configured.'];
        }

        $payload = json_encode([
            'contents' => [
                ['parts' => [['text' => $prompt]]]
            ],
            'generationConfig' => [
                'temperature'     => 0.7,
                'maxOutputTokens' => 300,
            ],
        ]);

        $ch = curl_init("{$this->apiUrl}?key={$this->apiKey}");
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => $payload,
            CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
            CURLOPT_TIMEOUT        => 15,
        ]);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        unset($ch);

        if (!$response) {
            return ['error' => 'Could not reach Gemini API.'];
        }

        $data = json_decode($response, true);

        if ($httpCode !== 200) {
            $msg = $data['error']['message'] ?? 'Gemini API error.';
            return ['error' => $msg];
        }

        $text = $data['candidates'][0]['content']['parts'][0]['text'] ?? '';
        if (!$text) {
            return ['error' => 'Empty response from AI.'];
        }

        return ['text' => trim($text)];
    }
}
