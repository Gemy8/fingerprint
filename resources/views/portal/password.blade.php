@extends('portal.layout')

@section('title', 'تغيير كلمة المرور - بصمة')

@section('content')
    <div class="brand">
        <div>
            <div class="brand-name">بصمة</div>
            <div class="brand-sub">تغيير كلمة المرور</div>
        </div>
        <form method="POST" action="{{ route('portal.logout') }}">
            @csrf
            <button class="link-btn" type="submit">خروج</button>
        </form>
    </div>

    <div class="card">
        <h2 class="card-title">كلمة مرور جديدة</h2>

        @if ($forced)
            <div class="alert alert-info">لأول مرة: برجاء تعيين كلمة مرور جديدة قبل استخدام البوابة.</div>
        @endif

        @if ($errors->any())
            <div class="alert alert-error">{{ $errors->first() }}</div>
        @endif

        <form method="POST" action="{{ route('portal.password.update') }}" id="password-form">
            @csrf

            <div class="field">
                <label for="current_password">كلمة المرور الحالية</label>
                <input class="input" id="current_password" name="current_password" type="password" autocomplete="current-password" required>
            </div>

            <div class="field">
                <label for="password">كلمة المرور الجديدة</label>
                <input class="input" id="password" name="password" type="password" autocomplete="new-password" minlength="8" required>
            </div>

            <div class="field">
                <label for="password_confirmation">تأكيد كلمة المرور</label>
                <input class="input" id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" minlength="8" required>
            </div>

            <button class="btn" type="submit" id="password-button">
                <span class="spinner" id="password-spinner" hidden></span>
                <span id="password-label">حفظ كلمة المرور</span>
            </button>
        </form>

        <p class="muted" style="margin: 12px 0 0;">كلمة المرور 8 أحرف على الأقل.</p>
    </div>
@endsection

@push('scripts')
    <script>
        (function () {
            var form = document.getElementById('password-form');
            var button = document.getElementById('password-button');
            var spinner = document.getElementById('password-spinner');
            var label = document.getElementById('password-label');

            if (!form) { return; }

            form.addEventListener('submit', function () {
                button.disabled = true;
                spinner.hidden = false;
                label.textContent = 'جاري الحفظ...';
            });
        })();
    </script>
@endpush
