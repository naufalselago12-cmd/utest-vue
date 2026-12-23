<?php

namespace App\Services;

use App\Models\DiscAnswer;
use App\Models\PapiAnswer;
use Illuminate\Support\Facades\DB;

class ScoringService
{
    public function getDiscResult(int $idUser): array
    {
        $valueM = DiscAnswer::where('id_user', $idUser)->where('type', 'm')->pluck('val')->toArray();
        $valueL = DiscAnswer::where('id_user', $idUser)->where('type', 'l')->pluck('val')->toArray();

        $aspects = ['D', 'I', 'S', 'C', 'N'];
        if (empty($valueM) && empty($valueL)) {
            return [
                'hasData' => false,
                'result' => [],
                'aspects' => $aspects,
                'line1' => [(object) ['d' => 0, 'i' => 0, 's' => 0, 'c' => 0], null],
                'line2' => [(object) ['d' => 0, 'i' => 0, 's' => 0, 'c' => 0], null],
                'line3' => [(object) ['d' => 0, 'i' => 0, 's' => 0, 'c' => 0], null],
                'highestKey' => '',
                'highestName' => '-',
                'type' => null,
                'character' => null,
                'behaviour' => null,
                'description' => null,
                'jobs' => null,
            ];
        }

        $most = array_count_values($valueM);
        $least = array_count_values($valueL);

        $result = [];
        foreach ($aspects as $a) {
            $result[$a][1] = $most[$a] ?? 0;
            $result[$a][2] = $least[$a] ?? 0;
            $result[$a][3] = ($a !== 'N') ? ($result[$a][1] - $result[$a][2]) : 0;
        }

        $line1 = $this->getDiscPattern($result, 1);
        $line2 = $this->getDiscPattern($result, 2);
        $line3 = $this->getDiscPattern($result, 3);

        $summ = ['', -100];
        foreach ($result as $k => $v) {
            if ($k !== 'N' && $v[3] > $summ[1]) {
                $summ = [$k, $v[3]];
            }
        }

        $aspectNames = [
            'D' => 'Dominance',
            'I' => 'Influence',
            'S' => 'Steadiness',
            'C' => 'Conscientiousness',
            'N' => 'Neutral',
            '' => '-',
        ];

        $primaryPattern = $line3[1] ?? $line1[1] ?? $line2[1] ?? null;

        return [
            'hasData' => true,
            'result' => $result,
            'aspects' => $aspects,
            'line1' => $line1,
            'line2' => $line2,
            'line3' => $line3,
            'highestKey' => $summ[0],
            'highestName' => $aspectNames[$summ[0]] ?? '-',
            'type' => $primaryPattern?->type ?? null,
            'character' => $primaryPattern?->pattern ?? null,
            'behaviour' => $primaryPattern?->behaviour ?? null,
            'description' => $primaryPattern?->description ?? null,
            'jobs' => $primaryPattern?->jobs ?? null,
        ];
    }

    private function getDiscScores(array $result, int $line): ?object
    {
        $row = DB::selectOne(
            'SELECT d.d, i.i, s.s, c.c
             FROM
                (SELECT d FROM disc_id_results WHERE line = ? AND value = ?) d,
                (SELECT i FROM disc_id_results WHERE line = ? AND value = ?) i,
                (SELECT s FROM disc_id_results WHERE line = ? AND value = ?) s,
                (SELECT c FROM disc_id_results WHERE line = ? AND value = ?) c',
            [
                $line, $result['D'][$line],
                $line, $result['I'][$line],
                $line, $result['S'][$line],
                $line, $result['C'][$line],
            ]
        );

        return $row;
    }

