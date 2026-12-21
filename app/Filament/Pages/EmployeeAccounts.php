<?php

namespace App\Filament\Pages;

use App\Filament\Concerns\HasPagePermission;
use App\Filament\Concerns\ResolvesCompanyField;
use App\Models\Company;
use App\Models\EmployeeAccount;
use App\Services\EmployeeAccountService;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use UnitEnum;

class EmployeeAccounts extends Page
{
    use HasPagePermission;
    use ResolvesCompanyField;

    protected string $view = 'filament.pages.employee-accounts';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-identification';

    protected static UnitEnum|string|null $navigationGroup = 'التهيئة';

    // Explicit gap: nothing else in the التهيئة group uses 60/61, so this page
    // always sits directly above مواقع البصمة (61) with no item in between.
    protected static ?int $navigationSort = 60;

    protected static ?string $navigationLabel = 'حسابات الموظفين';

    protected static ?string $title = 'حسابات الموظفين';

    protected static ?string $permissionName = 'employees.manage';

    public $companyId = null;

    /** إجبار الموظف على تغيير كلمة المرور عند أول دخول. */
    public bool $forceChange = true;

    /** @var array<int, array<string, mixed>> */
    public array $generated = [];

    public string $generatedFor = '';

    public string $generatedAt = '';

    /** @var array<int, string> */
    public array $companies = [];

    /** @var array<int, \App\Models\EmployeeAccount> */
    public array $accountsList = [];

    /** اسم الشركة المختارة، يُطبع في رأس مستند الطباعة. */
    public string $selectedCompanyName = 'كل الشركات';

    /** تاريخ الطباعة، يُطبع في رأس مستند الطباعة. */
    public string $printDate = '';

    /** توكن النسخة المطبوعة من كلمات المرور (يعيش في الكاش 20 دقيقة فقط). */
    public string $printBatchToken = '';

    /** الشركة التي تُطبع بياناتها (تُحدد عند التوليد أو إعادة تعيين كلمة مرور). */
    public int $printCompanyId = 0;

    /** رابط نسخة الطباعة المستقلة. */
    public string $printUrl = '';

    public function mount(): void
    {
        $this->companyId = self::defaultCompanyId();
        $this->companies = self::companyOptions();
        $this->printDate = now()->format('Y-m-d H:i');
        $this->printCompanyId = (int) $this->companyId;
        $this->syncSelectedCompanyName();
        $this->refreshAccounts();
        $this->refreshPrintUrl();
    }

    public function updatedCompanyId(): void
    {
        $this->printCompanyId = (int) $this->companyId;
        $this->syncSelectedCompanyName();
        $this->refreshAccounts();
        $this->refreshPrintUrl();
    }

    /** يحفظ نسخة مؤقتة من كلمات المرور الجديدة لنسخة الطباعة. */
    protected function storePrintBatch(array $rows): void
    {
        if ($rows === [] || $this->printCompanyId <= 0) {
            $this->printBatchToken = '';

            return;
        }

        $token = Str::random(40);

        Cache::put('employee-accounts-print:' . $token, [
            'user_id' => (int) auth()->id(),
            'company_id' => (int) $this->printCompanyId,
            'rows' => $rows,
            'at' => now()->format('Y-m-d H:i'),
        ], now()->addMinutes(20));

        $this->printBatchToken = $token;
    }

    protected function refreshPrintUrl(): void
    {
        $companyId = $this->printCompanyId > 0 ? $this->printCompanyId : (int) $this->companyId;

        if ($companyId <= 0) {
            $this->printUrl = '';

            return;
        }

        $params = ['company' => $companyId];

        if ($this->printBatchToken !== '') {
            $params['batch'] = $this->printBatchToken;
        }

        $this->printUrl = route('employee-accounts.print', $params);
    }

    protected function syncSelectedCompanyName(): void
    {
        $id = (int) $this->companyId;

        $this->selectedCompanyName = $id > 0
            ? (string) ($this->companies[$id] ?? 'كل الشركات')
            : 'كل الشركات';
    }

    protected function refreshAccounts(): void
    {
        $this->accountsList = $this->accounts();
    }

