<?php

namespace App\Filament\Resources\Companies;

use App\Filament\Concerns\HasResourcePermissions;
use App\Filament\Resources\Companies\Pages\CreateCompany;
use App\Filament\Resources\Companies\Pages\EditCompany;
use App\Filament\Resources\Companies\Pages\ListCompanies;
use App\Filament\Resources\Companies\Pages\ViewCompany;
use App\Filament\Resources\Companies\Schemas\CompanyForm;
use App\Filament\Resources\Companies\Schemas\CompanyInfolist;
use App\Filament\Resources\Companies\Tables\CompaniesTable;
use App\Models\Company;
use BackedEnum;
use Illuminate\Contracts\Auth\Authenticatable;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class CompanyResource extends Resource
{
    use HasResourcePermissions;

    protected static ?string $model = Company::class;
    protected static ?string $permissionPrefix = 'companies';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-building-office';
    protected static UnitEnum|string|null $navigationGroup = 'الإدارة';
    protected static ?string $navigationLabel = 'الشركات';
    protected static ?string $modelLabel = 'شركة';
    protected static ?string $pluralModelLabel = 'الشركات';
    protected static ?string $recordTitleAttribute = 'name';

    public static function getEloquentQuery(): Builder
    {
        return static::scopeToUserCompanies(
            parent::getEloquentQuery()->with(['currentSubscription.plan']),
            auth()->user(),
        );
    }

    /**
     * تصفية الشركات على مستوى الاستعلام نفسه، مش بإخفاء عنصر القائمة.
     *
     * السوبر أدمن بيشوف كل الشركات. أي مستخدم تاني بيشوف الشركات اللي هو عضو
     * نشط فيها فقط (نفس مصدر activeCompanyIds المستخدم في باقي التطبيق).
     * أي محاولة تفتح سجل شركة تانية بالرابط بترجع 404 لأن Filament بيحل
     * السجل من نفس الاستعلام المفلتر.
     *
     * الدالة مستقلة عن Filament عشان تتختبر مباشرة.
     */
    public static function scopeToUserCompanies(Builder $query, ?Authenticatable $user): Builder
    {
        if (! $user) {
            return $query->whereRaw('1 = 0');
        }

        if (method_exists($user, 'hasRole') && $user->hasRole('super_admin')) {
            return $query;
        }

        $companyIds = method_exists($user, 'activeCompanyIds')
            ? array_values(array_map('intval', (array) $user->activeCompanyIds()))
            : [];

        if ($companyIds === []) {
            return $query->whereRaw('1 = 0');
        }

        return $query->whereIn('companies.id', $companyIds);
    }

    public static function form(Schema $schema): Schema
    {
        return CompanyForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return CompanyInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return CompaniesTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCompanies::route('/'),
            'create' => CreateCompany::route('/create'),
            'view' => ViewCompany::route('/{record}'),
            'edit' => EditCompany::route('/{record}/edit'),
        ];
    }
}

