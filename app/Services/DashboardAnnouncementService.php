<?php

namespace App\Services;

use App\Models\DashboardAnnouncement;
use App\Models\User;
use Illuminate\Support\Carbon;

class DashboardAnnouncementService
{
    public function forUser(?User $user, ?int $companyId = null): ?DashboardAnnouncement
    {
        if (! $user || $user->hasRole('super_admin')) {
            return null;
        }

        $companyIds = $companyId ? [$companyId] : $user->activeCompanyIds();

        if ($companyIds === []) {
            return null;
        }

        $now = now('Africa/Cairo');

        return DashboardAnnouncement::query()
            ->where('is_active', true)
            ->where(function ($query) use ($now): void {
                $query->whereNull('starts_at')->orWhere('starts_at', '<=', $now);
            })
            ->where(function ($query) use ($now): void {
                $query->whereNull('ends_at')->orWhere('ends_at', '>=', $now);
            })
            ->where(function ($query) use ($companyIds): void {
                $query->where('scope', 'all')
                    ->orWhere(function ($companyQuery) use ($companyIds): void {
                        $companyQuery
                            ->where('scope', 'company')
                            ->whereIn('company_id', $companyIds);
                    });
            })
            ->orderByRaw("case when scope = 'company' then 0 else 1 end")
            ->latest('updated_at')
            ->first();
    }

    public function colorPalette(string $color): array
    {
        return match ($color) {
            'red' => [
                'background' => 'linear-gradient(135deg, #fee2e2, #fecaca)',
                'border' => '#ef4444',
                'title' => '#7f1d1d',
                'text' => '#991b1b',
                'badge' => '#b91c1c',
                'badgeBackground' => 'rgba(255,255,255,.72)',
            ],
            'yellow' => [
                'background' => 'linear-gradient(135deg, #fef3c7, #fde68a)',
                'border' => '#f59e0b',
                'title' => '#78350f',
                'text' => '#92400e',
                'badge' => '#b45309',
                'badgeBackground' => 'rgba(255,255,255,.74)',
            ],
            'green' => [
                'background' => 'linear-gradient(135deg, #dcfce7, #bbf7d0)',
                'border' => '#16a34a',
                'title' => '#14532d',
                'text' => '#166534',
                'badge' => '#15803d',
                'badgeBackground' => 'rgba(255,255,255,.72)',
            ],
            default => [
                'background' => 'linear-gradient(135deg, #dbeafe, #bfdbfe)',
                'border' => '#2563eb',
                'title' => '#1e3a8a',
                'text' => '#1d4ed8',
                'badge' => '#1d4ed8',
                'badgeBackground' => 'rgba(255,255,255,.72)',
            ],
        };
    }

    public function periodLabel(DashboardAnnouncement $announcement): string
    {
        $from = $announcement->starts_at?->format('Y-m-d H:i');
        $to = $announcement->ends_at?->format('Y-m-d H:i');

        if ($from && $to) {
            return $from . ' - ' . $to;
        }

        if ($from) {
            return 'من ' . $from;
        }

        if ($to) {
            return 'حتى ' . $to;
        }

        return 'مفعّل الآن';
    }
}
