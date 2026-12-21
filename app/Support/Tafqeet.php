<?php

namespace App\Support;

/**
 * تفقيط المبالغ: تحويل الرقم إلى كلمات عربية لاستخدامه في كشوف الرواتب.
 *
 * مثال: 9284.82 => "تسعة آلاف ومائتان وأربعة وثمانون جنيهًا مصريًا واثنان وثمانون قرشًا لا غير"
 */
class Tafqeet
{
    private const ONES = ['', 'واحد', 'اثنان', 'ثلاثة', 'أربعة', 'خمسة', 'ستة', 'سبعة', 'ثمانية', 'تسعة'];

    private const TEENS = [
        'عشرة', 'أحد عشر', 'اثنا عشر', 'ثلاثة عشر', 'أربعة عشر', 'خمسة عشر',
        'ستة عشر', 'سبعة عشر', 'ثمانية عشر', 'تسعة عشر',
    ];

    private const TENS = ['', 'عشرة', 'عشرون', 'ثلاثون', 'أربعون', 'خمسون', 'ستون', 'سبعون', 'ثمانون', 'تسعون'];

    private const HUNDREDS = [
        '', 'مائة', 'مائتان', 'ثلاثمائة', 'أربعمائة', 'خمسمائة',
        'ستمائة', 'سبعمائة', 'ثمانمائة', 'تسعمائة',
    ];

    /** لكل مقياس: المفرد، المثنى، الجمع (3-10)، التمييز (11 فأكثر). */
    private const SCALES = [
        ['', '', '', '', ''],
        ['ألف', 'ألفان', 'آلاف', 'ألفًا', 'ألفا'],
        ['مليون', 'مليونان', 'ملايين', 'مليونًا', 'مليونا'],
        ['مليار', 'ملياران', 'مليارات', 'مليارًا', 'مليارا'],
    ];

    /**
     * رقم صحيح إلى كلمات عربية.
     *
     * $beforeNoun = true تجعل آخر مجموعة في صيغة الإضافة قبل الاسم
     * (مائتا جنيه بدلًا من مائتان جنيه).
     */
    public static function number(int $number, bool $beforeNoun = false): string
    {
        $number = (int) $number;

        if ($number === 0) {
            return 'صفر';
        }

        $negative = $number < 0;
        $number = abs($number);

        $groups = [];
        while ($number > 0) {
            $groups[] = $number % 1000;
            $number = intdiv($number, 1000);
        }

        // آخر مجموعة يُنطق بها هي التي تحدد صيغة الاسم الذي بعدها.
        $lastSpokenIndex = 0;
        foreach ($groups as $index => $value) {
            if ($value > 0) {
                $lastSpokenIndex = $index;
                break;
            }
        }

        $parts = [];
        foreach (array_reverse($groups, true) as $index => $value) {
            if ($value === 0) {
                continue;
            }

            $scale = self::SCALES[$index] ?? null;
            $isLastGroup = $index === 0;
            $isLastSpoken = $index === $lastSpokenIndex;
            $constructScale = $beforeNoun && $isLastSpoken;

            if ($isLastGroup || $scale === null) {
                $parts[] = self::belowThousand($value, $beforeNoun && $isLastSpoken);

                continue;
            }

            if ($value === 1) {
                $parts[] = $scale[0];
            } elseif ($value === 2) {
                $parts[] = $constructScale ? $scale[4] : $scale[1];
            } elseif ($value <= 10) {
                $parts[] = self::belowThousand($value) . ' ' . $scale[2];
            } else {
                $parts[] = self::belowThousand($value, true) . ' ' . ($constructScale ? $scale[0] : $scale[3]);
            }
        }

        return ($negative ? 'سالب ' : '') . implode(' و', $parts);
    }

    /** مبلغ بالجنيه المصري إلى كلمات، جاهزًا للطباعة في كشف الراتب. */
    public static function egp(float $amount): string
    {
        $amount = round((float) $amount, 2);
        $negative = $amount < 0;
        $amount = abs($amount);

        $pounds = (int) floor($amount + 0.000001);
        $piasters = (int) round(($amount - $pounds) * 100);

        if ($piasters >= 100) {
            $pounds += intdiv($piasters, 100);
            $piasters %= 100;
        }

        // صيغة الجنيه تتبع آخر رقم في المبلغ: مائتا جنيه / ثلاثة جنيهات / خمسون جنيهًا.
        $lastGroup = $pounds % 1000;
        $remainder = $pounds % 100;
        $construct = $pounds > 2 && ($lastGroup === 0 || $remainder === 0);

        // صيغة إضافة للرقم الأخير: مائتا جنيه / ألفا جنيه / أحد عشر ألف جنيه.
        $beforeNoun = $construct && ($remainder === 0 || $lastGroup === 0);
        $words = $pounds > 2 ? self::number($pounds, $beforeNoun) : ($pounds === 0 ? 'صفر' : '');

        $phrases = [trim($words . ' ' . self::poundsForm($pounds, $remainder, $lastGroup))];

        if ($piasters > 0) {
            $phrases[] = self::number($piasters) . ' ' . self::piastersForm($piasters);
        }

        return ($negative ? 'سالب ' : '') . implode(' و', $phrases) . ' لا غير';
    }

    private static function poundsForm(int $pounds, int $remainder, int $lastGroup): string
    {
        if ($pounds === 0) {
            return 'جنيه';
        }

        if ($pounds === 1) {
            return 'جنيه واحد مصري';
        }

        if ($pounds === 2) {
            return 'جنيهان مصريان';
        }

        if ($remainder >= 3 && $remainder <= 10 && $lastGroup !== 0) {
            return 'جنيهات مصرية';
        }

        if ($remainder >= 11 && $remainder <= 99) {
            return 'جنيهًا مصريًا';
        }

        return 'جنيه مصري';
    }

    private static function piastersForm(int $piasters): string
    {
        if ($piasters === 1) {
            return 'قرش واحد';
        }

        if ($piasters === 2) {
            return 'قرشان';
        }

        if ($piasters >= 3 && $piasters <= 10) {
            return 'قروش';
        }

        if ($piasters % 10 === 0 || $piasters >= 11) {
            return 'قرشًا';
        }

        return 'قرش';
    }

    private static function belowThousand(int $value, bool $beforeNoun = false): string
    {
        $parts = [];

        $hundreds = intdiv($value, 100);
        $remainder = $value % 100;

        if ($hundreds > 0) {
            // "مائتان" تصبح "مائتا" قبل الاسم: مائتا جنيه.
            $parts[] = ($beforeNoun && $hundreds === 2) ? 'مائتا' : self::HUNDREDS[$hundreds];
        }

        if ($remainder >= 10 && $remainder < 20) {
            $parts[] = self::TEENS[$remainder - 10];
        } else {
            $tens = intdiv($remainder, 10);
            $ones = $remainder % 10;

            if ($ones > 0) {
                $parts[] = self::ONES[$ones];
            }

            if ($tens > 0) {
                $parts[] = self::TENS[$tens];
            }
        }

        return implode(' و', $parts);
    }
}