    private function getDiscPattern(array $result, int $line): array
    {
        $disc = $this->getDiscScores($result, $line);
        if (! $disc) {
            return [(object) ['d' => 0, 'i' => 0, 's' => 0, 'c' => 0], null];
        }

        $D = $disc->d;
        $I = $disc->i;
        $S = $disc->s;
        $C = $disc->c;

        if ($D <= 0 && $I <= 0 && $S <= 0 && $C > 0) {
            $pattern = 1;
        } elseif ($D > 0 && $I <= 0 && $S <= 0 && $C <= 0) {
            $pattern = 2;
        } elseif ($D > 0 && $I <= 0 && $S <= 0 && $C > 0 && $C >= $D) {
            $pattern = 3;
        } elseif ($D > 0 && $I > 0 && $S <= 0 && $C <= 0 && $I >= $D) {
            $pattern = 4;
        } elseif ($D > 0 && $I > 0 && $S <= 0 && $C > 0 && $I >= $D && $D >= $C) {
            $pattern = 5;
        } elseif ($D > 0 && $I > 0 && $S > 0 && $C <= 0 && $I >= $D && $D >= $S) {
            $pattern = 6;
        } elseif ($D > 0 && $I > 0 && $S > 0 && $C <= 0 && $I >= $S && $S >= $D) {
            $pattern = 7;
        } elseif ($D > 0 && $I <= 0 && $S > 0 && $C > 0 && $S >= $D && $D >= $C) {
            $pattern = 8;
        } elseif ($D > 0 && $I > 0 && $S <= 0 && $C <= 0 && $D >= $I) {
            $pattern = 9;
        } elseif ($D > 0 && $I > 0 && $S > 0 && $C <= 0 && $D >= $I && $I >= $S) {
            $pattern = 10;
        } elseif ($D > 0 && $I <= 0 && $S > 0 && $C <= 0 && $D >= $S) {
            $pattern = 11;
        } elseif ($D <= 0 && $I > 0 && $S > 0 && $C > 0 && $C >= $I && $I >= $S) {
            $pattern = 12;
        } elseif ($D <= 0 && $I > 0 && $S > 0 && $C > 0 && $C >= $S && $S >= $I) {
            $pattern = 13;
        } elseif ($D <= 0 && $I > 0 && $S > 0 && $C > 0 && $I >= $S && $I >= $C) {
            $pattern = 14;
        } elseif ($D <= 0 && $I <= 0 && $S > 0 && $C <= 0) {
            $pattern = 15;
        } elseif ($D <= 0 && $I <= 0 && $S > 0 && $C > 0 && $C >= $S) {
            $pattern = 16;
        } elseif ($D <= 0 && $I <= 0 && $S > 0 && $C > 0 && $S >= $C) {
            $pattern = 17;
        } elseif ($D > 0 && $I <= 0 && $S <= 0 && $C > 0 && $D >= $C) {
            $pattern = 18;
        } elseif ($D > 0 && $I > 0 && $S <= 0 && $C > 0 && $D >= $I && $I >= $C) {
            $pattern = 19;
        } elseif ($D > 0 && $I > 0 && $S > 0 && $C <= 0 && $D >= $S && $S >= $I) {
            $pattern = 20;
        } elseif ($D > 0 && $I <= 0 && $S > 0 && $C > 0 && $D >= $S && $S >= $C) {
            $pattern = 21;
        } elseif ($D > 0 && $I > 0 && $S <= 0 && $C > 0 && $D >= $C && $C >= $I) {
            $pattern = 22;
        } elseif ($D > 0 && $I <= 0 && $S > 0 && $C > 0 && $D >= $C && $C >= $S) {
            $pattern = 23;
        } elseif ($D <= 0 && $I > 0 && $S <= 0 && $C <= 0) {
            $pattern = 24;
        } elseif ($D <= 0 && $I > 0 && $S > 0 && $C <= 0 && $I >= $S) {
            $pattern = 25;
        } elseif ($D <= 0 && $I > 0 && $S <= 0 && $C > 0 && $I >= $C) {
            $pattern = 26;
        } elseif ($D > 0 && $I > 0 && $S <= 0 && $C > 0 && $I >= $C && $C >= $D) {
            $pattern = 27;
        } elseif ($D <= 0 && $I > 0 && $S > 0 && $C > 0 && $I >= $C && $C >= $S) {
            $pattern = 28;
        } elseif ($D > 0 && $I <= 0 && $S > 0 && $C <= 0 && $S >= $D) {
            $pattern = 29;
        } elseif ($D <= 0 && $I > 0 && $S > 0 && $C <= 0 && $S >= $I) {
            $pattern = 30;
        } elseif ($D > 0 && $I > 0 && $S > 0 && $C <= 0 && $S >= $D && $D >= $I) {
            $pattern = 31;
        } elseif ($D > 0 && $I > 0 && $S > 0 && $C <= 0 && $S >= $I && $I >= $D) {
            $pattern = 32;
        } elseif ($D <= 0 && $I > 0 && $S > 0 && $C > 0 && $S >= $I && $I >= $C) {
            $pattern = 33;
        } elseif ($D > 0 && $I <= 0 && $S > 0 && $C > 0 && $S >= $C && $C >= $D) {
            $pattern = 34;
        } elseif ($D <= 0 && $I > 0 && $S > 0 && $C > 0 && $S >= $C && $C >= $I) {
            $pattern = 35;
        } elseif ($D <= 0 && $I > 0 && $S <= 0 && $C > 0 && $C >= $I) {
            $pattern = 36;
        } elseif ($D > 0 && $I > 0 && $S <= 0 && $C > 0 && $C >= $D && $D >= $I) {
            $pattern = 37;
        } elseif ($D > 0 && $I <= 0 && $S > 0 && $C > 0 && $C >= $D && $D >= $S) {
            $pattern = 38;
        } elseif ($D > 0 && $I > 0 && $S <= 0 && $C > 0 && $C >= $I && $I >= $D) {
            $pattern = 39;
        } elseif ($D > 0 && $I <= 0 && $S > 0 && $C > 0 && $C >= $S && $S >= $D) {
            $pattern = 40;
        } else {
            $pattern = 0;
        }

        $patternRow = DB::selectOne('SELECT * FROM disc_id_patterns WHERE id = ?', [$pattern]);

        return [$disc, $patternRow];
    }

    public function getPapiResult(int $idUser): array
    {
        $answers = PapiAnswer::where('id_user', $idUser)->pluck('val')->toArray();
        if (empty($answers)) {
            return ['rows' => [], 'chartData' => []];
        }

        $counts = [];
        foreach ($answers as $val) {
            $counts[$val] = ($counts[$val] ?? 0) + 1;
        }

        $unions = [];
        $bindings = [];
        foreach ($counts as $roleId => $value) {
            $unions[] = 'SELECT ? AS role_id, ? AS value';
            $bindings[] = (int) $roleId;
            $bindings[] = (int) $value;
        }

        $derivedSql = implode(' UNION ALL ', $unions);

        $rows = DB::select(
            "SELECT c.aspect, b.role, a.interprestation, d.value
             FROM papi_rules a
             JOIN papi_roles b ON b.id = a.role_id
             JOIN papi_aspects c ON c.id = b.aspect_id
             JOIN ({$derivedSql}) d ON d.role_id = b.id
             WHERE d.value BETWEEN a.low_value AND a.high_value
             ORDER BY c.id, b.id",
            $bindings
        );

        $chartData = [];
        foreach ($rows as $r) {
            $chartData[] = [
                'axis' => $r->role,
                'value' => (int) $r->value,
            ];
        }

        return [
            'rows' => $rows,
            'chartData' => $chartData,
        ];
    }
}
