<?php

declare(strict_types=1);

namespace App\Services;

use Phpml\Regression\LeastSquares;
use PDO;

final class MLService
{
    private static ?string $trainedKey = null;

    private static ?LeastSquares $regression = null;

    public function __construct(private readonly PDO $pdo)
    {
    }

    public function predictConflictIndex(float $inflation, float $unemployment, float $povertyIndex): ?float
    {
        $rows = $this->pdo->query(
            'SELECT inflation, unemployment, poverty_index, social_conflict_index
             FROM indicators
             ORDER BY recorded_at ASC'
        )->fetchAll();

        if (count($rows) < 10) {
            return null;
        }

        $last = $rows[count($rows) - 1];
        $trainKey = md5((string) count($rows) . '|' . serialize($last));

        if (self::$trainedKey !== $trainKey || self::$regression === null) {
            $samples = [];
            $targets = [];
            foreach ($rows as $row) {
                $samples[] = [
                    (float) $row['inflation'],
                    (float) $row['unemployment'],
                    (float) $row['poverty_index'],
                ];
                $targets[] = (float) $row['social_conflict_index'];
            }

            $regression = new LeastSquares();
            $regression->train($samples, $targets);
            self::$trainedKey = $trainKey;
            self::$regression = $regression;
        }

        $prediction = self::$regression->predict([$inflation, $unemployment, $povertyIndex]);

        return round((float) $prediction, 2);
    }
}
