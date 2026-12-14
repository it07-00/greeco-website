<?php

namespace App\Services\EduQuiz;

use App\Models\EduQuiz\Room;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

class Analytics
{
    /**
     * Compute summary metrics and score distribution for a filtered attempts query.
     *
     * Expects $baseQuery to already have aliases:
     * - a: eduquiz_session_participants
     * - p: eduquiz_participants
     * - s: eduquiz_sessions
     * - r: eduquiz_results (left joined)
     */
    public function summary(Builder $baseQuery, ?Room $selectedRoom = null): array
    {
        $participants = (int) ((clone $baseQuery)->reorder()->select([])->selectRaw('count(distinct p.id) as cnt')->value('cnt') ?? 0);

        $rows = (clone $baseQuery)
            ->reorder()
            ->whereNotNull('r.attempt_id')
            ->select([
                'a.id as attempt_id',
                'p.name',
                'p.company',
                'r.score',
                'r.total',
                'r.elapsed_seconds',
            ])
            ->get();

        $completed = $rows->count();
        $bands = [
            ['key' => '0-19', 'label' => '0% – 19%', 'min' => 0, 'max' => 19.9999, 'count' => 0, 'percent' => 0.0, 'is_peak' => false],
            ['key' => '20-39', 'label' => '20% – 39%', 'min' => 20, 'max' => 39.9999, 'count' => 0, 'percent' => 0.0, 'is_peak' => false],
            ['key' => '40-59', 'label' => '40% – 59%', 'min' => 40, 'max' => 59.9999, 'count' => 0, 'percent' => 0.0, 'is_peak' => false],
            ['key' => '60-79', 'label' => '60% – 79%', 'min' => 60, 'max' => 79.9999, 'count' => 0, 'percent' => 0.0, 'is_peak' => false],
            ['key' => '80-99', 'label' => '80% – 99%', 'min' => 80, 'max' => 99.9999, 'count' => 0, 'percent' => 0.0, 'is_peak' => false],
            ['key' => '100', 'label' => '100%', 'min' => 100, 'max' => 100.0001, 'count' => 0, 'percent' => 0.0, 'is_peak' => false],
        ];

        $exactDistribution = null;
        $roomQuestionCount = $selectedRoom ? count($selectedRoom->questions) : 0;
        if ($selectedRoom && $roomQuestionCount > 0 && $roomQuestionCount <= 20) {
            $exactDistribution = [];
            for ($score = 0; $score <= $roomQuestionCount; $score++) {
                $exactDistribution[$score] = [
                    'score' => $score,
                    'total' => $roomQuestionCount,
                    'label' => $score.'/'.$roomQuestionCount,
                    'count' => 0,
                    'percent' => 0.0,
                    'is_peak' => false,
                ];
            }
        }

        if ($completed === 0) {
            return [
                'participants' => $participants,
                'completed' => 0,
                'average' => null,
                'median' => null,
                'highest_percent' => null,
                'highest_score' => null,
                'highest_total' => null,
                'lowest_percent' => null,
                'top_scorers' => [],
                'distribution' => $bands,
                'exact_distribution' => $exactDistribution ? array_values($exactDistribution) : null,
            ];
        }

        $percentages = [];
        $highestPercent = -1.0;
        $highestRow = null;
        $lowestPercent = 101.0;

        foreach ($rows as $row) {
            $score = (int) $row->score;
            $total = (int) $row->total;
            $pct = $total > 0 ? round((100.0 * $score) / $total, 2) : 0.0;
            $percentages[] = $pct;

            if ($pct > $highestPercent || ($pct === $highestPercent && $highestRow && $score > (int) $highestRow->score)) {
                $highestPercent = $pct;
                $highestRow = $row;
            }
            if ($pct < $lowestPercent) {
                $lowestPercent = $pct;
            }

            foreach ($bands as &$band) {
                if ($pct >= $band['min'] && $pct <= $band['max']) {
                    $band['count']++;
                    break;
                }
            }
            unset($band);

            if ($exactDistribution !== null && isset($exactDistribution[$score])) {
                $exactDistribution[$score]['count']++;
            }
        }

        sort($percentages, SORT_NUMERIC);
        $mid = intdiv($completed, 2);
        $median = $completed % 2 === 1
            ? $percentages[$mid]
            : round(($percentages[$mid - 1] + $percentages[$mid]) / 2, 1);

        $average = round(array_sum($percentages) / $completed, 1);

        $maxBandCount = max(array_column($bands, 'count'));
        foreach ($bands as &$band) {
            $band['percent'] = round((100.0 * $band['count']) / $completed, 1);
            $band['is_peak'] = $maxBandCount > 0 && $band['count'] === $maxBandCount;
        }
        unset($band);

        if ($exactDistribution !== null) {
            $maxExactCount = max(array_column($exactDistribution, 'count'));
            foreach ($exactDistribution as &$bucket) {
                $bucket['percent'] = round((100.0 * $bucket['count']) / $completed, 1);
                $bucket['is_peak'] = $maxExactCount > 0 && $bucket['count'] === $maxExactCount;
            }
            unset($bucket);
            $exactDistribution = array_values($exactDistribution);
        }

        $topScorers = $rows
            ->filter(function ($row) use ($highestPercent) {
                $total = (int) $row->total;
                $pct = $total > 0 ? round((100.0 * (int) $row->score) / $total, 2) : 0.0;

                return abs($pct - $highestPercent) < 0.01;
            })
            ->sortBy([
                ['elapsed_seconds', 'asc'],
                ['attempt_id', 'asc'],
            ])
            ->take(5)
            ->map(fn ($row) => [
                'attempt_id' => (int) $row->attempt_id,
                'name' => $row->name,
                'company' => $row->company,
                'score' => (int) $row->score,
                'total' => (int) $row->total,
                'percent' => (int) $row->total > 0 ? round((100.0 * (int) $row->score) / (int) $row->total, 1) : 0.0,
                'elapsed_seconds' => (int) $row->elapsed_seconds,
            ])
            ->values()
            ->all();

        return [
            'participants' => $participants,
            'completed' => $completed,
            'average' => $average,
            'median' => round($median, 1),
            'highest_percent' => round($highestPercent, 1),
            'highest_score' => $highestRow ? (int) $highestRow->score : null,
            'highest_total' => $highestRow ? (int) $highestRow->total : null,
            'lowest_percent' => round($lowestPercent, 1),
            'top_scorers' => $topScorers,
            'distribution' => $bands,
            'exact_distribution' => $exactDistribution,
        ];
    }

