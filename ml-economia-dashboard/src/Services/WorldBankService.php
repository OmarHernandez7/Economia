<?php

declare(strict_types=1);

namespace App\Services;

use RuntimeException;

final class WorldBankService
{
    private const BASE_URL = 'https://api.worldbank.org/v2/country';
    private const CACHE_TTL_SECONDS = 900;

    public function getResearchSeries(string $country, int $startYear, int $endYear): array
    {
        if ($startYear > $endYear) {
            throw new RuntimeException('El anio inicial no puede ser mayor al anio final.');
        }

        $country = strtoupper(trim($country));

        $inflation = $this->fetchIndicator($country, 'FP.CPI.TOTL.ZG', $startYear, $endYear);
        $unemployment = $this->fetchIndicator($country, 'SL.UEM.TOTL.ZS', $startYear, $endYear);
        $gdpGrowth = $this->fetchIndicator($country, 'NY.GDP.MKTP.KD.ZG', $startYear, $endYear);
        $poverty = $this->fetchIndicator($country, 'SI.POV.NAHC', $startYear, $endYear);

        $rows = [];
        for ($year = $startYear; $year <= $endYear; $year++) {
            $i = $inflation[$year] ?? null;
            $u = $unemployment[$year] ?? null;
            $g = $gdpGrowth[$year] ?? null;
            $p = $poverty[$year] ?? null;

            $rows[] = [
                'year' => $year,
                'country' => $country,
                'inflation' => $i,
                'unemployment' => $u,
                'gdp_growth' => $g,
                'poverty_index' => $p,
                'social_conflict_index' => $this->estimateConflict($i, $u, $p, $g),
            ];
        }

        return $rows;
    }

    private function fetchIndicator(string $country, string $indicator, int $startYear, int $endYear): array
    {
        $cacheKey = sprintf('%s_%s_%d_%d', $country, $indicator, $startYear, $endYear);
        $cached = $this->readCache($cacheKey);
        if ($cached !== null) {
            return $cached;
        }

        $url = sprintf(
            '%s/%s/indicator/%s?format=json&date=%d:%d&per_page=200',
            self::BASE_URL,
            rawurlencode($country),
            rawurlencode($indicator),
            $startYear,
            $endYear
        );

        $context = stream_context_create([
            'http' => [
                'timeout' => 5,
                'ignore_errors' => true,
            ],
        ]);

        $json = @file_get_contents($url, false, $context);
        if ($json === false) {
            throw new RuntimeException('No se pudo consultar la API del Banco Mundial.');
        }

        $decoded = json_decode($json, true);
        if (!is_array($decoded) || !isset($decoded[1]) || !is_array($decoded[1])) {
            return [];
        }

        $result = [];
        foreach ($decoded[1] as $row) {
            if (!isset($row['date'])) {
                continue;
            }
            $year = (int) $row['date'];
            $value = $row['value'] ?? null;
            $result[$year] = is_numeric($value) ? round((float) $value, 2) : null;
        }

        $this->writeCache($cacheKey, $result);

        return $result;
    }

    private function cacheFilePath(string $key): string
    {
        return rtrim(sys_get_temp_dir(), DIRECTORY_SEPARATOR)
            . DIRECTORY_SEPARATOR
            . 'ml_dashboard_wb_'
            . md5($key)
            . '.json';
    }

    private function readCache(string $key): ?array
    {
        $path = $this->cacheFilePath($key);
        if (!is_file($path)) {
            return null;
        }

        $raw = @file_get_contents($path);
        if ($raw === false) {
            return null;
        }

        $decoded = json_decode($raw, true);
        if (!is_array($decoded)
            || !isset($decoded['expires_at'], $decoded['data'])
            || !is_numeric($decoded['expires_at'])
            || !is_array($decoded['data'])) {
            return null;
        }

        if ((int) $decoded['expires_at'] < time()) {
            @unlink($path);
            return null;
        }

        return $decoded['data'];
    }

    private function writeCache(string $key, array $data): void
    {
        $payload = [
            'expires_at' => time() + self::CACHE_TTL_SECONDS,
            'data' => $data,
        ];

        @file_put_contents($this->cacheFilePath($key), json_encode($payload));
    }

    private function estimateConflict(?float $inflation, ?float $unemployment, ?float $poverty, ?float $gdpGrowth): ?float
    {
        if ($inflation === null || $unemployment === null || $poverty === null || $gdpGrowth === null) {
            return null;
        }

        // Heuristica inicial para investigacion exploratoria.
        $score = (0.25 * $inflation) + (0.35 * $unemployment) + (0.35 * $poverty) - (0.15 * $gdpGrowth);
        return round(max(0.0, min(100.0, $score)), 2);
    }
}
