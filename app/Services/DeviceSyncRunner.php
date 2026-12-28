<?php

namespace App\Services;

use App\Models\Device;
use Carbon\Carbon;
use Illuminate\Support\Facades\File;
use Throwable;

/**
 * تشغيل مزامنة أجهزة البصمة خارج طلب الويب.
 *
 * السبب: الجهاز فيه آلاف البصمات، وسحبها بياخد دقيقة أو أكتر. أي طلب ويب
 * بيفضل مستني المدة دي بيتقطع من السيرفر ويرجع صفحة خطأ داخلية. فبقينا
 * بنشغّل أمر artisan attendance:sync كعملية مستقلة، والويب بيرجع فوراً،
 * والنتيجة بتتكتب في ملف حالة لكل جهاز والصفحة بتقرأه.
 */
class DeviceSyncRunner
{
    public const STATUS_OK = 'ok';

    public const STATUS_FAILED = 'failed';

    public const STATUS_SKIPPED = 'skipped';

    public const STATUS_RUNNING = 'running';

    /** ملف القفل: بيمنع تشغيلين في نفس الوقت. */
    public static function lockPath(): string
    {
        return storage_path('framework/attendance-sync.lock');
    }

    /** سجل المزامنة الخلفية: كل اللي بيطبعه الأمر بيتكتب هنا. */
    public static function logPath(): string
    {
        return storage_path('logs/attendance-sync.log');
    }

    /** ملف حالة جهاز واحد (آخر مزامنة، عدد البصمات، سبب الفشل). */
    public static function statusPath(int $deviceId): string
    {
        return storage_path('app/device-sync/device-' . $deviceId . '.json');
    }

    /** هل فيه مزامنة شغالة دلوقتي؟ */
    public function isRunning(): bool
    {
        $handle = @fopen(self::lockPath(), 'c');

        if ($handle === false) {
            return false;
        }

        $free = @flock($handle, LOCK_EX | LOCK_NB);

        if ($free) {
            @flock($handle, LOCK_UN);
        }

        @fclose($handle);

        return ! $free;
    }

    /**
     * يبدأ المزامنة في الخلفية ويرجع فوراً.
     *
     * @return array{started:bool,busy:bool,message:string}
     */
    public function start(?int $deviceId = null): array
    {
        if ($this->isRunning()) {
            return [
                'started' => false,
                'busy' => true,
                'message' => 'فيه مزامنة شغالة بالفعل، استنى لما تخلص وبعدها جرّب تانى.',
            ];
        }

        $artisan = base_path('artisan');

        if (! is_file($artisan)) {
            return [
                'started' => false,
                'busy' => false,
                'message' => 'ملف artisan مش موجود في مسار التطبيق، فمش ممكن تشغيل المزامنة من هنا.',
            ];
        }

        $arguments = 'attendance:sync --no-interaction';

        if ($deviceId) {
            $arguments .= ' --device=' . (int) $deviceId;
        }

        if (! $this->spawn($artisan, $arguments)) {
            return [
                'started' => false,
                'busy' => false,
                'message' => 'السيرفر مش بيسمح بتشغيل عملية في الخلفية من المتصفح (popen/proc_open مقفولين). المزامنة المجدولة هي اللي هتنفذها، اتأكد إن مهمة schedule:run مفعّلة في بليكس.',
            ];
        }

        return [
            'started' => true,
            'busy' => false,
            'message' => 'المزامنة بتشتغل في الخلفية. النتيجة هتظهر في عمود «آخر مزامنة» في خلال دقيقة أو دقيقتين — الصفحة بتتحدث لوحدها.',
        ];
    }

    /** تشغيل الأمر كعملية مستقلة بعيد عن دورة حياة طلب الويب. */
    protected function spawn(string $artisan, string $arguments): bool
    {
        $php = $this->phpBinary();
        $log = self::logPath();

        @touch($log);

        $inner = sprintf('"%s" "%s" %s', $php, $artisan, $arguments);

        $command = PHP_OS_FAMILY === 'Windows'
            ? sprintf('start /B "" %s >> "%s" 2>&1', $inner, $log)
            : sprintf('nohup %s >> "%s" 2>&1 &', $inner, $log);

        if (function_exists('popen') && ! $this->isDisabled('popen')) {
            $handle = @popen($command, 'r');

            if (is_resource($handle)) {
                @pclose($handle);

                return true;
            }
        }

        if (function_exists('proc_open') && ! $this->isDisabled('proc_open')) {
            $descriptors = [
                0 => ['file', PHP_OS_FAMILY === 'Windows' ? 'NUL' : '/dev/null', 'r'],
                1 => ['file', $log, 'a'],
                2 => ['file', $log, 'a'],
            ];

            $process = @proc_open($command, $descriptors, $pipes, base_path());

            // مش بنقفل العملية بـ proc_close عشان ما نستناهاش تخلص.
            if (is_resource($process)) {
                return true;
            }
        }

        return false;
    }

