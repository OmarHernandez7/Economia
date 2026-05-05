<?php

declare(strict_types=1);

namespace App\Services;

use PDO;

final class DataSimulator
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    public function tick(): array
    {
        $latest = $this->pdo->query(
            'SELECT inflation, unemployment, gdp_growth, poverty_index, social_conflict_index
             FROM indicators ORDER BY recorded_at DESC LIMIT 1'
        )->fetch();

        $base = $latest ?: [
            'inflation' => 4.2,
            'unemployment' => 5.8,
            'gdp_growth' => 2.1,
            'poverty_index' => 34.0,
            'social_conflict_index' => 45.0,
        ];

        $row = [
            'recorded_at' => date('Y-m-d H:i:s'),
            'inflation' => $this->boundedRandomWalk((float) $base['inflation'], -0.20, 0.20, 1.0, 20.0),
            'unemployment' => $this->boundedRandomWalk((float) $base['unemployment'], -0.25, 0.25, 2.0, 25.0),
            'gdp_growth' => $this->boundedRandomWalk((float) $base['gdp_growth'], -0.30, 0.30, -8.0, 12.0),
            'poverty_index' => $this->boundedRandomWalk((float) $base['poverty_index'], -0.50, 0.50, 5.0, 80.0),
            'social_conflict_index' => $this->boundedRandomWalk((float) $base['social_conflict_index'], -1.0, 1.0, 0.0, 100.0),
        ];

        $stmt = $this->pdo->prepare(
            'INSERT INTO indicators (recorded_at, inflation, unemployment, gdp_growth, poverty_index, social_conflict_index)
             VALUES (:recorded_at, :inflation, :unemployment, :gdp_growth, :poverty_index, :social_conflict_index)'
        );
        $stmt->execute($row);

        return $row;
    }

    private function boundedRandomWalk(
        float $value,
        float $minDelta,
        float $maxDelta,
        float $minBound,
        float $maxBound
    ): float {
        $delta = $minDelta + (mt_rand() / mt_getrandmax()) * ($maxDelta - $minDelta);
        $next = $value + $delta;
        $next = max($minBound, min($maxBound, $next));
        return round($next, 2);
    }
}
