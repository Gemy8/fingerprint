<?php

namespace App\Models;

use App\Models\Concerns\ScopesByCompanyMembership;
use Illuminate\Database\Eloquent\Model;

/**
 * سطر واحد في سجل التعديلات: مين عمل إيه، على أنهي سجل، وإيه اللي اتغير.
 */
class AttendanceAudit extends Model
{
    use ScopesByCompanyMembership;

    /** الجدول بياخد created_at بس. */
    public const UPDATED_AT = null;

    public const ACTION_CREATED = 'created';

    public const ACTION_UPDATED = 'updated';

    public const ACTION_DELETED = 'deleted';

    public const ACTION_IMPORTED = 'imported';

    public const ACTION_SYNCED = 'synced';

    public const ACTION_APPROVED = 'approved';

    public const ACTION_REJECTED = 'rejected';

    protected $table = 'attendance_audit';

    protected $fillable = [
        'company_id',
        'actor_id',
        'action',
        'auditable_type',
        'auditable_id',
        'employee_id',
        'employee_name',
        'old_values',
        'new_values',
        'ip',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'old_values' => 'array',
            'new_values' => 'array',
            'created_at' => 'datetime',
        ];
    }

    /** @return array<string, string> */
    public static function actionLabels(): array
    {
        return [
            self::ACTION_CREATED => 'إنشاء',
            self::ACTION_UPDATED => 'تعديل',
            self::ACTION_DELETED => 'حذف',
            self::ACTION_IMPORTED => 'استيراد ملف',
            self::ACTION_SYNCED => 'مزامنة جهاز',
            self::ACTION_APPROVED => 'اعتماد بصمة',
            self::ACTION_REJECTED => 'رفض بصمة',
        ];
    }

    /** @return array<string, string> */
    public static function actionColors(): array
    {
        return [
            self::ACTION_CREATED => 'success',
            self::ACTION_UPDATED => 'warning',
            self::ACTION_DELETED => 'danger',
            self::ACTION_IMPORTED => 'info',
            self::ACTION_SYNCED => 'info',
            self::ACTION_APPROVED => 'success',
            self::ACTION_REJECTED => 'danger',
        ];
    }

    public function actor()
    {
        return $this->belongsTo(User::class, 'actor_id');
    }

    public function employee()
    {
        return $this->belongsTo(Employee::class);
    }

    public function company()
    {
        return $this->belongsTo(Company::class);
    }
}
