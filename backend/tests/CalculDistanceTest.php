<?php

namespace App\Tests;

use App\Service\CalculDistance;
use PHPUnit\Framework\TestCase;

class CalculDistanceTest extends TestCase
{
    public function test_la_distance_d_un_point_a_lui_meme_est_nulle(): void
    {
        $this->assertSame(0.0, CalculDistance::en_kilometres(48.8566, 2.3522, 48.8566, 2.3522));
    }

    public function test_la_distance_entre_paris_et_lyon_est_d_environ_391_km(): void
    {
        $distance = CalculDistance::en_kilometres(48.8566, 2.3522, 45.7640, 4.8357);

        $this->assertEqualsWithDelta(391.5, $distance, 1.0);
    }

    public function test_la_distance_est_la_meme_dans_les_deux_sens(): void
    {
        $aller = CalculDistance::en_kilometres(48.8566, 2.3522, 45.7640, 4.8357);
        $retour = CalculDistance::en_kilometres(45.7640, 4.8357, 48.8566, 2.3522);

        $this->assertEqualsWithDelta($aller, $retour, 0.0001);
    }
}