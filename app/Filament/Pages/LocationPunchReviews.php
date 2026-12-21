<?php

namespace App\Filament\Pages;

use App\Filament\Concerns\HasPagePermission;
use App\Models\PendingLocationPunch;
use App\Services\LocationPunchService;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Schema;
use UnitEnum;

class LocationPunchReviews extends Page
{
    use HasPagePermission;

    protected string $view = 'filament.pages.location-punch-reviews';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-shield-exclamation';

    protected static UnitEnum|string|null $navigationGroup = 'التشغيل';

    protected static ?int $navigationSort = 5;

    protected static ?string $navigationLabel = 'مراجعة بصمات الموقع';

    protected static ?string $title = 'مراجعة بصمات الموقع';

    protected static ?string $permissionName = 'attendance.manage';

    /** @var array<int, array<string, mixed>> */
    public array $pending = [];

    /** @var array<int, array<string, mixed>> */
    public array $recent = [];

    public function mount(): void
    {
        $this->refreshRows();
    }

    public function refreshRows(): void
    {
        $this->pending = $this->pendingRows();
        $this->recent = $this->recentRows();
    }

    public static function getNavigationBadge(): ?string
    {
        if (! Schema::hasTable('pending_location_punches')) {
            return null;
        }

        $count = PendingLocationPunch::query()
            ->where('status', PendingLocationPunch::STATUS_PENDING)
            ->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    /** @return array<int, array<string, mixed>> */
    public function pendingRows(): array
    {
        return PendingLocationPunch::query()
            ->with(['employee', 'location'])
            ->where('status', PendingLocationPunch::STATUS_PENDING)
            ->orderBy('punch_time')
            ->limit(200)
            ->get()
            ->map(fn (PendingLocationPunch $punch): array => $this->row($punch))
            ->all();
    }

    /** @return array<int, array<string, mixed>> */
    public function recentRows(): array
    {
        return PendingLocationPunch::query()
            ->with(['employee', 'location', 'reviewer'])
            ->whereIn('status', [PendingLocationPunch::STATUS_APPROVED, PendingLocationPunch::STATUS_REJECTED])
            ->orderByDesc('reviewed_at')
            ->limit(30)
            ->get()
            ->map(fn (PendingLocationPunch $punch): array => $this->row($punch))
            ->all();
    }

    /** @return array<string, mixed> */
    protected function row(PendingLocationPunch $punch): array
    {
        return [
            'id' => $punch->id,
            'employee' => $punch->employee?->name ?? '—',
            'code' => $punch->employee?->employee_code ?? '—',
            'time' => $punch->punch_time?->format('Y-m-d H:i') ?? '—',
            'direction' => $punch->directionLabel(),
            'location' => $punch->location?->name ?? '—',
            'distance' => $punch->distance_m !== null ? (string) round((float) $punch->distance_m) . ' م' : '—',
            'accuracy' => $punch->accuracy_m !== null ? (string) round((float) $punch->accuracy_m) . ' م' : '—',
            'reason' => $punch->flag_reason ?? '—',
            'status' => $punch->status,
            'reviewer' => $punch->reviewer?->name ?? '—',
            'reviewed_at' => $punch->reviewed_at?->format('Y-m-d H:i') ?? '—',
        ];
    }

    public function approve(int $punchId): void
    {
        $punch = PendingLocationPunch::query()->find($punchId);

        if (! $punch) {
            return;
        }

        $done = app(LocationPunchService::class)->approve($punch, auth()->id());

        Notification::make()
            ->title($done ? 'تم اعتماد البصمة واحتسابها في الحضور' : 'لم يتم اعتماد البصمة')
            ->success()
            ->send();
        $this->refreshRows();
    }

    public function reject(int $punchId): void
    {
        $punch = PendingLocationPunch::query()->find($punchId);

        if (! $punch) {
            return;
        }

        $done = app(LocationPunchService::class)->reject($punch, auth()->id(), 'مرفوضة من شاشة المراجعة');

        Notification::make()
            ->title($done ? 'تم رفض البصمة' : 'لم يتم رفض البصمة')
            ->warning()
            ->send();
        $this->refreshRows();
    }

    public function approveAll(): void
    {
        $service = app(LocationPunchService::class);
        $approved = 0;

        PendingLocationPunch::query()
            ->where('status', PendingLocationPunch::STATUS_PENDING)
            ->orderBy('punch_time')
            ->limit(200)
            ->get()
            ->each(function (PendingLocationPunch $punch) use ($service, &$approved): void {
                if ($service->approve($punch, auth()->id())) {
                    $approved++;
                }
            });

        Notification::make()
            ->title($approved > 0 ? 'تم اعتماد ' . $approved . ' بصمة' : 'لا توجد بصمات بانتظار المراجعة')
            ->success()
            ->send();
        $this->refreshRows();
    }
}
