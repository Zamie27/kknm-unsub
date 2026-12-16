<?php

namespace Tests\Unit;

use App\Services\LayananHaversine;
use PHPUnit\Framework\TestCase;

class LayananHaversineTest extends TestCase
{
    public function test_jarak_titik_sama_adalah_nol(): void
    {
        $haversine = new LayananHaversine;

        $jarak = $haversine->hitungJarakMeter(-6.5715, 107.7587, -6.5715, 107.7587);

        $this->assertSame(0.0, $jarak);
    }

    public function test_bva_jarak_sekitar_49m_50m_dan_51m(): void
    {
        $haversine = new LayananHaversine;
        $latPusat = -6.5715;
        $lonPusat = 107.7587;

        // 1 derajat lintang ≈ 111.195 m (dengan R = 6371000 m)
        $meterPerDerajat = (M_PI / 180) * 6371000;

        $jarak49 = $haversine->hitungJarakMeter($latPusat + (49 / $meterPerDerajat), $lonPusat, $latPusat, $lonPusat);
        $jarak50 = $haversine->hitungJarakMeter($latPusat + (50 / $meterPerDerajat), $lonPusat, $latPusat, $lonPusat);
        $jarak51 = $haversine->hitungJarakMeter($latPusat + (51 / $meterPerDerajat), $lonPusat, $latPusat, $lonPusat);

        $this->assertEqualsWithDelta(49.0, $jarak49, 0.2);
        $this->assertEqualsWithDelta(50.0, $jarak50, 0.2);
        $this->assertEqualsWithDelta(51.0, $jarak51, 0.2);
        $this->assertLessThanOrEqual(50.0, $jarak49);
        $this->assertLessThanOrEqual(50.0, $jarak50);
        $this->assertGreaterThan(50.0, $jarak51);
    }
}
