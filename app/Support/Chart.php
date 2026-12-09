<?php

namespace App\Support;

/** Petits calculs pour les graphiques du tableau de bord (dessinés en SVG, sans bibliothèque). */
class Chart
{
    /**
     * Courbe lissée qui passe par tous les points sans dépasser au-dessus ou en dessous
     * (interpolation « monotone » de Fritsch-Carlson). Points : [[x, y], …].
     */
    public static function smoothPath(array $pts): string
    {
        $n = count($pts);
        if ($n === 0) {
            return '';
        }
        $f = fn ($v) => rtrim(rtrim(number_format($v, 2, '.', ''), '0'), '.');
        $d = 'M'.$f($pts[0][0]).' '.$f($pts[0][1]);
        if ($n === 1) {
            return $d;
        }

        $slopes = [];
        for ($i = 0; $i < $n - 1; $i++) {
            $dx = $pts[$i + 1][0] - $pts[$i][0];
            $slopes[$i] = $dx == 0 ? 0 : ($pts[$i + 1][1] - $pts[$i][1]) / $dx;
        }
        $m = [$slopes[0]];
        for ($i = 1; $i < $n - 1; $i++) {
            $m[$i] = ($slopes[$i - 1] * $slopes[$i] <= 0) ? 0 : ($slopes[$i - 1] + $slopes[$i]) / 2;
        }
        $m[$n - 1] = $slopes[$n - 2];
        for ($i = 0; $i < $n - 1; $i++) {
            if ($slopes[$i] == 0) {
                $m[$i] = $m[$i + 1] = 0;

                continue;
            }
            $a = $m[$i] / $slopes[$i];
            $b = $m[$i + 1] / $slopes[$i];
            $s = $a * $a + $b * $b;
            if ($s > 9) {
                $t = 3 / sqrt($s);
                $m[$i] = $t * $a * $slopes[$i];
                $m[$i + 1] = $t * $b * $slopes[$i];
            }
        }

        for ($i = 0; $i < $n - 1; $i++) {
            [$x0, $y0] = $pts[$i];
            [$x1, $y1] = $pts[$i + 1];
            $h = ($x1 - $x0) / 3;
            $d .= ' C'.$f($x0 + $h).' '.$f($y0 + $m[$i] * $h).', '.$f($x1 - $h).' '.$f($y1 - $m[$i + 1] * $h).', '.$f($x1).' '.$f($y1);
        }

        return $d;
    }

    /** Maximum « rond » de l'axe vertical (ex. 18 400 → 20 000) et ses graduations. */
    public static function ticks(float $max, int $count = 4): array
    {
        if ($max <= 0) {
            $max = 1000;
        }
        $raw = $max / $count;
        $pow = 10 ** floor(log10($raw));
        foreach ([1, 2, 2.5, 5, 10] as $nice) {
            if ($nice * $pow >= $raw) {
                $step = $nice * $pow;
                break;
            }
        }

        return array_map(fn ($i) => $step * $i, range($count, 0));
    }

    /** Montant court pour les axes : 20 000 → « 20k », 1 500 000 → « 1,5M ». */
    public static function short(float $v): string
    {
        if ($v >= 1_000_000) {
            return rtrim(rtrim(number_format($v / 1_000_000, 1, ',', ''), '0'), ',').'M';
        }
        if ($v >= 1000) {
            return rtrim(rtrim(number_format($v / 1000, 1, ',', ''), '0'), ',').'k';
        }

        return (string) (int) $v;
    }
}
