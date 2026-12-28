<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * القيم اللي عمود attendances.status المفروض يقبلها.
     *
     * @var array<int, string>
     */
    private array $values = [
        'present',
        'absent',
        'late',
        'missing_check_in',
        'missing_check_out',
        'wrong_shift',
        'early_leave',
        'holiday',
        'off_day',
        'overtime',
        'leave',
        'rejected_leave',
        'late_early_leave',
    ];

    /**
     * عمود status معرّف ENUM، وشاشة تعديل الحضور بتكتب القيمة late_early_leave
     * («متأخر + خروج مبكر») وهي مش موجودة في القيم، فالتعديل اليدوي كان بيفشل بـ
     * Data truncated for column 'status'. القيمة بتتضاف في آخر القائمة عشان
     * ترتيب القيم القديمة ما يتغيّرش (الـ ENUM بيخزّن ترتيب القيمة).
     */
    public function up(): void
    {
        $this->rebuild($this->values);
    }

    public function down(): void
    {
        if (! Schema::hasTable('attendances')) {
            return;
        }

        // قبل الرجوع، أي صف بالقيمة الجديدة يتحول لقيمة موجودة أصلًا.
        DB::table('attendances')->where('status', 'late_early_leave')->update(['status' => 'late']);

        $this->rebuild(array_values(array_diff($this->values, ['late_early_leave'])));
    }

    /**
     * @param  array<int, string>  $values
     */
    private function rebuild(array $values): void
    {
        if (! Schema::hasTable('attendances')) {
            return;
        }

        $column = DB::selectOne(
            'select IS_NULLABLE as is_nullable from information_schema.COLUMNS'
            . ' where TABLE_SCHEMA = database() and TABLE_NAME = ? and COLUMN_NAME = ?',
            ['attendances', 'status']
        );

        if ($column === null) {
            return;
        }

        $nullability = strtoupper((string) ($column->is_nullable ?? 'NO')) === 'YES' ? 'NULL' : 'NOT NULL';

        $list = implode(',', array_map(static fn (string $value): string => "'" . $value . "'", $values));

        DB::statement(
            'ALTER TABLE `attendances` MODIFY COLUMN `status` ENUM(' . $list . ') '
            . $nullability . " DEFAULT 'present'"
        );
    }
};
