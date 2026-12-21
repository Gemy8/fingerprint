@extends('portal.layout')

@section('title', 'تسجيل الدخول - بصمة')

@section('content')
    <div class="brand">
        <div>
            <div class="brand-name">بصمة</div>
            <div class="brand-sub">تسجيل الحضور والانصراف</div>
        </div>
    </div>

    <div class="card">
        <h2 class="card-title">تسجيل الدخول</h2>

        @if ($errors->any())
            <div class="alert alert-error">{{ $errors->first() }}</div>
        @endif

        <form method="POST" action="{{ route('portal.login.store') }}" id="login-form">
            @csrf

            <div class="field">
                <label for="username">اسم الدخول</label>
                <input
                    class="input"
                    id="username"
                    name="username"
                    type="text"
                    value="{{ $username }}"
                    autocomplete="username"
                    autocapitalize="none"
                    spellcheck="false"
                    required
                    autofocus
                >
            </div>

            <div class="field">
                <label for="password">كلمة المرور</label>
                <input
                    class="input"
                    id="password"
                    name="password"
                    type="password"
                    autocomplete="current-password"
                    required
                >
            </div>

            <button class="btn" type="submit" id="login-button">
                <span class="spinner" id="login-spinner" hidden></span>
                <span id="login-label">دخول</span>
            </button>
        </form>

        <p class="muted center" style="margin: 14px 0 0;">
            بيانات الدخول تستلمها من إدارة الشركة.
        </p>
    </div>
@endsection

@push('scripts')
    <script>
        (function () {
            var form = document.getElementById('login-form');
            var button = document.getElementById('login-button');
            var spinner = document.getElementById('login-spinner');
            var label = document.getElementById('login-label');

            if (!form) { return; }

            form.addEventListener('submit', function () {
                button.disabled = true;
                spinner.hidden = false;
                label.textContent = 'جاري الدخول...';
            });
        })();
    </script>
@endpush