    public function generate(): void
    {
        $company = Company::query()->find((int) $this->companyId);

        if (! $company) {
            Notification::make()
                ->title('برجاء اختيار الشركة أولاً')
                ->warning()
                ->send();

            return;
        }

        if (! $this->canManageCompany($company)) {
            Notification::make()
                ->title('لا تملك صلاحية على هذه الشركة')
                ->danger()
                ->send();

            return;
        }

        $rows = app(EmployeeAccountService::class)->generateForCompany($company, $this->forceChange);

        $this->generated = $rows;
        $this->generatedFor = $company->name;
        $this->generatedAt = now()->format('Y-m-d H:i');

        $this->printCompanyId = (int) $company->id;
        $this->storePrintBatch($rows);
        $this->refreshPrintUrl();

        Notification::make()
            ->title(count($rows) > 0 ? 'تم إنشاء ' . count($rows) . ' حساب' : 'لا يوجد موظفون بدون حساب')
            ->body(count($rows) > 0 ? 'كلمات المرور ظاهرة الآن فقط، برجاء طباعتها أو نسخها قبل مغادرة الصفحة.' : 'كل الموظفين النشطين لديهم حسابات بالفعل.')
            ->success()
            ->send();

        $this->refreshAccounts();
    }

    /** @return array<int, EmployeeAccount> */
    public function accounts(): array
    {
        return EmployeeAccount::query()
            ->with(['employee', 'company'])
            ->when($this->companyId, fn ($query) => $query->where('company_id', (int) $this->companyId))
            ->orderBy('username')
            ->limit(500)
            ->get()
            ->all();
    }

    public function resetPassword(int $accountId): void
    {
        $account = $this->findAccount($accountId);

        if (! $account) {
            return;
        }

        $password = app(EmployeeAccountService::class)->resetPassword($account, true);

        $this->generated = [[
            'employee_code' => $account->employee?->employee_code,
            'name' => $account->employee?->name,
            'username' => $account->username,
            'password' => $password,
        ]];
        $this->generatedFor = $account->company?->name ?? '';
        $this->generatedAt = now()->format('Y-m-d H:i');

        $this->printCompanyId = (int) $account->company_id;
        $this->storePrintBatch($this->generated);
        $this->refreshPrintUrl();

        Notification::make()
            ->title('تم إنشاء كلمة مرور جديدة')
            ->body('كلمة المرور ظاهرة الآن فقط، برجاء تسليمها للموظف.')
            ->success()
            ->send();

        $this->refreshAccounts();
    }

    public function approveDevice(int $accountId): void
    {
        $account = $this->findAccount($accountId);

        if (! $account) {
            return;
        }

        $approved = app(EmployeeAccountService::class)->approveDevice($account);

        Notification::make()
            ->title($approved ? 'تم اعتماد الجهاز' : 'لا يوجد جهاز بانتظار الاعتماد')
            ->success()
            ->send();

        $this->refreshAccounts();
    }

    public function resetDevice(int $accountId): void
    {
        $account = $this->findAccount($accountId);

        if (! $account) {
            return;
        }

        app(EmployeeAccountService::class)->resetDevice($account);

        Notification::make()
            ->title('تم فصل الجهاز')
            ->body('أول تسجيل دخول ناجح من أي جهاز سيتم ربطه تلقائياً.')
            ->success()
            ->send();

        $this->refreshAccounts();
    }

    public function toggleActive(int $accountId): void
    {
        $account = $this->findAccount($accountId);

        if (! $account) {
            return;
        }

        $account->forceFill(['is_active' => ! $account->is_active])->save();

        Notification::make()
            ->title($account->is_active ? 'تم تنشيط الحساب' : 'تم إيقاف الحساب')
            ->success()
            ->send();

        $this->refreshAccounts();
    }

    protected function findAccount(int $accountId): ?EmployeeAccount
    {
        $query = EmployeeAccount::query()->with(['employee', 'company']);

        $user = auth()->user();

        if ($user && ! $user->hasRole('super_admin')) {
            $query->whereIn('company_id', $user->activeCompanyIds());
        }

        return $query->find($accountId);
    }

    protected function canManageCompany(Company $company): bool
    {
        $user = auth()->user();

        if (! $user) {
            return false;
        }

        if ($user->hasRole('super_admin')) {
            return true;
        }

        return in_array((int) $company->id, array_map('intval', $user->activeCompanyIds()), true);
    }
}
