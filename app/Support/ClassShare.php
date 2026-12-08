<?php

namespace App\Support;

use App\Enums\ClassFormat;

class ClassShare
{
    /**
     * Starting splits used by Sri Lankan institutes. A hall class carries the hall,
     * reception, and advertising, so the institute keeps more. A group class is a
     * smaller room, so the teacher keeps more. Either split can be changed per class.
     *
     * @return array{teacher_percent: string, institute_percent: string}
     */
    public static function defaults(ClassFormat $format): array
    {
        return match ($format) {
            ClassFormat::Hall => ['teacher_percent' => '60.00', 'institute_percent' => '40.00'],
            ClassFormat::Group => ['teacher_percent' => '75.00', 'institute_percent' => '25.00'],
        };
    }

    public static function balances(string $teacherPercent, string $institutePercent): bool
    {
        return FeeMath::cents($teacherPercent) + FeeMath::cents($institutePercent) === 10000;
    }

    /**
     * Split one class-fee payment.
     *
     * The teacher and institute percentages are of the fee and add up to 100.
     * The platform commission is also a percentage of that same fee, and it is
     * taken from the institute share so a rate change does not rewrite the
     * teacher's agreed percentage.
     *
     * @return array{
     *     teacher_percent: string,
     *     teacher_amount: string,
     *     institute_percent: string,
     *     institute_amount: string,
     *     platform_percent: string,
     *     platform_amount: string,
     *     institute_net: string
     * }
     */
    public static function allocate(string $amount, string $teacherPercent, string $institutePercent, string $platformPercent): array
    {
        $teacherAmount = FeeMath::percentOf($amount, $teacherPercent);
        $instituteAmount = FeeMath::sub($amount, $teacherAmount);
        $platformAmount = FeeMath::percentOf($amount, $platformPercent);

        return [
            'teacher_percent' => FeeMath::money($teacherPercent),
            'teacher_amount' => $teacherAmount,
            'institute_percent' => FeeMath::money($institutePercent),
            'institute_amount' => $instituteAmount,
            'platform_percent' => FeeMath::money($platformPercent),
            'platform_amount' => $platformAmount,
            'institute_net' => FeeMath::sub($instituteAmount, $platformAmount),
        ];
    }
}