    /** على IIS الـ PHP بيشتغل CGI، و php-cgi.exe مش بينفع مع artisan. */
    protected function phpBinary(): string
    {
        $binary = defined('PHP_BINARY') ? (string) PHP_BINARY : '';
        $candidates = [];

        if ($binary !== '') {
            $candidates[] = $binary;
            $candidates[] = dirname($binary) . DIRECTORY_SEPARATOR . 'php.exe';
            $candidates[] = dirname($binary) . DIRECTORY_SEPARATOR . 'php';
        }

        foreach ($candidates as $candidate) {
            if (! is_file($candidate)) {
                continue;
            }

            if (stripos(basename($candidate), 'cgi') !== false) {
                continue;
            }

            return $candidate;
        }

        return $binary !== '' ? $binary : 'php';
    }

    protected function isDisabled(string $function): bool
    {
        $disabled = array_map('trim', explode(',', (string) ini_get('disable_functions')));

        return in_array($function, $disabled, true);
    }

    /** تسجيل نتيجة المزامنة للجهاز عشان تظهر في صفحة الأجهزة. */
    public static function rememberStatus(
        Device $device,
        string $status,
        string $message,
        int $punches = 0,
        int $days = 0,
        int $protected = 0,
        array $unmatched = [],
    ): void {
        try {
            $path = self::statusPath((int) $device->id);
            File::ensureDirectoryExists(dirname($path));

            File::put($path, (string) json_encode([
                'status' => $status,
                'message' => $message,
                'punches' => $punches,
                'days' => $days,
                'protected' => $protected,
                'unmatched' => array_values($unmatched),
                'at' => now()->toIso8601String(),
            ], JSON_UNESCAPED_UNICODE));
        } catch (Throwable $e) {
            report($e);
        }
    }

    /** سطر أكواد البصمات اللي ملهاش موظف، بيتضاف لنتيجة المزامنة. */
    public static function unmatchedText(array $codes): string
    {
        $codes = array_values(array_filter(array_map(fn ($code): string => trim((string) $code), $codes)));

        if ($codes === []) {
            return '';
        }

        $shown = array_slice($codes, 0, 5);
        $text = ' — أكواد على الجهاز ملهاش موظف: ' . implode('، ', $shown);

        if (count($codes) > count($shown)) {
            $text .= sprintf(' و%d غيرهم', count($codes) - count($shown));
        }

        return $text;
    }

    /**
     * @return array{status:?string,message:string,punches:int,days:int,at:?Carbon}
     */
    public static function statusFor(Device $device): array
    {
        $status = [
            'status' => null,
            'message' => '',
            'punches' => 0,
            'days' => 0,
            'at' => null,
        ];

        try {
            $path = self::statusPath((int) $device->id);

            if (! is_file($path)) {
                return $status;
            }

            $data = json_decode((string) @file_get_contents($path), true);

            if (! is_array($data)) {
                return $status;
            }

            $status['status'] = filled($data['status'] ?? null) ? (string) $data['status'] : null;
            $status['message'] = (string) ($data['message'] ?? '');
            $status['punches'] = (int) ($data['punches'] ?? 0);
            $status['days'] = (int) ($data['days'] ?? 0);
            $status['at'] = filled($data['at'] ?? null) ? Carbon::parse($data['at']) : null;
        } catch (Throwable $e) {
            report($e);
        }

        return $status;
    }

    /** نص عمود «آخر مزامنة». */
    public static function lastRunText(Device $device): string
    {
        $status = self::statusFor($device);

        if (! $status['at']) {
            return 'لسه ما اتعملتش';
        }

        return $status['at']->diffForHumans();
    }

    /** نص عمود «نتيجة آخر مزامنة». */
    public static function resultText(Device $device): string
    {
        $status = self::statusFor($device);

        if (! $status['status']) {
            return '—';
        }

        $label = self::statusLabel($status['status']);

        return $status['message'] !== '' ? $label . ': ' . $status['message'] : $label;
    }

    public static function statusLabel(?string $status): string
    {
        return match ($status) {
            self::STATUS_OK => 'نجحت',
            self::STATUS_FAILED => 'فشلت',
            self::STATUS_SKIPPED => 'اتخطت',
            self::STATUS_RUNNING => 'جارية',
            default => '—',
        };
    }

    public static function statusColor(?string $status): string
    {
        return match ($status) {
            self::STATUS_OK => 'success',
            self::STATUS_FAILED => 'danger',
            self::STATUS_SKIPPED => 'warning',
            self::STATUS_RUNNING => 'info',
            default => 'gray',
        };
    }
}
