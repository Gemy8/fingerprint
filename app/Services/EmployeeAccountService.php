<?php

namespace App\Services;

use App\Models\Company;
use App\Models\Employee;
use App\Models\EmployeeAccount;
use Illuminate\Support\Str;

class EmployeeAccountService
{
    /**
     * Create a portal account for every active employee of the company who does not have one yet.
     * The plain password is returned only once, so the admin can hand it out.
     *
     * @return array<int, array<string, mixed>>
     */
    public function generateForCompany(Company $company, bool $forceChange = true): array
    {
        $employees = Employee::query()
            ->where('company_id', $company->id)
            ->where('status', true)
            ->whereDoesntHave('account')
            ->orderBy('employee_code')
            ->get();

        $rows = [];

        foreach ($employees as $employee) {
            $rows[] = $this->createFor($employee, $forceChange);
        }

        return $rows;
    }

    /**
     * @return array<string, mixed>
     */
    public function createFor(Employee $employee, bool $forceChange = true): array
    {
        $password = $this->generatePassword();

        $account = EmployeeAccount::query()->create([
            'company_id' => $employee->company_id,
            'employee_id' => $employee->id,
            'username' => $this->uniqueUsername($employee),
            'password' => $password,
            'must_change_password' => $forceChange,
            'is_active' => true,
        ]);

        return [
            'employee_id' => $employee->id,
            'employee_code' => $employee->employee_code,
            'name' => $employee->name,
            'username' => $account->username,
            'password' => $password,
        ];
    }

    /**
     * Returns the account of the employee, creating one when it is missing.
     * "password" is null when the account already existed.
     *
     * @return array{account: EmployeeAccount, password: ?string}
     */
    public function ensureFor(Employee $employee, bool $forceChange = true): array
    {
        $account = $employee->account;

        if ($account) {
            return ['account' => $account, 'password' => null];
        }

        $created = $this->createFor($employee, $forceChange);
        $account = EmployeeAccount::query()->withoutGlobalScopes()->where('employee_id', $employee->id)->firstOrFail();

        return ['account' => $account, 'password' => $created['password']];
    }

    public function resetPassword(EmployeeAccount $account, bool $forceChange = true): string
    {
        $password = $this->generatePassword();

        $account->forceFill([
            'password' => $password,
            'must_change_password' => $forceChange,
            'failed_attempts' => 0,
            'locked_until' => null,
        ])->save();

        return $password;
    }

    /** Accept the device the employee last tried to sign in from. */
    public function approveDevice(EmployeeAccount $account): bool
    {
        if (! $account->hasPendingDevice()) {
            return false;
        }

        $account->forceFill([
            'device_token_hash' => $account->pending_device_token_hash,
            'device_bound_at' => now(),
            'pending_device_token_hash' => null,
            'device_requested_at' => null,
            'failed_attempts' => 0,
            'locked_until' => null,
        ])->save();

        return true;
    }

    /** Forget the bound device: the next successful login binds a new one. */
    public function resetDevice(EmployeeAccount $account): void
    {
        $account->forceFill([
            'device_token_hash' => null,
            'device_bound_at' => null,
            'pending_device_token_hash' => null,
            'device_requested_at' => null,
        ])->save();
    }

    /** Username derived from the employee code, kept unique across the whole system. */
    public function uniqueUsername(Employee $employee): string
    {
        $base = preg_replace('/[^A-Za-z0-9_.\-]/', '', (string) $employee->employee_code);
        $base = trim((string) $base);

        if ($base === '') {
            $base = 'emp' . $employee->id;
        }

        $base = Str::limit($base, 40, '');
        $candidate = $base;
        $suffix = 1;

        while (EmployeeAccount::query()->withoutGlobalScopes()->where('username', $candidate)->exists()) {
            $suffix++;
            $candidate = $base . '-' . $suffix;
        }

        return $candidate;
    }

    /** Readable password without look-alike characters, always containing a letter and a digit. */
    public function generatePassword(): string
    {
        $length = max(8, (int) config('hr.portal_password_length', 8));
        $letters = 'abcdefghjkmnpqrstuvwxyz';
        $digits = '23456789';
        $pool = $letters . strtoupper($letters) . $digits;

        $password = $letters[random_int(0, strlen($letters) - 1)] . $digits[random_int(0, strlen($digits) - 1)];

        for ($i = 2; $i < $length; $i++) {
            $password .= $pool[random_int(0, strlen($pool) - 1)];
        }

        return str_shuffle($password);
    }
}
