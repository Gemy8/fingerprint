@php
    /*
     * رابط فيديو الشرح: ضع هنا رابط يوتيوب (أو رابط ملف mp4 مباشر).
     * طالما الحقل فاضي، قسم الفيديو بالكامل مخفي من الصفحة.
     * مثال: 'https://www.youtube.com/watch?v=XXXXXXXXXXX'
     */
    $welcomeVideoUrl = 'https://youtu.be/IU-s6a6zNFs';

    $videoEmbed = null;
    $videoFile = null;
    $videoUrl = trim((string) $welcomeVideoUrl);
    if ($videoUrl !== '') {
        if (preg_match('~(?:youtu\.be/|youtube\.com/(?:watch\?v=|embed/|shorts/))([A-Za-z0-9_-]{11})~', $videoUrl, $m)) {
            $videoEmbed = 'https://www.youtube-nocookie.com/embed/' . $m[1] . '?rel=0';
        } elseif (preg_match('~\.(mp4|webm|ogg)(\?.*)?$~i', $videoUrl)) {
            $videoFile = $videoUrl;
        }
    }
    $phone = '+201228448050';
    $whatsapp = 'https://wa.me/201228448050';
@endphp
<!DOCTYPE html>
<html lang="ar" dir="rtl" data-theme="light">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>بصمة | لإدارة الحضور والانصراف والمرتبات</title>
    <meta name="description"
        content="بصمة: برنامج عربي لإدارة الحضور والانصراف والورديات والإجازات والسلف والمرتبات، مع تقارير جاهزة للطباعة وصلاحيات للمستخدمين.">
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="بصمة">
    <meta property="og:locale" content="ar_AR">
    <meta property="og:title" content="بصمة | لإدارة الحضور والانصراف والمرتبات">
    <meta property="og:description" content="برنامج عربي لإدارة الحضور والانصراف والورديات والإجازات والسلف والمرتبات.">
    <meta property="og:url" content="https://fingerprint.gdwal.com/">
    <meta property="og:image" content="https://fingerprint.gdwal.com/images/logo-share-wide.png?v=2">
    <meta property="og:image:secure_url" content="https://fingerprint.gdwal.com/images/logo-share-wide.png?v=2">
    <meta property="og:image:type" content="image/png">
    <meta property="og:image:width" content="512">
    <meta property="og:image:height" content="276">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="theme-color" content="#ffffff">
    <link rel="icon" type="image/png" href="/images/favicon.png">
    <link rel="apple-touch-icon" sizes="180x180" href="/images/icons/icon-180.png">
    <link rel="manifest" href="/manifest.json">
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
            <nav>
                <a href="#features"><span class="ar">المميزات</span><span class="en">Features</span></a>
                <a href="#benefits"><span class="ar">لماذا بصمة</span><span class="en">Why Basma</span></a>
                <a href="#how"><span class="ar">كيف يعمل</span><span class="en">How it works</span></a>
                @if ($videoEmbed || $videoFile)
                    <a href="#video"><span class="ar">شاهد الشرح</span><span class="en">Watch demo</span></a>
                @endif
                <a href="#faq"><span class="ar">أسئلة شائعة</span><span class="en">FAQ</span></a>
                <a href="#start"><span class="ar">تواصل معنا</span><span class="en">Contact</span></a>
            </nav>
            <div class="tools"><button class="ic" id="lang">EN</button><button class="ic" id="theme"
                    aria-label="theme"><i class="fa-solid fa-sun" style="color: #FFD43B;"></i></button>
                <a class="btn" href="{{ url('admin') }}" target="_blank" rel="noopener"><span
                        class="ar">تسجيل الدخول</span><span class="en">Log in</span></a>
            </div>
        </div>
    </header>

    <main id="top">
        {{-- ===== البداية ===== --}}
        <div class="wrap hero">
            <div>
                <span class="badge-pill"><span class="ar">برنامج عربي للحضور والمرتبات</span><span class="en">Arabic
                        attendance &amp; payroll software</span></span>
                <h1><span class="ar">إدارة الحضور والانصراف <b>بالبصمة</b> من أول بصمة لحد المرتب</span><span
                        class="en">Manage attendance with <b>fingerprint</b>, from the first punch to payday</span>
                </h1>
                <p><span class="ar">بصمة بيسجّل حضور موظفيك، ويحسب التأخير والإضافي والغياب حسب ورديات شركتك، ويطلّع
                        المرتبات جاهزة للمراجعة والطباعة. وفّر ساعات من الشغل اليدوي وقلّل الأخطاء.</span><span
                        class="en">Basma records your staff attendance, calculates lateness, overtime and absence
                        from your own shifts, and prepares payroll ready to review and print. Save hours of manual
                        work and cut mistakes.</span></p>
                <div class="cta"><a class="btn" href="{{ url('admin') }}" target="_blank"
                        rel="noopener"><span class="ar">ادخل إلى البرنامج</span><span class="en">Open the
                            app</span></a><a class="btn alt" href="tel:{{ $phone }}"><span class="ar"> اتصل
                            بنا</span><span class="en">Call us</span></a>
                    @if ($videoEmbed || $videoFile)
                        <a class="btn alt" href="#video"><span class="ar"><i class="fa-solid fa-play"></i> شاهد
                                الشرح</span><span class="en"><i class="fa-solid fa-play"></i> Watch
                                demo</span></a>
                    @endif
                </div>
                <ul class="hero-points">
                    <li><i class="fa-solid fa-circle-check"></i><span class="ar">ورديات متعددة وورديات بتواريخ
                            محددة</span><span class="en">Multiple shifts and dated shifts</span></li>
                    <li><i class="fa-solid fa-circle-check"></i><span class="ar">تقارير بصيغة PDF وExcel
                            وطباعة</span><span class="en">PDF, Excel and print reports</span></li>
                    <li><i class="fa-solid fa-circle-check"></i><span class="ar">يعمل من الكمبيوتر والموبايل</span><span
                            class="en">Works on desktop and mobile</span></li>
                </ul>
            </div>
            <div class="card-hero">
                <div class="fp"><svg viewBox="0 0 48 48" fill="none" stroke="currentColor" stroke-width="2.5"
                        stroke-linecap="round">
                        <path
                            d="M10 20a14 14 0 0 1 28 0M14 26a10 10 0 0 1 20 0v6M24 22v14c0 3-1 5-3 7M30 28v6c0 4-1 7-3 10M18 30v3c0 3-1 6-2 8" />
                    </svg></div><span class="ok"><span class="ar">✓ تم تسجيل الحضور</span><span class="en">✓ Attendance
                        recorded</span></span>
                <div class="mini-stats">
                    <div><b>08:57</b><small><span class="ar">وقت الحضور</span><span class="en">Check-in</span></small>
                    </div>
                    <div><b>00:00</b><small><span class="ar">التأخير</span><span class="en">Late</span></small></div>
                    <div><b>00:30</b><small><span class="ar">إضافي</span><span class="en">Overtime</span></small></div>
                </div>
            </div>
        </div>

        {{-- ===== شريط الأرقام ===== --}}
        <div class="wrap">
            <div class="stats-strip">
                <div><i class="fa-solid fa-fingerprint"></i><b><span class="ar">حضور دقيق</span><span
                            class="en">Accurate</span></b><small><span class="ar">من بصمة الجهاز مباشرة</span><span
                            class="en">straight from the device punch</span></small></div>
                <div><i class="fa-solid fa-bolt"></i><b><span class="ar">حسابات تلقائية</span><span
                            class="en">Automatic</span></b><small><span class="ar">تأخير وإضافي وغياب</span><span
                            class="en">late, overtime, absence</span></small></div>
                <div><i class="fa-solid fa-file-invoice-dollar"></i><b><span class="ar">مرتبات جاهزة</span><span
                            class="en">Payroll ready</span></b><small><span class="ar">بضغطة زر</span><span
                            class="en">in one click</span></small></div>
                <div><i class="fa-solid fa-building"></i><b><span class="ar">أكثر من شركة</span><span
                            class="en">Multi-company</span></b><small><span class="ar">في حساب واحد</span><span
                            class="en">under one account</span></small></div>
            </div>
        </div>

        {{-- ===== المميزات (مجمعة) ===== --}}
        <section id="features">
            <div class="wrap">
                <h2><span class="ar">كل ما تحتاجه لإدارة الحضور والمرتبات</span><span class="en">Everything you need
                        for attendance and payroll</span></h2>
                <p class="sub"><span class="ar">مميزات مقسمة حسب مراحل شغلك اليومي</span><span class="en">Features
                        grouped by how you actually work</span></p>

                <div class="feature-group">
                    <div class="group-head"><span class="group-ico"><i class="fa-solid fa-fingerprint"></i></span>
                        <div>
                            <h3><span class="ar">الحضور والبصمة</span><span class="en">Attendance &amp;
                                    fingerprint</span></h3>
                            <p><span class="ar">من الجهاز للشاشة بدون تعب</span><span class="en">From the device to the
                                    screen, effortlessly</span></p>
                        </div>
                    </div>
                    <div class="grid">
                        <div class="card">
                            <div class="e"><i class="fa-solid fa-file-arrow-up" style="color: rgb(46, 160, 100);"></i>
                            </div>
                            <h3><span class="ar">رفع ملف البصمة أو ربط الجهاز</span><span class="en">Upload the punch
                                    file or connect the device</span></h3>
                            <p><span class="ar">استورد ملف الحضور من جهاز البصمة في دقائق، أو اربط الجهاز مباشرة.
                                    والبرنامج ينبّهك لو في تعارض مع بيانات قديمة.</span><span class="en">Import the
                                    attendance file in minutes or connect the device directly. Basma warns you about
                                    conflicts with older data.</span></p>
                        </div>
                        <div class="card">
                            <div class="e"><i class="fa-solid fa-business-time" style="color: rgb(30, 80, 218);"></i>
                            </div>
                            <h3><span class="ar">حضور وانصراف ذكي</span><span class="en">Smart check-in and
                                    out</span></h3>
                            <p><span class="ar">أول بصمة حضور وآخر بصمة انصراف، وحتى لو الموظف خرج بعد منتصف الليل
                                    البرنامج يحسبها صح.</span><span class="en">First punch is check-in, last is
                                    check-out, and even after-midnight exits are handled correctly.</span></p>
                        </div>
                        <div class="card">
                            <div class="e"><i class="fa-solid fa-gauge-high" style="color: rgb(202, 108, 186);"></i>
                            </div>
                            <h3><span class="ar">لوحة تحكم لحظية</span><span class="en">Live dashboard</span></h3>
                            <p><span class="ar">شوف النهارده مين حضر ومين اتأخر ومين غايب أو في إجازة، من أول
                                    شاشة.</span><span class="en">See who is present, late, absent or on leave today,
                                    right from the first screen.</span></p>
                        </div>
                    </div>
                </div>

                <div class="feature-group">
                    <div class="group-head"><span class="group-ico"><i class="fa-solid fa-calendar-days"></i></span>
                        <div>
                            <h3><span class="ar">الورديات والإجازات</span><span class="en">Shifts &amp; leave</span>
                            </h3>
                            <p><span class="ar">نظّم جداول فريقك بمرونة</span><span class="en">Plan your team's schedule
                                    flexibly</span></p>
                        </div>
                    </div>
                    <div class="grid">
                        <div class="card">
                            <div class="e"><i class="fa-solid fa-clock" style="color: rgb(226, 160, 40);"></i></div>
                            <h3><span class="ar">ورديات مرنة</span><span class="en">Flexible shifts</span></h3>
                            <p><span class="ar">صباحي ومسائي وليلي، وردية واحدة لكل الأيام أو ورديات بتواريخ محددة
                                    للموظف الواحد في نفس الشهر.</span><span class="en">Morning, evening and night
                                    shifts: one shift for all days, or dated shifts for the same employee in the same
                                    month.</span></p>
                        </div>
                        <div class="card">
                            <div class="e"><i class="fa-solid fa-users-gear" style="color: rgb(93, 93, 219);"></i></div>
                            <h3><span class="ar">تعيين ورديات جماعي</span><span class="en">Bulk shift
                                    assignment</span></h3>
                            <p><span class="ar">اختار الموظفين والوردية وحدد الأيام على التقويم، وخلّص جدول الفريق كله في
                                    خطوات.</span><span class="en">Pick employees, a shift and the days on a calendar,
                                    and finish the whole team's schedule in a few steps.</span></p>
                        </div>
                        <div class="card">
                            <div class="e"><i class="fa-solid fa-umbrella-beach" style="color: rgb(40, 150, 200);"></i>
                            </div>
                            <h3><span class="ar">إجازات وأذونات وعطلات</span><span class="en">Leave, permissions and
                                    holidays</span></h3>
                            <p><span class="ar">رصيد إجازات لكل موظف، وإجازة معتمدة مش بتتحسب غياب، وعطلات الشركة
                                    متسجلة مرة واحدة.</span><span class="en">Leave balance per employee, approved
                                    leave never counts as absence, and company holidays are set once.</span></p>
                        </div>
                    </div>
                </div>

                <div class="feature-group">
                    <div class="group-head"><span class="group-ico"><i
                                class="fa-solid fa-money-check-dollar"></i></span>
                        <div>
                            <h3><span class="ar">المرتبات والمالية</span><span class="en">Payroll &amp; finance</span>
                            </h3>
                            <p><span class="ar">حسابات واضحة تقدر تراجعها</span><span class="en">Clear numbers you can
                                    review</span></p>
                        </div>
                    </div>
                    <div class="grid">
                        <div class="card">
                            <div class="e"><i class="fa-solid fa-calculator" style="color: rgb(202, 108, 186);"></i>
                            </div>
                            <h3><span class="ar">حساب المرتبات بضغطة زر</span><span class="en">Payroll in one
                                    click</span></h3>
                            <p><span class="ar">البرنامج يجمع الحضور والتأخير والإضافي والسلف والمكافآت والخصومات في كشف
                                    مرتبات واحد.</span><span class="en">Attendance, lateness, overtime, advances,
                                    bonuses and deductions combined into one payroll sheet.</span></p>
                        </div>
                        <div class="card">
                            <div class="e"><i class="fa-solid fa-circle-check" style="color: rgb(46, 160, 100);"></i>
                            </div>
                            <h3><span class="ar">اعتماد ثم صرف</span><span class="en">Approve, then pay</span></h3>
                            <p><span class="ar">كشف المرتبات يمر بمراحل مسودة ثم معتمد ثم مصروف، فمفيش تعديل بالغلط بعد
                                    الاعتماد.</span><span class="en">Payroll moves from draft to approved to paid, so
                                    nothing changes by mistake after approval.</span></p>
                        </div>
                        <div class="card">
                            <div class="e"><i class="fa-solid fa-hand-holding-dollar"
                                    style="color: rgb(226, 160, 40);"></i></div>
                            <h3><span class="ar">سلف ومكافآت وخصومات</span><span class="en">Advances, bonuses and
                                    deductions</span></h3>
                            <p><span class="ar">سجّل السلف وقسّطها، وأضف المكافآت والخصومات، وكلها تتربط
                                    بالمرتب تلقائيًا.</span><span class="en">Record advances, add bonuses and
                                    deductions, and everything links to payroll automatically.</span></p>
                        </div>
                    </div>
                </div>

                <div class="feature-group">
                    <div class="group-head"><span class="group-ico"><i class="fa-solid fa-chart-pie"></i></span>
                        <div>
                            <h3><span class="ar">التقارير والإدارة</span><span class="en">Reports &amp;
                                    administration</span></h3>
                            <p><span class="ar">تحكّم كامل في الشغل وفي فريقك</span><span class="en">Full control of your
                                    work and your team</span></p>
                        </div>
                    </div>
                    <div class="grid">
                        <div class="card">
                            <div class="e"><i class="fa-solid fa-chart-column" style="color: rgb(226, 214, 40);"></i>
                            </div>
                            <h3><span class="ar">تقارير جاهزة للطباعة</span><span class="en">Print-ready
                                    reports</span></h3>
                            <p><span class="ar">تقارير حضور يومية وشهرية وتكلفة الأقسام والسلف والمرتبات، وتطلع PDF أو
                                    Excel أو صورة بنفس النتيجة اللي على الشاشة.</span><span class="en">Daily and
                                    monthly attendance, department cost, loans and payroll reports, exported to PDF,
                                    Excel or image with the same results as on screen.</span></p>
                        </div>
                        <div class="card">
                            <div class="e"><i class="fa-solid fa-building-user" style="color: rgb(30, 80, 218);"></i>
                            </div>
                            <h3><span class="ar">أكثر من شركة وقسم</span><span class="en">Companies and
                                    departments</span></h3>
                            <p><span class="ar">أدر أكثر من شركة من حساب واحد، وبيانات كل شركة منفصلة عن
                                    التانية.</span><span class="en">Run several companies from one account, with each
                                    company's data kept separate.</span></p>
                        </div>
                        <div class="card">
                            <div class="e"><i class="fa-solid fa-shield-halved" style="color: rgb(93, 93, 219);"></i>
                            </div>
                            <h3><span class="ar">صلاحيات وأمان</span><span class="en">Roles and security</span></h3>
                            <p><span class="ar">حدد لكل مستخدم يشوف ويعدل إيه بالضبط، وبياناتك محمية.</span><span
                                    class="en">Decide exactly what each user can view and edit. Your data stays
                                    protected.</span></p>
                        </div>
                        <div class="card">
                            <div class="e"><i class="fa-solid fa-tablet-screen-button" style="color: coral;"></i></div>
                            <h3><span class="ar">يعمل على كل الأجهزة</span><span class="en">Works on any device</span>
                            </h3>
                            <p><span class="ar">من الكمبيوتر أو الموبايل في أي وقت، بواجهة عربية ووضع ليلي مريح
                                    للعين.</span><span class="en">From desktop or mobile, anytime, with an Arabic
                                    interface and an eye-friendly dark mode.</span></p>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        {{-- ===== الفوائد ===== --}}
        <section id="benefits">
            <div class="wrap">
                <h2><span class="ar">ليه تختار بصمة؟</span><span class="en">Why choose Basma?</span></h2>
                <p class="sub"><span class="ar">النتيجة اللي هتلاحظها من أول شهر</span><span class="en">What you will
                        notice from the first month</span></p>
                <div class="benefits">
                    <div class="benefit"><i class="fa-solid fa-hourglass-half"></i>
                        <h3><span class="ar">وفّر وقت الحسابات</span><span class="en">Save calculation time</span></h3>
                        <p><span class="ar">بدل ما تراجع الشيتات يدويًا آخر الشهر، المرتبات تطلع جاهزة.</span><span
                                class="en">No more manual sheets at month end. Payroll comes out ready.</span></p>
                    </div>
                    <div class="benefit"><i class="fa-solid fa-scale-balanced"></i>
                        <h3><span class="ar">حسابات عادلة وواضحة</span><span class="en">Fair, transparent
                                numbers</span></h3>
                        <p><span class="ar">كل تأخير وإضافي مبني على بصمة الموظف وورديته، وتقدر تشرح الرقم لأي
                                حد.</span><span class="en">Every late and overtime minute comes from the employee's
                                punch and shift, so you can explain any number.</span></p>
                    </div>
                    <div class="benefit"><i class="fa-solid fa-eye"></i>
                        <h3><span class="ar">رؤية كاملة</span><span class="en">Full visibility</span></h3>
                        <p><span class="ar">لوحة تحكم وتقارير تخليك تعرف الصورة كلها في ثواني.</span><span
                                class="en">A dashboard and reports show the whole picture in seconds.</span></p>
                    </div>
                    <div class="benefit"><i class="fa-solid fa-lock"></i>
                        <h3><span class="ar">تحكم وأمان</span><span class="en">Control and safety</span></h3>
                        <p><span class="ar">صلاحيات لكل مستخدم واعتماد للمرتبات قبل الصرف.</span><span
                                class="en">Per-user permissions and payroll approval before payment.</span></p>
                    </div>
                </div>
            </div>
        </section>

        {{-- ===== كيف يعمل ===== --}}
        <section id="how">
            <div class="wrap">
                <h2><span class="ar">كيف يعمل؟</span><span class="en">How it works</span></h2>
                <p class="sub"><span class="ar">أربع خطوات وتبدأ</span><span class="en">Four steps and you are
                        running</span></p>
                <div class="grid steps">
                    <div class="card">
                        <div class="num">1</div>
                        <h3><span class="ar">جهّز شركتك</span><span class="en">Set up your company</span></h3>
                        <p><span class="ar">سجّل الدخول وأضف الأقسام والورديات وبيانات الموظفين وأكواد
                                بصمتهم.</span><span class="en">Log in and add departments, shifts, employees and
                                their fingerprint codes.</span></p>
                    </div>
                    <div class="card">
                        <div class="num">2</div>
                        <h3><span class="ar">ارفع البصمات</span><span class="en">Bring in the punches</span></h3>
                        <p><span class="ar">ارفع ملف الحضور من الجهاز أو اربط الجهاز، والبرنامج يعالج البيانات
                                لوحده.</span><span class="en">Upload the device's attendance file or connect the
                                device, and Basma processes it for you.</span></p>
                    </div>
                    <div class="card">
                        <div class="num">3</div>
                        <h3><span class="ar">راجع الحضور</span><span class="en">Review attendance</span></h3>
                        <p><span class="ar">شوف التأخير والإضافي والغياب لكل يوم، وصحّح لو في حاجة تحتاج
                                مراجعة.</span><span class="en">See lateness, overtime and absence for each day, and
                                correct anything that needs a look.</span></p>
                    </div>
                    <div class="card">
                        <div class="num">4</div>
                        <h3><span class="ar">اطلع المرتبات</span><span class="en">Run payroll</span></h3>
                        <p><span class="ar">احسب المرتبات، اعتمدها، واطبع التقارير أو صدّرها Excel وPDF.</span><span
                                class="en">Calculate payroll, approve it, then print or export reports to Excel and
                                PDF.</span></p>
                    </div>
                </div>
            </div>
        </section>

        {{-- ===== فيديو الشرح: يظهر فقط لما يتحط الرابط في أعلى الملف ===== --}}
        @if ($videoEmbed || $videoFile)
            <section id="video">
                <div class="wrap">
                    <h2><span class="ar">شاهد بصمة في دقيقة</span><span class="en">See Basma in one minute</span></h2>
                    <p class="sub"><span class="ar">شرح سريع لأهم مميزات البرنامج</span><span class="en">A quick tour of
                            the main features</span></p>
                    <div class="video-frame">
                        @if ($videoEmbed)
                            <iframe src="{{ $videoEmbed }}" title="شرح برنامج بصمة" loading="lazy"
                                allow="accelerometer; encrypted-media; gyroscope; picture-in-picture; fullscreen"
                                allowfullscreen referrerpolicy="strict-origin-when-cross-origin"></iframe>
                        @else
                            <video controls preload="metadata" playsinline>
                                <source src="{{ $videoFile }}">
                            </video>
                        @endif
                    </div>
                </div>
            </section>
        @endif

        {{-- ===== أسئلة شائعة ===== --}}
        <section id="faq">
            <div class="wrap">
                <h2><span class="ar">أسئلة شائعة</span><span class="en">Frequently asked questions</span></h2>
                <p class="sub"><span class="ar">إجابات سريعة قبل ما تبدأ</span><span class="en">Quick answers before you
                        start</span></p>
                <div class="faq">
                    <details>
                        <summary><span class="ar">هل أحتاج جهاز بصمة معين؟</span><span class="en">Do I need a specific
                                fingerprint device?</span></summary>
                        <p><span class="ar">تقدر ترفع ملف الحضور اللي بيطلعه جهاز البصمة عندك، أو تربط الجهاز
                                مباشرة. تواصل معنا لو عندك جهاز وعاوز تتأكد من التوافق.</span><span
                                class="en">You can upload the attendance file your device exports, or connect the
                                device directly. Contact us to confirm compatibility with your device.</span></p>
                    </details>
                    <details>
                        <summary><span class="ar">هل يدعم أكثر من وردية للموظف؟</span><span class="en">Can one employee
                                have several shifts?</span></summary>
                        <p><span class="ar">أيوه. تقدر تحدد وردية ثابتة، أو ورديات بتواريخ محددة، أو تعيّن ورديات
                                لمجموعة موظفين مرة واحدة.</span><span class="en">Yes. Use a fixed shift, dated shifts,
                                or assign shifts to a group of employees at once.</span></p>
                    </details>
                    <details>
                        <summary><span class="ar">هل أقدر أطبع التقارير؟</span><span class="en">Can I print the
                                reports?</span></summary>
                        <p><span class="ar">طبعًا. كل التقارير تتطبع أو تتصدّر PDF وExcel وصورة بنفس
                                النتائج.</span><span class="en">Yes. Every report can be printed or exported to PDF,
                                Excel or image with the same results.</span></p>
                    </details>
                    <details>
                        <summary><span class="ar">هل أقدر أدير أكثر من شركة؟</span><span class="en">Can I manage more
                                than one company?</span></summary>
                        <p><span class="ar">أيوه، من حساب واحد، وبيانات كل شركة منفصلة تمامًا.</span><span
                                class="en">Yes, from one account, with each company's data fully separate.</span></p>
                    </details>
                    <details>
                        <summary><span class="ar">إزاي أبدأ؟</span><span class="en">How do I start?</span></summary>
                        <p><span class="ar">اتصل بنا أو كلمنا على واتساب، وهنجهز لك حسابك ونساعدك في الإعداد
                                الأول.</span><span class="en">Call us or message us on WhatsApp and we will set up your
                                account and help with the first setup.</span></p>
                    </details>
                </div>
            </div>
        </section>

        {{-- ===== الدعوة للتواصل ===== --}}
        <section id="start">
            <div class="wrap">
                <div class="final">
                    <h2><span class="ar">جاهز تبدأ؟</span><span class="en">Ready to start?</span></h2>
                    <p><span class="ar">سجّل الدخول الآن وابدأ إدارة الحضور بذكاء، أو كلمنا ونجهز لك كل
                            حاجة.</span><span class="en">Log in now and start managing attendance smartly, or talk to us
                            and we will set everything up.</span></p>
                    <div class="final-actions">
                        <a class="btn" href="https://fingerprint.gdwal.com" target="_blank" rel="noopener"><span
                                class="ar">تسجيل الدخول</span><span class="en">Log in</span></a>
                        <a class="btn ghost" href="tel:{{ $phone }}"><i class="fa-solid fa-phone"></i>&nbsp;<span
                                class="ar">اتصل بنا</span><span class="en">Call us</span></a>
                        <a class="btn ghost" href="{{ $whatsapp }}" target="_blank" rel="noopener"><i
                                class="fa-brands fa-whatsapp"></i>&nbsp;<span class="ar">واتساب</span><span
                                class="en">WhatsApp</span></a>
                    </div>
                    <p class="final-phone"><span class="ar">للتواصل:</span><span class="en">Contact:</span> <a
                            href="tel:{{ $phone }}" dir="ltr">{{ $phone }}</a></p>
                </div>
            </div>
        </section>
    </main>
    <footer>
        <span class="ar">© 2026 برنامج بصمة. جميع الحقوق محفوظة.</span><span class="en">© 2026 Basma. All rights
            reserved.</span>
        <span class="footer-credit" dir="ltr">Website designed by <span class="footer-credit-braces">{</span> <a
                class="footer-credit-name" href="https://gdwal.com" target="_blank" rel="noopener">Gdwal</a> <span
                class="footer-credit-braces">}</span></span>
    </footer>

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
                    ? 'بصمة | لإدارة الحضور والانصراف والمرتبات'
                    : 'Basma | Attendance & Payroll Management';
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
    <a href="{{ $whatsapp }}" class="whatsapp-float" target="_blank" rel="noopener noreferrer"
        aria-label="Contact us on WhatsApp" title="تواصل معنا عبر واتساب">

        <i class="fa-brands fa-whatsapp"></i>

    </a>
</body>

</html>
