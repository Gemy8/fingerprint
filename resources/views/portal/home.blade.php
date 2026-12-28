@extends('portal.layout')

@section('title', 'بصمة - الحضور والانصراف')

@section('content')
    <div class="brand">
        <div>
            <div class="brand-name">{{ $employee->name }}</div>
            <div class="brand-sub">كود {{ $employee->employee_code }} — {{ $company?->name }}</div>
        </div>
        <form method="POST" action="{{ route('portal.logout') }}">
            @csrf
            <button class="link-btn" type="submit">خروج</button>
        </form>
    </div>

    @if (! empty($flashError))
        <div class="alert alert-error">{{ $flashError }}</div>
    @endif

    @if (! empty($flashStatus))
        <div class="alert alert-ok">{{ $flashStatus }}</div>
    @endif

    <div class="card">
        <div class="muted">الحالة الآن</div>
        <div class="state-value {{ $state === 'in' ? 'is-in' : 'is-out' }}">
            @if ($state === 'in')
                أنت مسجل حضور
            @elseif ($state === 'done')
                سجلت حضورك وانصرافك النهاردة
            @else
                لم تسجل حضور اليوم
            @endif
        </div>
        <div class="muted" style="margin-bottom: 14px;">
            @if ($todayRow?->check_in_time)
                حضور {{ $todayRow->check_in_time->format('H:i') }}
                @if ($todayRow->check_out_time)
                    — انصراف {{ $todayRow->check_out_time->format('H:i') }}
                @endif
            @else
                لسه ما اتسجلش حضور ولا انصراف النهاردة
            @endif
        </div>

        @if ($unaccountedPunches)
            <div class="alert alert-info" style="margin: 0 0 12px;">
                بصماتك النهاردة مسجلة، ولسه ما اتحسبتش في سجل الحضور.
            </div>
        @endif

        <div class="btn-row">
            <button
                class="btn"
                type="button"
                data-direction="in"
                data-locked="{{ $nextAction === 'in' ? '0' : '1' }}"
                @disabled($nextAction !== 'in')
            >
                <span class="spinner" data-spinner hidden></span>
                <span data-label>تسجيل حضور</span>
            </button>

            <button
                class="btn btn-soft"
                type="button"
                data-direction="out"
                data-locked="{{ $nextAction === 'out' ? '0' : '1' }}"
                @disabled($nextAction !== 'out')
            >
                <span class="spinner" data-spinner hidden></span>
                <span data-label>تسجيل انصراف</span>
            </button>
        </div>

        <div class="alert alert-info" id="punch-msg" style="margin: 12px 0 0; display: none;"></div>

        <p class="muted" style="margin: 12px 0 0;">
            البصمة تُسجل من موقعك الحالي، ولازم تكون داخل نطاق موقع الشركة. لو الدقة ضعيفة بتروح لمراجعة الإدارة.
        </p>
    </div>

    @if ($pendingPunches->isNotEmpty())
        <div class="card">
            <h2 class="card-title">بصمات بانتظار المراجعة</h2>
            @foreach ($pendingPunches as $pending)
                <div class="row">
                    <span class="row-time">{{ $pending->punch_time->format('H:i') }}</span>
                    <span class="muted">{{ $pending->directionLabel() }}</span>
                    <span class="badge warn">قيد المراجعة</span>
                </div>
            @endforeach
        </div>
    @endif

    <div class="card">
        <h2 class="card-title">آخر الأيام</h2>

        @if ($recentDays->isEmpty())
            <div class="empty">لا توجد بيانات بعد.</div>
        @else
            <table class="table">
                <thead>
                    <tr>
                        <th>التاريخ</th>
                        <th>حضور</th>
                        <th>انصراف</th>
                        <th>الحالة</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($recentDays as $day)
                        <tr>
                            <td class="num">{{ $day->work_date?->format('d/m') }}</td>
                            <td class="num">{{ $day->check_in_time?->format('H:i') ?? '—' }}</td>
                            <td class="num">{{ $day->check_out_time?->format('H:i') ?? '—' }}</td>
                            <td>
                                <span class="badge {{ $statusColors[$day->status] ?? 'muted' }}">
                                    {{ $statusLabels[$day->status] ?? $day->status }}
                                </span>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>
@endsection

@push('scripts')
    <script>
        (function () {
            var csrfMeta = document.querySelector('meta[name="csrf-token"]');
            var msgBox = document.getElementById('punch-msg');
            var buttons = Array.prototype.slice.call(document.querySelectorAll('[data-direction]'));
            var punchUrl = @json(route('portal.punch'));
            var busy = false;

            function showMessage(text, kind) {
                if (!msgBox) { return; }
                msgBox.style.display = 'block';
                msgBox.className = 'alert ' + (kind === 'error' ? 'alert-error' : (kind === 'ok' ? 'alert-ok' : 'alert-info'));
                msgBox.textContent = text;
            }

            function setBusy(state, button) {
                busy = state;

                buttons.forEach(function (item) {
                    var spinner = item.querySelector('[data-spinner]');
                    var locked = item.getAttribute('data-locked') === '1';
                    item.disabled = state || locked;
                    if (spinner) { spinner.hidden = !(state && item === button); }
                });
            }

            function send(direction, button, coords) {
                var body = new URLSearchParams();
                body.append('direction', direction);

                if (coords) {
                    body.append('latitude', coords.latitude);
                    body.append('longitude', coords.longitude);
                    body.append('accuracy', coords.accuracy);
                }

                fetch(punchUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded;charset=UTF-8',
                        'X-CSRF-TOKEN': csrfMeta ? csrfMeta.getAttribute('content') : '',
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json'
                    },
                    body: body.toString(),
                    credentials: 'same-origin'
                }).then(function (response) {
                    return response.json().catch(function () { return {}; }).then(function (data) {
                        return { ok: response.ok, data: data };
                    });
                }).then(function (result) {
                    if (result.ok && result.data && result.data.ok) {
                        showMessage(result.data.message || 'تم تسجيل البصمة.', 'ok');
                        window.setTimeout(function () { window.location.reload(); }, 1200);
                        return;
                    }

                    var text = (result.data && result.data.message) || 'تعذر تسجيل البصمة، برجاء المحاولة مرة أخرى.';
                    showMessage(text, 'error');
                    setBusy(false, button);
                }).catch(function () {
                    showMessage('تعذر الاتصال بالخدمة، برجاء المحاولة مرة أخرى.', 'error');
                    setBusy(false, button);
                });
            }

            function start(direction, button) {
                if (busy) { return; }

                setBusy(true, button);
                showMessage('جاري تحديد موقعك وتسجيل البصمة...', 'info');

                if (!navigator.geolocation) {
                    send(direction, button, null);
                    return;
                }

                navigator.geolocation.getCurrentPosition(
                    function (position) {
                        send(direction, button, position.coords);
                    },
                    function (error) {
                        if (error && error.code === 1) {
                            showMessage('برجاء السماح للمتصفح بالوصول للموقع من إعدادات الهاتف ثم المحاولة مرة أخرى.', 'error');
                            setBusy(false, button);
                            return;
                        }

                        send(direction, button, null);
                    },
                    { enableHighAccuracy: true, timeout: 15000, maximumAge: 0 }
                );
            }

            buttons.forEach(function (button) {
                button.addEventListener('click', function () {
                    if (button.disabled) { return; }
                    start(button.getAttribute('data-direction'), button);
                });
            });
        })();
    </script>
@endpush

