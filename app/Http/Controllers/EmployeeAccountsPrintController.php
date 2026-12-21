<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Models\EmployeeAccount;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;

class EmployeeAccountsPrintController extends Controller
{
    public function show(Request $request): Response
    {
        $user = $request->user();

        abort_if($user === null, 403, 'برجاء تسجيل الدخول.');

        $isSuperAdmin = method_exists($user, 'hasRole') && $user->hasRole('super_admin');

        abort_unless(
            $isSuperAdmin || $user->can('employees.manage'),
            403,
            'لا تملك صلاحية طباعة بيانات الحسابات.',
        );

        if (method_exists($user, 'panelAccessDeniedMessage')) {
            $denied = $user->panelAccessDeniedMessage();

            abort_if($denied !== null, 403, (string) $denied);
        }

        $companyId = (int) $request->query('company', 0);

        abort_if($companyId <= 0, 400, 'برجاء اختيار الشركة أولاً قبل الطباعة.');

        $allowedIds = array_map('intval', $isSuperAdmin
            ? Company::query()->pluck('id')->all()
            : $user->activeCompanyIds());

        abort_unless(in_array($companyId, $allowedIds, true), 403, 'هذه الشركة غير متاحة لحسابك.');

        $company = Company::query()->find($companyId);

        abort_if($company === null, 404, 'الشركة غير موجودة.');

        $accounts = EmployeeAccount::query()
            ->with(['employee', 'company'])
            ->where('company_id', $company->id)
            ->orderBy('username')
            ->limit(1000)
            ->get();

        $batch = $this->resolveBatch($request, (int) $user->id, (int) $company->id);

        return response()->view('print.employee-accounts', [
            'company' => $company,
            'companyName' => $company->name,
            'printedAt' => now()->format('Y-m-d H:i'),
            'accounts' => $accounts,
            'credentials' => $batch['rows'] ?? [],
            'credentialsAt' => $batch['at'] ?? null,
            'portalUrl' => url('/portal/login'),
        ]);
    }

    /**
     * كلمات المرور لا تُحفظ، فتُحفظ نسخة مؤقتة (20 دقيقة) مربوطة بالمستخدم والشركة
     * عشان نسخة الطباعة تقدر تعرضها مرة واحدة.
     *
     * @return array{rows: array<int, array<string, mixed>>, at: string}|null
     */
    protected function resolveBatch(Request $request, int $userId, int $companyId): ?array
    {
        $token = (string) $request->query('batch', '');

        if ($token === '' || preg_match('/^[A-Za-z0-9]{16,64}$/', $token) !== 1) {
            return null;
        }

        $payload = Cache::get('employee-accounts-print:' . $token);

        if (! is_array($payload)) {
            return null;
        }

        if ((int) ($payload['user_id'] ?? 0) !== $userId) {
            return null;
        }

        if ((int) ($payload['company_id'] ?? 0) !== $companyId) {
            return null;
        }

        return [
            'rows' => (array) ($payload['rows'] ?? []),
            'at' => (string) ($payload['at'] ?? ''),
        ];
    }
}
