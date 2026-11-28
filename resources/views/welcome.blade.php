<!DOCTYPE html>
<html lang="ar" dir="rtl" data-theme="light">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>بصمة | Basma</title>
    <link rel="stylesheet" href="{{ asset('assets-welcome/css/style.css') }}">
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@200..1000&family=Sniglet:wght@400;800&display=swap"
        rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/7.3.1/css/all.min.css">
    
</head>

<body>
    <header>
        <div class="wrap bar">
            <a class="logo" href="#top" aria-label="Basma - الصفحة الرئيسية">
                <span class="logo-ar-light">
                    <img src="{{ asset('assets-welcome/images/logo.png') }}" alt="بصمة">
                </span>
                <span class="logo-ar-dark">
                    <img src="{{ asset('assets-welcome/images/logo-dark.png') }}" alt="بصمة">
                </span>
                <span class="logo-en-light">
                    <img src="{{ asset('assets-welcome/images/logo-en.png') }}" alt="Basma">
                </span>
                <span class="logo-en-dark">
                    <img src="{{ asset('assets-welcome/images/logo-en-dark.png') }}" alt="Basma">
                </span>
            </a>
            <nav><a href="#features"><span class="ar">المميزات</span><span class="en">Features</span></a><a
                    href="#how"><span class="ar">كيف يعمل</span><span class="en">How it works</span></a><a
                    href="#start"><span class="ar">ابدأ الآن</span><span class="en">Get started</span></a></nav>
            <div class="tools"><button class="ic" id="lang">EN</button><button class="ic" id="theme"
                    aria-label="theme"><i class="fa-solid fa-sun" style="color: #FFD43B;"></i></button>
                <a class="btn" href="{{ url('admin') }}" target="_blank" rel="noopener"><span
                        class="ar">تسجيل الدخول</span><span class="en">Log in</span></a>
            </div>
        </div>
    </header>

    <main id="top">
        <div class="wrap hero">
            <div>
                <h1><span class="ar">إدارة الحضور والانصراف <b>بالبصمة</b> بكل سهولة</span><span class="en">Manage
                        attendance with <b>fingerprint</b> made simple</span></h1>
                <p><span class="ar">برنامج بصمة يسجّل حضور موظفيك بدقة وأمان، ويعطيك تقارير فورية تساعدك على اتخاذ
                        القرار.</span><span class="en">Basma records your staff attendance accurately and securely, with
                        instant reports to help you decide.</span></p>
                <div class="cta"><a class="btn" href="{{ url('admin') }}" target="_blank"
                        rel="noopener"><span class="ar">ادخل إلى البرنامج</span><span class="en">Open the
                            app</span></a><a class="btn alt" href="tel:+201228448050"><span class="ar"> اتصل
                            بنا</span><span class="en">Call US</span></a></div>
            </div>
            <div class="card-hero">
                <div class="fp"><svg viewBox="0 0 48 48" fill="none" stroke="currentColor" stroke-width="2.5"
                        stroke-linecap="round">
                        <path
                            d="M10 20a14 14 0 0 1 28 0M14 26a10 10 0 0 1 20 0v6M24 22v14c0 3-1 5-3 7M30 28v6c0 4-1 7-3 10M18 30v3c0 3-1 6-2 8" />
                    </svg></div><span class="ok"><span class="ar">✓ تم تسجيل الحضور</span><span class="en">✓ Attendance
                        recorded</span></span>
            </div>
        </div>

        <section id="features">
            <div class="wrap">
                <h2><span class="ar">مميزات البرنامج</span><span class="en">Features</span></h2>
                <p class="sub"><span class="ar">كل ما تحتاجه لمتابعة الحضور في مكان واحد</span><span
                        class="en">Everything you need to track attendance in one place</span></p>
                <div class="grid">
                    <div class="card">
                        <div class="e"><i class="fa-solid fa-podcast" style="color: rgb(107, 204, 120);"></i></div>
                        <h3><span class="ar">تسجيل بالبصمة</span><span class="en">Fingerprint check-in</span></h3>
                        <p><span class="ar">حضور وانصراف دقيق بدون تلاعب.</span><span class="en">Accurate check-in and
                                check-out, tamper-proof.</span></p>
                    </div>
                    <div class="card">
                        <div class="e"><i class="fa-solid fa-chart-column" style="color: rgb(226, 214, 40);"></i></div>
                        <h3><span class="ar">تقارير فورية</span><span class="en">Instant reports</span></h3>
                        <p><span class="ar">تقارير يومية وشهرية جاهزة للطباعة.</span><span class="en">Daily and monthly
                                reports ready to print.</span></p>
                    </div>
                    <div class="card">
                        <div class="e"><i class="fa-solid fa-arrow-trend-up" style="color: rgb(189, 94, 94);"></i></div>
                        <h3><span class="ar">متابعة التأخير</span><span class="en">Lateness tracking</span></h3>
                        <p><span class="ar">حساب التأخير والإضافي تلقائيًا.</span><span class="en">Automatic lateness
                                and overtime calculation.</span></p>
                    </div>
                    <div class="card">
                        <div class="e"><i class="fa-solid fa-calculator" style="color: rgb(202, 108, 186);"></i></div>
                        <h3><span class="ar"> حساب المرتبات</span><span class="en">Payroll Calculation</span></h3>
                        <p><span class="ar">احسب الرواتب بضغطة زر</span><span class="en">Calculate Payroll in Just One
                                Click.</span></p>
                    </div>
                    <div class="card">
                        <div class="e"><i class="fa-solid fa-shield-halved" style="color: rgb(93, 93, 219);"></i></div>
                        <h3><span class="ar">أمان عالٍ</span><span class="en">Strong security</span></h3>
                        <p><span class="ar">بياناتك محمية وصلاحيات مخصصة.</span><span class="en">Your data is protected
                                with custom permissions.</span></p>
                    </div>
                    <div class="card">
                        <div class="e"><i class="fa-solid fa-tablet-screen-button" style="color: coral;"></i></div>
                        <h3><span class="ar">يعمل على كل الأجهزة</span><span class="en">Works on any device</span></h3>
                        <p><span class="ar">من الكمبيوتر أو الموبايل في أي وقت.</span><span class="en">From desktop or
                                mobile, anytime.</span></p>
                    </div>

                </div>
            </div>
        </section>

        <section id="how">
            <div class="wrap">
                <h2><span class="ar">كيف يعمل؟</span><span class="en">How it works</span></h2>
                <p class="sub"><span class="ar">ثلاث خطوات بسيطة</span><span class="en">Three simple steps</span></p>
                <div class="grid">
                    <div class="card">
                        <div class="num">1</div>
                        <h3><span class="ar">سجّل الدخول</span><span class="en">Log in</span></h3>
                        <p><span class="ar">ادخل إلى حسابك من الرابط الرسمي.</span><span class="en">Sign in to your
                                account from the official link.</span></p>
                    </div>
                    <div class="card">
                        <div class="num">2</div>
                        <h3><span class="ar">أضف الموظفين</span><span class="en">Add employees</span></h3>
                        <p><span class="ar">سجّل بيانات الموظفين وبصماتهم.</span><span class="en">Register employees and
                                their fingerprints.</span></p>
                    </div>
                    <div class="card">
                        <div class="num">3</div>
                        <h3><span class="ar">تابع التقارير</span><span class="en">Follow reports</span></h3>
                        <p><span class="ar">راجع الحضور والانصراف لحظة بلحظة.</span><span class="en">Review attendance
                                moment by moment.</span></p>
                    </div>
                </div>
            </div>
        </section>

        <section id="start">
            <div class="wrap">
                <div class="final">
                    <h2><span class="ar">جاهز تبدأ؟</span><span class="en">Ready to start?</span></h2>
                    <p><span class="ar">سجّل الدخول الآن وابدأ إدارة الحضور بذكاء.</span><span class="en">Log in now and
                            start managing attendance smartly.</span></p>
                    <a class="btn" href="https://fingerprint.gdwal.com" target="_blank" rel="noopener"><span
                            class="ar">تسجيل الدخول</span><span class="en">Log in</span></a>
                </div>
            </div>
        </section>
    </main>
    <footer><span class="ar">© 2026 برنامج بصمة. جميع الحقوق محفوظة.</span><span class="en">© 2026 Basma. All rights
            reserved.</span></footer>

    <script>
        (() => {
            const html = document.documentElement;
            const languageButton = document.getElementById('lang');
            const themeButton = document.getElementById('theme');

            const storage = {
                get(key) {
                    try { return localStorage.getItem(key); }
                    catch (error) { return null; }
                },
                set(key, value) {
                    try { localStorage.setItem(key, value); }
                    catch (error) { /* التخزين غير متاح؛ يستمر الموقع بشكل طبيعي */ }
                }
            };

            function setLanguage(language) {
                const currentLanguage = language === 'en' ? 'en' : 'ar';
                html.lang = currentLanguage;
                html.dir = currentLanguage === 'ar' ? 'rtl' : 'ltr';
                languageButton.textContent = currentLanguage === 'ar' ? 'EN' : 'عربي';
                document.title = currentLanguage === 'ar'
                    ? 'بصمة | لإدارة الحضور والانصراف'
                    : 'Basma | Attendance Management';
                storage.set('lang', currentLanguage);
            }

            function setTheme(theme) {
                const currentTheme = theme === 'dark' ? 'dark' : 'light';
                html.dataset.theme = currentTheme;

                themeButton.innerHTML = currentTheme === 'dark'
                    ? '<i class="fa-solid fa-sun" style="color: #FFD43B;" aria-hidden="true"></i>'
                    : '<i class="fa-solid fa-moon" style="color: #2196F3;" aria-hidden="true"></i>';

                themeButton.setAttribute(
                    'aria-label',
                    currentTheme === 'dark' ? 'تفعيل الوضع النهاري' : 'تفعيل الوضع الليلي'
                );
                storage.set('theme', currentTheme);
            }

            // استعادة تفضيلات المستخدم عند فتح الصفحة
            setLanguage(storage.get('lang') === 'en' ? 'en' : 'ar');
            setTheme(storage.get('theme') === 'dark' ? 'dark' : 'light');

            languageButton.addEventListener('click', () => {
                setLanguage(html.lang === 'ar' ? 'en' : 'ar');
            });

            themeButton.addEventListener('click', () => {
                setTheme(html.dataset.theme === 'dark' ? 'light' : 'dark');
            });
        })();
    </script>
    <!-- Floating WhatsApp Button -->
<a href="https://wa.me/201228448050"
   class="whatsapp-float"
   target="_blank"
   rel="noopener noreferrer"
   aria-label="Contact us on WhatsApp"
   title="تواصل معنا عبر واتساب">

    <i class="fa-brands fa-whatsapp"></i>

</a>
</body>

</html>

