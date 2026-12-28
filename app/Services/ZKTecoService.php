<?php

namespace App\Services;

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
            $this->lastError = 'إضافة sockets غير مفعّلة على السيرفر، فمش ممكن الاتصال بجهاز البصمة. كلّم مسؤول السيرفر يفعّلها.';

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
                $this->lastError = sprintf(
                    'الجهاز مش بيرد على %s. اتأكد إنه شغال ومتصل بالشبكة، وإن البورت %d مفتوح ومتوجّه للجهاز.',
                    $this->address,
                    $port,
                );
                $this->closeSocket();

                return false;
            }

            return true;
        } catch (Throwable $e) {
            report($e);
            $this->lastError = sprintf('تعذر الاتصال بالجهاز %s: %s', $this->address, $this->cleanLibraryMessage($e->getMessage()));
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
            $this->lastError = sprintf(
                'الجهاز %s اتصل، لكن القراءة اتقطعت قبل ما سجلات البصمة توصل: %s',
                (string) $this->address,
                $this->cleanLibraryMessage($e->getMessage()),
            );

            return null;
        }

        // المكتبة بتكتب في سجلها لما تستسلم من قراءة البيانات. فلو السجل كبر
        // والنتيجة فاضية، يبقى القراءة فشلت مش إن الجهاز مفيهوش بصمات.
        if ($logs === [] && $this->logSize($logPath) > $logSizeBefore) {
            $this->lastError = sprintf(
                'الجهاز %s اتصل، لكن مش بيرد على قراءة السجلات (مهلة القراءة). جرّب تانى، ولو اتكرر اتأكد إن الجهاز مش مشغول بسيرفر سحابي (ADMS) وإن البورت مفتوح صح.',
                (string) $this->address,
            );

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

    protected function cleanLibraryMessage(string $message): string
    {
        // أخطاء كتابة سجل المكتبة مش سبب فشل المزامنة، فمش بنعرضها للمستخدم.
        if (str_contains($message, 'file_put_contents') || str_contains($message, 'logs/')) {
            return 'الجهاز مش بيرد على طلب قراءة السجلات. جرّب تانى، ولو اتكرر اتأكد إن الجهاز مش مشغول بمزامنة تانية أو بسيرفر سحابي (ADMS).';
        }

        return $message;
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
