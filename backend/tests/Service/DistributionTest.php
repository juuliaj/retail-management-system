<?php

namespace App\Tests\Service;

use App\Service\Distribution;
use PHPUnit\Framework\TestCase;

final class DistributionTest extends TestCase
{
    public function testPlacementCyclesThroughAllThreeGroups(): void
    {
        self::assertSame(Distribution::POSTGRES_ONLY, Distribution::forRow(0));
        self::assertSame(Distribution::MONGODB_ONLY, Distribution::forRow(1));
        self::assertSame(Distribution::SHARED, Distribution::forRow(2));
        self::assertSame(Distribution::POSTGRES_ONLY, Distribution::forRow(3));
    }

    public function testOddRecordCountsRemainBalanced(): void
    {
        $counts = array_count_values(array_map(Distribution::forRow(...), range(0, 100)));

        self::assertLessThanOrEqual(1, max($counts) - min($counts));
    }
}
