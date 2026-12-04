<?php

namespace App\Filament\Resources\Devices\Pages;

use App\Filament\Resources\Devices\DeviceResource;
use App\Models\Device;
use App\Services\DeviceAttendanceSyncService;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Facades\FilamentView;
use Filament\View\PanelsRenderHook;
use Illuminate\Support\HtmlString;

class ListDevices extends ListRecords
{
    protected static string $resource = DeviceResource::class;

    public function boot(): void
    {
        FilamentView::registerRenderHook(
            PanelsRenderHook::PAGE_START,
            fn (): string => new HtmlString('<style>' . self::pageCss() . '</style>'),
            scopes: static::class,
        );
    }

    /** JS يعرض شاشة "جاري..." فوق الصفحة فور الضغط، مع زر × للإخفاء. */
    public static function overlayJs(string $message): string
    {
        return "(function(m){var o=document.getElementById('rb-sync-overlay');if(!o){o=document.createElement('div');o.id='rb-sync-overlay';var b=document.createElement('div');b.className='rb-sync-box';var x=document.createElement('button');x.type='button';x.className='rb-sync-close';x.textContent='×';x.title='إخفاء';x.onclick=function(){o.style.display='none';};var s=document.createElement('div');s.className='rb-sync-spin';var t=document.createElement('div');t.className='rb-sync-title';var p=document.createElement('div');p.className='rb-sync-sub';p.textContent='اضغط × للإخفاء، والمزامنة ستكمل في الخلفية ويظهر إشعار عند انتهائها.';var w=document.createElement('div');w.className='rb-sync-track';var i=document.createElement('div');i.className='rb-sync-fill';w.appendChild(i);b.appendChild(x);b.appendChild(s);b.appendChild(t);b.appendChild(p);b.appendChild(w);o.appendChild(b);document.body.appendChild(o);}o.querySelector('.rb-sync-title').textContent=m;o.style.display='flex';})('" . $message . "')";
    }

    private static function pageCss(): string
    {
        return <<<'CSS'
.fi-resource-devices .rb-primary{background:#4f46e5!important;color:#fff!important;border:0!important;outline:0!important;box-shadow:none!important;border-radius:10px!important;padding:6px 16px!important;margin:2px 3px!important}
.fi-resource-devices .rb-primary:hover{background:#4338ca!important}
.fi-resource-devices .rb-soft{background:#c7d2fe!important;color:#312e81!important;border:0!important;outline:0!important;box-shadow:none!important;border-radius:10px!important;padding:6px 16px!important;margin:2px 3px!important}
.fi-resource-devices .rb-soft:hover{background:#a5b4fc!important}
.fi-resource-devices .fi-ta-ctn{background:#fff!important;border:1px solid #e5e7f0!important;border-top:3px solid #6366f1!important;border-radius:14px!important;box-shadow:0 1px 3px rgba(79,70,229,.08)!important;overflow:hidden}
.fi-resource-devices .fi-ta-header-cell{background:#eef2ff!important;color:#312e81!important;font-weight:700!important}
#rb-sync-overlay{display:none;position:fixed;inset:0;z-index:99999;align-items:center;justify-content:center;background:rgba(244,245,249,.78)}
#rb-sync-overlay .rb-sync-box{position:relative;background:#fff;border-radius:18px;box-shadow:0 1px 2px rgba(15,23,42,.05),0 18px 40px -18px rgba(99,102,241,.35),inset 0 4px 0 #818cf8;padding:24px 28px;min-width:280px;max-width:90vw;text-align:center;direction:rtl}
#rb-sync-overlay .rb-sync-spin{width:38px;height:38px;margin:0 auto 12px;border:4px solid #eef2ff;border-top-color:#6366f1;border-radius:50%;animation:rbspin .8s linear infinite}
#rb-sync-overlay .rb-sync-title{font-size:15px;font-weight:700;color:#1e293b}
#rb-sync-overlay .rb-sync-sub{margin-top:6px;font-size:12.5px;color:#64748b;line-height:1.7}
#rb-sync-overlay .rb-sync-track{height:5px;margin-top:14px;overflow:hidden;border-radius:999px;background:#eef2ff}
#rb-sync-overlay .rb-sync-fill{width:40%;height:100%;border-radius:999px;background:#818cf8;animation:rbslide 1.2s ease-in-out infinite}
#rb-sync-overlay .rb-sync-close{position:absolute;top:10px;left:10px;width:26px;height:26px;border-radius:8px;border:0;outline:0;box-shadow:none;background:#f3f4f6;color:#374151;font-size:16px;line-height:1;cursor:pointer;padding:0}
#rb-sync-overlay .rb-sync-close:hover{background:#e5e7eb}
@keyframes rbspin{to{transform:rotate(360deg)}}
@keyframes rbslide{0%{transform:translateX(150%)}100%{transform:translateX(-250%)}}
CSS;
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('syncAllActive')
                ->label('مزامنة كل الأجهزة النشطة')
                ->icon('heroicon-m-arrow-path')
                ->color('primary')
                ->extraAttributes([
                    'class' => 'rb-soft',
                    'onclick' => self::overlayJs('جاري المزامنة مع أجهزة البصمة...'),
                ])
                ->action(function (): void {
                    try {
                        $devices = Device::query()->where('status', true)->get();
                        $imported = 0;
                        $days = 0;
                        $failed = 0;

                        foreach ($devices as $device) {
                            $result = app(DeviceAttendanceSyncService::class)->syncDevice($device);
                            if ($result['ok']) {
                                $imported += (int) $result['imported'];
                                $days += (int) $result['days'];
                            } else {
                                $failed++;
                            }
                        }

                        Notification::make()
                            ->title('تمت المزامنة الجماعية')
                            ->body('تم استيراد ' . $imported . ' بصمة ومعالجة ' . $days . ' يوم. الأجهزة الفاشلة: ' . $failed)
                            ->success()
                            ->send();
                    } finally {
                        $this->js("document.getElementById('rb-sync-overlay')?.remove()");
                    }
                }),
            CreateAction::make()->extraAttributes(['class' => 'rb-primary']),
        ];
    }
}