    /**
     * Compute per-question accuracy for a specific Room.
     *
     * If $attemptIdsQuery is provided, only answers from those attempts are counted.
     */
    public function questionStats(Room $room, ?Builder $attemptIdsQuery = null): array
    {
        $answerQuery = DB::table('eduquiz_answers as ans');

        if ($attemptIdsQuery) {
            $answerQuery->whereIn('ans.attempt_id', $attemptIdsQuery);
        } else {
            $answerQuery
                ->join('eduquiz_session_participants as a', 'a.id', '=', 'ans.attempt_id')
                ->join('eduquiz_participants as p', 'p.id', '=', 'a.participant_id')
                ->where('p.session_id', $room->id);
        }

        $grouped = $answerQuery
            ->groupBy('ans.position')
            ->selectRaw('ans.position, count(*) as answered, sum(case when ans.correct = 1 then 1 else 0 end) as correct_count, avg(ans.elapsed_seconds) as avg_elapsed')
            ->get()
            ->keyBy('position');

        $items = [];
        $easiest = null;
        $hardest = null;

        foreach ($room->questions as $position => $question) {
            $row = $grouped->get($position);
            $answered = $row ? (int) $row->answered : 0;
            $correct = $row ? (int) $row->correct_count : 0;
            $wrong = max(0, $answered - $correct);
            $rate = $answered > 0 ? round((100.0 * $correct) / $answered, 1) : null;
            $avgElapsed = $row && $row->avg_elapsed !== null ? round((float) $row->avg_elapsed, 1) : null;

            $level = match (true) {
                $rate === null => 'none',
                $rate >= 70.0 => 'high',
                $rate >= 40.0 => 'medium',
                default => 'low',
            };

            $item = [
                'position' => (int) $position,
                'number' => (int) $position + 1,
                'prompt' => (string) ($question['prompt'] ?? ''),
                'answered' => $answered,
                'correct' => $correct,
                'wrong' => $wrong,
                'correct_rate' => $rate,
                'avg_elapsed' => $avgElapsed,
                'level' => $level,
            ];

            $items[] = $item;

            if ($rate !== null) {
                if ($easiest === null || $rate > $easiest['correct_rate']) {
                    $easiest = $item;
                }
                if ($hardest === null || $rate < $hardest['correct_rate']) {
                    $hardest = $item;
                }
            }
        }

        return [
            'questions' => $items,
            'easiest' => $easiest,
            'hardest' => $hardest,
        ];
    }

    /**
     * Convenience wrapper for a single Room (e.g., RoomController live/finished state).
     */
    public function forRoom(Room $room): array
    {
        $baseQuery = DB::table('eduquiz_session_participants as a')
            ->join('eduquiz_participants as p', 'p.id', '=', 'a.participant_id')
            ->join('eduquiz_sessions as s', 's.id', '=', 'p.session_id')
            ->leftJoin('eduquiz_results as r', 'r.attempt_id', '=', 'a.id')
            ->where('s.id', $room->id);

        return [
            'summary' => $this->summary($baseQuery, $room),
            'questions' => $this->questionStats($room),
        ];
    }
}
