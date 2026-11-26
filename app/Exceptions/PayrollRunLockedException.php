<?php

namespace App\Exceptions;

use RuntimeException;

class PayrollRunLockedException extends RuntimeException
{
    public function __construct(string $period = '')
    {
        parent::__construct('كشف المرتبات '.$period.' معتمد أو تم صرفه ولا يمكن إعادة حسابه. لإعادة الحساب يجب إعادة فتحه كمسودة (صلاحية "إعادة فتح كشف معتمد").');
    }
}
