<?php

declare(strict_types=1);

namespace App\Services;

final class AIQueryService
{
    private const COUNTRY_ALIASES = [
        'belice' => 'BLZ',
        'belize' => 'BLZ',
        'guatemala' => 'GTM',
        'honduras' => 'HND',
        'el salvador' => 'SLV',
        'salvador' => 'SLV',
        'nicaragua' => 'NIC',
        'costa rica' => 'CRI',
        'panama' => 'PAN',
        'panamá' => 'PAN',
    ];

    public function parse(string $prompt): array
    {
        $cleanPrompt = trim($prompt);
        $normalized = mb_strtolower($cleanPrompt, 'UTF-8');
        $country = $this->extractCountry($normalized) ?? 'GTM';
        [$start, $end] = $this->extractYearRange($normalized);

        $wantsPrediction = $this->containsAny($normalized, [
            'predic',
            'proyecta',
            'estima',
            'forecast',
            'riesgo',
        ]);

        return [
            'intent' => 'dashboard',
            'country' => $country,
            'start' => $start,
            'end' => $end,
            'wants_prediction' => $wantsPrediction,
            'message' => sprintf(
                'Analizando %s (%d-%d)%s.',
                $country,
                $start,
                $end,
                $wantsPrediction ? ' y calculando prediccion.' : ''
            ),
            'prompt' => $cleanPrompt,
        ];
    }

    private function extractCountry(string $prompt): ?string
    {
        foreach (self::COUNTRY_ALIASES as $alias => $code) {
            if (str_contains($prompt, $alias)) {
                return $code;
            }
        }

        return null;
    }

    private function extractYearRange(string $prompt): array
    {
        preg_match_all('/\b(19|20)\d{2}\b/', $prompt, $matches);
        $years = array_map('intval', $matches[0] ?? []);
        $currentYear = (int) date('Y');

        if (count($years) >= 2) {
            sort($years);
            return [$years[0], $years[count($years) - 1]];
        }

        if (count($years) === 1) {
            $start = max(1960, $years[0] - 10);
            return [$start, $years[0]];
        }

        if (preg_match('/ultimos?\s+(\d{1,2})\s+an/', $prompt, $windowMatch) === 1) {
            $window = max(3, min(30, (int) $windowMatch[1]));
            return [$currentYear - $window, $currentYear];
        }

        return [max(1960, $currentYear - 15), $currentYear];
    }

    private function containsAny(string $prompt, array $terms): bool
    {
        foreach ($terms as $term) {
            if (str_contains($prompt, $term)) {
                return true;
            }
        }

        return false;
    }
}

