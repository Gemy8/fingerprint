<?php

namespace App\Services;

use Illuminate\Support\Facades\Log;
use Rats\Zkteco\Lib\ZKTeco;
use Throwable;

class ZKTecoService
{
    /**
     * المكتبة بتستنى رد الجهاز 60.5 ثانية افتراضيًا على كل أمر، ودالة Util::recData
     * جواها بتحاول 10 مرات وبين كل محاولة ثانية انتظار، فقراءة واحدة عالقة ممكن
     * تمسك طلب الويب دقايق والسيرفر يقطعه ويطلع صفحة خطأ داخلية.
     * عشان كده مفيش سحب بصمات جوه طلب ويب: الأمر attendance:sync هو اللي بيسحب،
     * ووقتها مفيش مهلة سيرفر فأقدر أستنى الجهاز براحتى.
     */
    /** مهلة الرد من الجهاز بالثواني لو الكود اشتغل من المتصفح. */
    protected const WEB_TIMEOUT_SECONDS = 2;

    /** نفس المهلة من الـ CLI (سحب ٨٠٠٠ بصمة محتاج وقت). */
    protected const CONSOLE_TIMEOUT_SECONDS = 10;

    protected const MAX_TIMEOUT_SECONDS = 60;

    protected ?ZKTeco $zk = null;

    protected ?string $lastError = null;

    protected ?string $address = null;

    public function connect($ip, $port = 4370): bool
    {
        $this->lastError = null;
        $this->address = null;

        if (! extension_loaded('sockets') || ! function_exists('socket_create')) {
            // التفاصيل التقنية للسجل بس، والمستخدم بيشوف كلام مفهوم.
            Log::error('ZKTeco: امتداد sockets غير مفعّل في PHP، فمش ممكن الاتصال بجهاز البصمة.');

            $this->lastError = 'مش قادر أتصل بجهاز البصمة. جرّب تانى، ولو اتكرر كلّم اللى ظبّطلك النظام.';

            return false;
        }

        $ip = trim((string) $ip);

        if ($ip === '' || filter_var($ip, FILTER_VALIDATE_IP) === false) {
            $this->lastError = 'عنوان IP بتاع الجهاز غير صحيح. عدّل بيانات الجهاز الأول وبعدها جرّب المزامنة.';

            return false;
        }

        $port = (int) ($port ?: 4370);

        if ($port < 1 || $port > 65535) {
            $this->lastError = 'بورت الجهاز غير صحيح.';

            return false;
        }

        $this->address = $ip . ':' . $port;

        try {
            $this->pointLibraryLogToStorage();

            $this->zk = new ZKTeco($ip, $port);
            $this->applyTimeout($this->zk);

            if (! $this->zk->connect()) {
                Log::warning('ZKTeco: الجهاز مش بيرد.', ['address' => $this->address]);

                $this->lastError = 'الجهاز مش بيرد. اتأكد إنه شغال ومتصل بالنت، وبعدها جرّب المزامنة تانى.';
                $this->closeSocket();

                return false;
            }

            return true;
        } catch (Throwable $e) {
            report($e);
            Log::warning('ZKTeco: فشل الاتصال بالجهاز.', ['address' => $this->address, 'error' => $e->getMessage()]);

            $this->lastError = 'مش قادر أتصل بجهاز البصمة. جرّب تانى، ولو اتكرر كلّم اللى ظبّطلك النظام.';
            $this->closeSocket();

            return false;
        }
    }

    /**
     * @return array<int, array<string, mixed>>|null  null يعني إن القراءة نفسها فشلت.
     */
    public function getAttendanceLogs(): ?array
    {
        if (! $this->zk) {
            return null;
        }

        $logPath = storage_path('logs/zkteco.log');
        $logSizeBefore = $this->logSize($logPath);

        try {
            $logs = $this->zk->getAttendance() ?: [];
        } catch (Throwable $e) {
            report($e);
            Log::warning('ZKTeco: القراءة اتقطعت بعد الاتصال.', ['address' => $this->address, 'error' => $e->getMessage()]);

            $this->lastError = 'الجهاز اتصل، لكن البصمات ما وصلتش. جرّب تانى، ولو اتكرر كلّم اللى ظبّطلك النظام.';

            return null;
        }

        // المكتبة بتكتب في سجلها لما تستسلم من قراءة البيانات. فلو السجل كبر
        // والنتيجة فاضية، يبقى القراءة فشلت مش إن الجهاز مفيهوش بصمات.
        if ($logs === [] && $this->logSize($logPath) > $logSizeBefore) {
            Log::warning('ZKTeco: مهلة قراءة السجلات — المكتبة سجلت فشل قراءة.', ['address' => $this->address]);

            $this->lastError = 'الجهاز اتصل، لكن مش بيرد على قراءة البصمات. جرّب تانى، ولو اتكرر كلّم اللى ظبّطلك النظام.';

            return null;
        }

        return $logs;
    }

    public function disconnect(): void
    {
        try {
            $this->zk?->disconnect();
        } catch (Throwable $e) {
            report($e);
        }

        $this->closeSocket();
        $this->zk = null;
    }

    public function lastError(): ?string
    {
        return $this->lastError;
    }

    /**
     * مكتبة الجهاز بتكتب سجل الأخطاء جوه مجلد vendor، والمجلد ده مش موجود غالبًا
     * وفشل الكتابة بيرمي استثناء بيغطي على سبب المشكلة الحقيقى. بنوجّه السجل
     * لـ storage/logs بدل vendor، ولو الكتابة فشلت برضه منعتمدش عليها.
     */
    protected function pointLibraryLogToStorage(): void
    {
        if (defined('ZK_LIB_LOG')) {
            return;
        }

        $path = storage_path('logs/zkteco.log');
        @touch($path);

        define('ZK_LIB_LOG', $path);
    }

    protected function logSize(string $path): int
    {
        clearstatcache(true, $path);

        return (int) (@filesize($path) ?: 0);
    }

    protected function timeoutSeconds(): int
    {
        $seconds = app()->runningInConsole()
            ? self::CONSOLE_TIMEOUT_SECONDS
            : self::WEB_TIMEOUT_SECONDS;

        return max(1, min(self::MAX_TIMEOUT_SECONDS, $seconds));
    }

    protected function applyTimeout(ZKTeco $zk): void
    {
        $client = $zk->_zkclient ?? null;

        if (! $client) {
            return;
        }

        $timeout = ['sec' => $this->timeoutSeconds(), 'usec' => 0];

        @socket_set_option($client, SOL_SOCKET, SO_RCVTIMEO, $timeout);
        @socket_set_option($client, SOL_SOCKET, SO_SNDTIMEO, $timeout);
    }

    protected function closeSocket(): void
    {
        $client = $this->zk->_zkclient ?? null;

        if ($client) {
            @socket_close($client);
        }
    }
}
