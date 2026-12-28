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
 *
 * ومش بنفترض إن العملية قامت: الأمر بيسجل نفسه أول ما يبدأ، والويب بيستنى
 * لحظة ويتأكد إن التسجيل ده حصل فعلاً قبل ما يقول للمستخدم إنها بدأت.
 */
class DeviceSyncRunner
{
    public const STATUS_OK = 'ok';

    public const STATUS_FAILED = 'failed';

    public const STATUS_SKIPPED = 'skipped';

    public const STATUS_RUNNING = 'running';

    /** الحالة اللي بتتقال لما العملية تسيب أثر «جارية» ومتقفلش. */
    public const STATUS_STALE = 'stale';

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

    /** بصمة بيسجلها الأمر نفسه أول ما يبدأ، عشان الويب يتأكد إنه قام. */
    public static function runMarkerPath(): string
    {
        return storage_path('framework/attendance-sync.started.json');
    }

    /** نتيجة آخر تشغيل كامل (أي مشغّل: الزرار أو المهمة المجدولة). */
    public static function lastRunPath(): string
    {
        return storage_path('framework/attendance-sync.last-run.json');
    }

    /** ملف حالة جهاز واحد (آخر مزامنة، عدد البصمات، سبب الفشل). */
    public static function statusPath(int $deviceId): string
    {
        return storage_path('app/device-sync/device-' . $deviceId . '.json');
    }

    /** هل فيه مزامنة شغالة دلوقتي؟ (القفل محجوز = فيه تشغيل فعلي) */
    public static function isRunning(): bool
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
     * يبدأ المزامنة في الخلفية ويرجع فوراً — بعد ما يتأكد إنها قامت فعلاً.
     *
     * @return array{started:bool,verified:bool,busy:bool,message:string}
     */
    public function start(?int $deviceId = null): array
    {
        if (self::isRunning()) {
            return [
                'started' => false,
                'verified' => true,
                'busy' => true,
                'message' => 'فيه مزامنة شغالة دلوقتي. استنى لما تخلص، والنتيجة هتظهر لوحدها في الجدول.',
            ];
        }

        $artisan = base_path('artisan');

        if (! is_file($artisan)) {
            return [
                'started' => false,
                'verified' => false,
                'busy' => false,
                'message' => 'مش قادر أبدأ المزامنة دلوقتي. جرّب تانى بعد شوية، ولو كل مرة تطلع الرسالة دي كلّم اللى ظبّطلك النظام.',
            ];
        }

        $arguments = 'attendance:sync --no-interaction';

        if ($deviceId) {
            $arguments .= ' --device=' . (int) $deviceId;
        }

        $requestedAt = microtime(true);

        if (! $this->spawn($artisan, $arguments)) {
            return [
                'started' => false,
                'verified' => false,
                'busy' => false,
                'message' => 'المزامنة ما بدأتش. جرّب تانى بعد شوية، ولو كل مرة تطلع الرسالة دي كلّم اللى ظبّطلك النظام.',
            ];
        }

        // بنستنى لحد ٣ ثواني ونشوف هل الأمر سجّل نفسه. مفيش تسجيل = العملية ما قامتش.
        $deadline = microtime(true) + 3.0;

        while (microtime(true) < $deadline) {
            if (self::hasStartedSince($requestedAt)) {
                return [
                    'started' => true,
                    'verified' => true,
                    'busy' => false,
                    'message' => 'المزامنة بدأت وشغالة دلوقتي. استنى دقيقة أو دقيقتين، والنتيجة هتظهر لوحدها في الجدول.',
                ];
            }

            usleep(250000);
        }

        return [
            'started' => false,
            'verified' => false,
            'busy' => false,
            'message' => 'المزامنة ما بدأتش. جرّب تانى بعد شوية، ولو كل مرة تطلع الرسالة دي كلّم اللى ظبّطلك النظام.',
        ];
    }

