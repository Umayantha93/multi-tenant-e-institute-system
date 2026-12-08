<?php

namespace App\Actions;

use App\Models\ClassBatch;
use App\Models\FeeShare;
use App\Models\User;
use App\Support\FeeMath;

class CalculateTeacherPayout
{
    /**
     * A teacher is paid the percentage recorded on each class fee, so a hall
     * class and a group class in different grades contribute their own rates.
     *
     * @return array{
     *     collected_amount: string,
     *     payout_amount: string,
     *     institute_net: string,
     *     platform_amount: string,
     *     basis: string,
     *     classes: list<array{
     *         id: int|null,
     *         name: string,
     *         grade: string|null,
     *         format: string|null,
     *         teacher_percent: string,
     *         institute_percent: string,
     *         collected_amount: string,
     *         teacher_amount: string,
     *         institute_net: string,
     *         platform_amount: string
     *     }>
     * }
     */
    public function handle(User $teacher, string $periodStart, string $periodEnd): array
    {
        $shares = FeeShare::query()
            ->where('teacher_id', $teacher->id)
            ->paidBetween($periodStart, $periodEnd)
            ->with('classBatch')
            ->get();

        /** @var array<int, array{id: int|null, name: string, grade: string|null, format: string|null, teacher_percent: string, institute_percent: string, collected_amount: string, teacher_amount: string, institute_net: string, platform_amount: string}> $rows */
        $rows = [];

        foreach ($shares as $share) {
            $key = $share->class_batch_id ?? 0;
            $class = $share->classBatch;

            if (! isset($rows[$key])) {
                $rows[$key] = [
                    'id' => $class?->id,
                    'name' => $class?->name ?? 'Class fee',
                    'grade' => $class?->grade,
                    'format' => $class?->format?->value,
                    'teacher_percent' => (string) $share->teacher_percent,
                    'institute_percent' => (string) $share->institute_percent,
                    'collected_amount' => '0.00',
                    'teacher_amount' => '0.00',
                    'institute_net' => '0.00',
                    'platform_amount' => '0.00',
                ];
            }

            $rows[$key]['collected_amount'] = FeeMath::add($rows[$key]['collected_amount'], (string) $share->base_amount);
            $rows[$key]['teacher_amount'] = FeeMath::add($rows[$key]['teacher_amount'], (string) $share->teacher_amount);
            $rows[$key]['institute_net'] = FeeMath::add($rows[$key]['institute_net'], (string) $share->institute_net);
            $rows[$key]['platform_amount'] = FeeMath::add($rows[$key]['platform_amount'], (string) $share->platform_amount);
        }

        $taught = ClassBatch::query()
            ->where('teacher_id', $teacher->id)
            ->where('status', 'active')
            ->orderBy('grade')
            ->orderBy('name')
            ->get();

        foreach ($taught as $class) {
            if (isset($rows[$class->id])) {
                $rows[$class->id]['name'] = $class->name;
                $rows[$class->id]['grade'] = $class->grade;
                $rows[$class->id]['format'] = $class->format?->value;

                continue;
            }

            $rows[$class->id] = [
                'id' => $class->id,
                'name' => $class->name,
                'grade' => $class->grade,
                'format' => $class->format?->value,
                'teacher_percent' => (string) $class->teacher_percent,
                'institute_percent' => (string) $class->institute_percent,
                'collected_amount' => '0.00',
                'teacher_amount' => '0.00',
                'institute_net' => '0.00',
                'platform_amount' => '0.00',
            ];
        }

        $classes = array_values($rows);
        usort($classes, fn (array $left, array $right): int => [$left['grade'] ?? '', $left['name']] <=> [$right['grade'] ?? '', $right['name']]);

        return [
            'collected_amount' => $this->sum($classes, 'collected_amount'),
            'payout_amount' => $this->sum($classes, 'teacher_amount'),
            'institute_net' => $this->sum($classes, 'institute_net'),
            'platform_amount' => $this->sum($classes, 'platform_amount'),
            'basis' => 'class_percentage',
            'classes' => $classes,
        ];
    }

    /**
     * @param  list<array<string, mixed>>  $rows
     */
    private function sum(array $rows, string $key): string
    {
        $total = '0.00';

        foreach ($rows as $row) {
            $total = FeeMath::add($total, (string) $row[$key]);
        }

        return $total;
    }
}
