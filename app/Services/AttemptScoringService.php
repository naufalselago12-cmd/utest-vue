<?php

namespace App\Services;

use App\Enums\AttemptStatus;
use App\Enums\ModuleStatus;
use App\Models\AttemptModuleState;
use App\Models\Soal;
use App\Models\Soal2;
use App\Models\TestAttempt;

class AttemptScoringService
{
    public function scoreModuleState(AttemptModuleState $state): AttemptModuleState
    {
        $state->loadMissing('sessionModule.module');
        $code = $state->sessionModule?->module?->code;
        $answers = is_array($state->answers) ? $state->answers : [];
        $minScore = $state->sessionModule?->min_score !== null
            ? (float) $state->sessionModule->min_score
            : null;

        $result = match ($code) {
            'tes1' => $this->scoreTes1($answers, $minScore),
            'tes2' => $this->scoreTes2($answers, $minScore),
            'disc' => $this->scoreDisc($answers),
            'papi' => $this->scorePapi($answers),
            default => [
                'score' => null,
                'passed' => null,
                'summary' => ['answered' => count($answers)],
            ],
        };

        $state->update([
            'score' => $result['score'],
            'passed' => $result['passed'],
            'result_summary' => $result['summary'],
        ]);

        return $state->fresh();
    }

    public function finalizeAttempt(TestAttempt $attempt): TestAttempt
    {
        $attempt->loadMissing('moduleStates.sessionModule.module');

        foreach ($attempt->moduleStates as $state) {
            if (! $state->status->isFinished()) {
                $state->update([
                    'status' => $state->isExpired() ? ModuleStatus::TimedOut : ModuleStatus::Completed,
                    'submitted_at' => now(),
                ]);
            }

            if ($state->result_summary === null) {
                $this->scoreModuleState($state);
            }
        }

        $attempt->update([
            'status' => AttemptStatus::Scored,
            'submitted_at' => $attempt->submitted_at ?? now(),
        ]);

        return $attempt->fresh();
    }

    /**
     * @param array<string, mixed> $answers
     * @return array{score: float, passed: ?bool, summary: array<string, mixed>}
     */
    private function scoreTes1(array $answers, ?float $minScore): array
    {
        $questions = Soal::query()
            ->where('aktif', 'Y')
            ->pluck('knc_jawaban', 'id_soal');

        $total = $questions->count();
        $benar = 0;
        $salah = 0;
        $kosong = 0;

        foreach ($questions as $idSoal => $kunci) {
            $selected = $answers[(string) $idSoal] ?? $answers[$idSoal] ?? null;

            if ($selected === null || $selected === '') {
                $kosong++;

                continue;
            }

            if (strcasecmp((string) $kunci, (string) $selected) === 0) {
                $benar++;
            } else {
                $salah++;
            }
        }

        $score = $total > 0 ? round((100 / $total) * $benar, 2) : 0.0;
        $passed = $minScore !== null ? $score >= $minScore : null;

        return [
            'score' => $score,
            'passed' => $passed,
            'summary' => [
                'type' => 'tes1',
                'total' => $total,
                'benar' => $benar,
                'salah' => $salah,
                'kosong' => $kosong,
                'score' => $score,
                'min_score' => $minScore,
                'passed' => $passed,
            ],
        ];
    }

    /**
     * @param array<string, mixed> $answers
     * @return array{score: float, passed: ?bool, summary: array<string, mixed>}
     */
    private function scoreTes2(array $answers, ?float $minScore): array
    {
        $questions = Soal2::query()
            ->where('aktif', 'Y')
            ->get(['id_soal', 'poin_a', 'poin_b', 'poin_c']);

        $total = $questions->count();
        $terjawab = 0;
        $kosong = 0;
        $totalPoin = 0.0;

        foreach ($questions as $soal) {
            $selected = strtolower((string) ($answers[(string) $soal->id_soal] ?? $answers[$soal->id_soal] ?? ''));

            if ($selected === '') {
                $kosong++;

                continue;
            }

            $terjawab++;
            $totalPoin += match ($selected) {
                'a' => (float) ($soal->poin_a ?? 0),
                'b' => (float) ($soal->poin_b ?? 0),
                'c' => (float) ($soal->poin_c ?? 0),
                default => 0.0,
            };
        }

        $score = round($totalPoin, 2);
        $passed = $minScore !== null ? $score >= $minScore : null;

        return [
            'score' => $score,
            'passed' => $passed,
            'summary' => [
                'type' => 'tes2',
                'total' => $total,
                'terjawab' => $terjawab,
                'kosong' => $kosong,
                'score' => $score,
                'min_score' => $minScore,
                'passed' => $passed,
            ],
        ];
    }

    /**
     * @param array<string, mixed> $answers
     * @return array{score: null, passed: null, summary: array<string, mixed>}
     */
    private function scoreDisc(array $answers): array
    {
        $aspects = ['D', 'I', 'S', 'C', 'N'];
        $mostCounts = array_fill_keys($aspects, 0);
        $leastCounts = array_fill_keys($aspects, 0);

        foreach ($answers as $item) {
            if (! is_array($item)) {
                continue;
            }

            $m = strtoupper((string) ($item['m'] ?? ''));
            $l = strtoupper((string) ($item['l'] ?? ''));

            if (isset($mostCounts[$m])) {
                $mostCounts[$m]++;
            }
            if (isset($leastCounts[$l])) {
                $leastCounts[$l]++;
            }
        }

        $change = [];
        foreach (['D', 'I', 'S', 'C'] as $k) {
            $change[$k] = $mostCounts[$k] - $leastCounts[$k];
        }

        $highestKey = 'D';
        $highestVal = -999;
        foreach ($change as $k => $val) {
            if ($val > $highestVal) {
                $highestVal = $val;
                $highestKey = $k;
            }
        }

        $aspectNames = [
            'D' => 'Dominance',
            'I' => 'Influence',
            'S' => 'Steadiness',
            'C' => 'Conscientiousness',
        ];

        return [
            'score' => null,
            'passed' => null,
            'summary' => [
                'type' => 'disc',
                'answered_groups' => count($answers),
                'most' => $mostCounts,
                'least' => $leastCounts,
                'change' => $change,
                'dominant_key' => $highestKey,
                'dominant_name' => $aspectNames[$highestKey] ?? '-',
            ],
        ];
    }

    /**
     * @param array<string, mixed> $answers
     * @return array{score: null, passed: null, summary: array<string, mixed>}
     */
    private function scorePapi(array $answers): array
    {
        $dimensions = ['N', 'G', 'A', 'L', 'P', 'I', 'T', 'V', 'X', 'S', 'B', 'O', 'R', 'D', 'C', 'Z', 'E', 'K', 'F', 'W'];
        $scores = array_fill_keys($dimensions, 0);

        foreach ($answers as $val) {
            $key = strtoupper((string) $val);
            if (isset($scores[$key])) {
                $scores[$key]++;
            }
        }

        $sorted = $scores;
        arsort($sorted);
        $topTraits = array_slice($sorted, 0, 3, true);

        return [
            'score' => null,
            'passed' => null,
            'summary' => [
                'type' => 'papi',
                'answered' => count($answers),
                'scores' => $scores,
                'top_traits' => $topTraits,
            ],
        ];
    }
}