    /**
     * تشغيل الأمر كعملية مستقلة بعيد عن دورة حياة طلب الويب.
     *
     * على IIS بنجرّب proc_open الأول من غير shell ومن غير pipes: العملية بتشوف
     * ملفات للسجل بدل الأنابيب الموروثة، فمابتتقتلش لما طلب الويب يخلص.
     * لو ده مقفول، بنرجع لـ popen مع start /B.
     */
    protected function spawn(string $artisan, string $arguments): bool
    {
        $php = $this->phpBinary();
        $log = self::logPath();

        @touch($log);

        $inner = sprintf('"%s" "%s" %s', $php, $artisan, $arguments);

        if (function_exists('proc_open') && ! $this->isDisabled('proc_open')) {
            $descriptors = [
                0 => ['file', PHP_OS_FAMILY === 'Windows' ? 'NUL' : '/dev/null', 'r'],
                1 => ['file', $log, 'a'],
                2 => ['file', $log, 'a'],
            ];

            $options = PHP_OS_FAMILY === 'Windows' ? ['bypass_shell' => true] : [];

            // من غير pipes: العملية مش واخدة مقابض الطلب، فبتكمل بعده.
            $process = @proc_open($inner, $descriptors, $pipes, base_path(), null, $options);

            // مش بنقفل العملية بـ proc_close عشان ما نستناهاش تخلص.
            if (is_resource($process)) {
                return true;
            }
        }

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

    /** الأمر بينده الدالة دي أول ما يبدأ، فبنسجل الوقت بدقة. */
    public static function markRunStarted(): void
    {
        try {
            $path = self::runMarkerPath();
            File::ensureDirectoryExists(dirname($path));

            File::put($path, (string) json_encode([
                'started_at' => microtime(true),
                'at' => now()->toIso8601String(),
                'pid' => function_exists('getmypid') ? getmypid() : null,
            ], JSON_UNESCAPED_UNICODE));
        } catch (Throwable $e) {
            report($e);
        }
    }

    /** هل فيه تشغيل بدأ بعد الوقت ده؟ */
    public static function hasStartedSince(float $timestamp): bool
    {
        try {
            $path = self::runMarkerPath();

            if (! is_file($path)) {
                return false;
            }

            $data = json_decode((string) @file_get_contents($path), true);

            return is_array($data) && (float) ($data['started_at'] ?? 0) >= $timestamp;
        } catch (Throwable $e) {
            return false;
        }
    }

    /** آخر تشغيل خلص (ناجح أو فيه أجهزة فشلت). */
    public static function markRunFinished(string $status, array $summary = []): void
    {
        try {
            $path = self::lastRunPath();
            File::ensureDirectoryExists(dirname($path));

            File::put($path, (string) json_encode([
                'at' => now()->toIso8601String(),
                'status' => $status,
                'summary' => $summary,
            ], JSON_UNESCAPED_UNICODE));
        } catch (Throwable $e) {
            report($e);
        }
    }

    /**
     * @return array{at:?Carbon,status:?string,summary:array}
     */
    public static function lastRun(): array
    {
        $empty = ['at' => null, 'status' => null, 'summary' => []];

        try {
            $path = self::lastRunPath();

            if (! is_file($path)) {
                return $empty;
            }

            $data = json_decode((string) @file_get_contents($path), true);

            if (! is_array($data)) {
                return $empty;
            }

            return [
                'at' => filled($data['at'] ?? null) ? Carbon::parse($data['at']) : null,
                'status' => filled($data['status'] ?? null) ? (string) $data['status'] : null,
                'summary' => is_array($data['summary'] ?? null) ? $data['summary'] : [],
            ];
        } catch (Throwable $e) {
            report($e);

            return $empty;
        }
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

        // «جارية» بتتقال بس لو فيه تشغيل فعلي شغال دلوقتي. لو العملية اتقطعت
        // (السيرفر قطعها أو الجهاز علّق) بنقول الحقيقة بدل ما تفضل «جارية» للأبد.
        if ($status['status'] === self::STATUS_RUNNING) {
            $fresh = $status['at'] && $status['at']->greaterThan(now()->subMinutes(10));

            if (! $fresh || ! self::isRunning()) {
                $status['status'] = self::STATUS_STALE;
                $status['message'] = 'آخر مزامنة ما كملتش. جرّب تانى، ولو اتكرر كلّم اللى ظبّطلك النظام.';
            }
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
            self::STATUS_STALE => 'اتقطعت',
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
            self::STATUS_STALE => 'warning',
            default => 'gray',
        };
    }
}
