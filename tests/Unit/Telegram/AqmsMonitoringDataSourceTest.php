<?php

namespace Tests\Unit\Telegram;

use App\Telegram\AqmsMonitoringDataSource;
use PHPUnit\Framework\TestCase;

class AqmsMonitoringDataSourceTest extends TestCase
{
    public function testPearsonCorrelationReportsPerfectLinearRelationship()
    {
        $correlation = $this->invokePrivateMethod(
            'correlationCoefficient',
            [[1.0, 2.0, 3.0], [2.0, 4.0, 6.0]]
        );

        $this->assertSame(1.0, $correlation);
    }

    public function testCorrelationRequiresThreeSamplesAndVariation()
    {
        $twoSamples = $this->invokePrivateMethod(
            'correlationCoefficient',
            [[1.0, 2.0], [2.0, 4.0]]
        );
        $constantValues = $this->invokePrivateMethod(
            'correlationCoefficient',
            [[1.0, 1.0, 1.0], [2.0, 3.0, 4.0]]
        );

        $this->assertNull($twoSamples);
        $this->assertNull($constantValues);
    }

    public function testSpearmanRanksUseAverageRanksForTiedValues()
    {
        $ranks = $this->invokePrivateMethod('rankValues', [[10.0, 10.0, 30.0]]);

        $this->assertSame([1.5, 1.5, 3], $ranks);
    }

    private function invokePrivateMethod(string $name, array $arguments)
    {
        $source = new AqmsMonitoringDataSource();
        $method = new \ReflectionMethod(AqmsMonitoringDataSource::class, $name);
        $method->setAccessible(true);

        return $method->invokeArgs($source, $arguments);
    }
}
