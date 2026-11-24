<!DOCTYPE html>
<html lang="en" dir="rtl">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <link rel="stylesheet" href="{{ asset('assets-welcome/vendor/bootstrap/css/bootstrap.rtl.min.css') }}">
  <link rel="stylesheet" href="{{ asset('assets-welcome/css/style.css') }}">
  <link rel="stylesheet" href="{{ asset('assets-welcome/vendor/bootstrap/') }}">
  <link rel="stylesheet" href="{{ asset('assets-welcome/vendor/bootstrap-icons/bootstrap-icons.css') }}">
  <link rel="stylesheet" href="{{ asset('assets-welcome/vendor/swiper/swiper-bundle.min.css') }}">
  <link rel="stylesheet" href="{{ asset('assets-welcome/vendor/aos/aos.css') }}">
  <link rel="icon" type="image/png" href="{{ asset('images/favicon.png') }}">
  <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@200;300;400;500;600;700;800;900&amp;display=swap" rel="stylesheet">
  <title>بصمة</title>
  <meta name="description" content="نظام إدارة الحضور والانصراف">
  <meta name="keywords" content="حضور وانصراف، نظام، بصمة">
  <meta property="og:type" content="website">
  <meta property="og:title" content="بصمة">
  <meta property="og:description" content="نظام إدارة الحضور والانصراف">
  <meta property="og:image" content="https://fingerprint.gdwal.com/images/logo-share-wide.png">
  <meta property="og:image:width" content="1200">
  <meta property="og:image:height" content="630">
  <link rel="apple-touch-icon" sizes="180x180" href="images/icons/icon-180.png">
  <meta name="apple-mobile-web-app-capable" content="yes">
  <meta name="apple-mobile-web-app-title" content="بصمة">
  <meta name="apple-mobile-web-app-status-bar-style" content="default">
  <link rel="manifest" href="/manifest.json">



  <meta property="og:url" content="{{ url('/') }}">
  <meta property="og:site_name" content="بصمة">
</head>

<body>
  <nav id="header" class="navbar navbar-expand-lg  fixed-top">
    <div class="container-fluid">
      <div class="navbar-brand" href="#">
        <img src="{{ asset('assets-welcome/img/logo.png') }}" alt="Bootstrap" width="30" height="24">
      </div>
      <button class="navbar-toggler collapsed d-flex d-lg-none flex-column justify-content-around" type="button"
        data-bs-toggle="collapse" data-bs-target="#navbarSupportedContent" aria-controls="navbarSupportedContent"
        aria-expanded="false" aria-label="Toggle navigation">
        <span class="toggler-icon top-bar"></span>
        <span class="toggler-icon middle-bar"></span>
        <span class="toggler-icon bottom-bar"></span>

      </button>
      <div class="collapse navbar-collapse" id="navbarSupportedContent">
        <ul class="navbar-nav ml-auto mb-2 mb-lg-0">
          <li class="nav-item">
            <a class="nav-link active" aria-current="page" href="#">الرئيسية</a>
          </li>
          <li class="nav-item">
            <a class="nav-link active" aria-current="page" href="#services">عن البرنامج</a>
          </li>
          <li class="nav-item">
            <a class="nav-link active" aria-current="page" href="#footer">أتصل بنا</a>
          </li>
          <li class="nav-item button">
            <a class="nav-link" href="{{ url('/admin') }}">
                تسجيل الدخول
            </a>
          </li>

        </ul>
      </div>
    </div>
  </nav>

  <div id="carouselExampleAutoplaying" class="carousel slide" data-bs-ride="carousel">
    <div class="carousel-inner">
      <div class="carousel-item slide1 active ">
        <div class="slider">
          <img src="{{ asset('assets-welcome/img/hero.png') }}" alt="Slider Image" data-aos="zoom-in">
          <h3>نظام ذكي لإدارة  </h3>
          <h4>الحضور والانصراف والرواتب</h4>
        </div>
      </div>
    </div>
  </div>
  <main>

    <!-- ======= Services Section ======= -->
    <section class="services" id="services">
      <div class="section-title mb-4" >
        <h3> تحكم كامل في حضور الموظفين من أول بصمة لحد احتساب الساعات والخصومات، بدقة عالية وبدون تدخل يدوي مرهق.</h3>
      </div>
      <div class="row">
        <div class="col-lg-4 col-md-6">
          <div class="icon-box" >
            <div class="icon"><i class="bi bi-bookmark-x-fill" style="color: #DB504A;"></i></div>
            <h4 class="title">المشاكل اللي بيحلها</h4>
            <p class="description">- تقليل أخطاء التسجيل اليدوي<br> 
- تسريع استخراج الحضور والانصراف<br>
- حساب التأخير والانصراف المبكر والأوفر تايم بدقة<br>
- التعامل مع الشفتات الليلية والمعقدة تلقائياً<br>
- معالجة حالات غياب البصمة أو نقصها بشكل منظم</p>
          </div>
        </div>
        <div class="col-lg-4 col-md-6 mt-5 mt-md-0">
          <div class="icon-box"  >
            <div class="icon"><i class="bi bi-bookmark-dash-fill" style="color: #5c4aff;"></i></div>
            <h4 class="title"> المميزات</h4>
            <p class="description">- معالجة تلقائية لبصمات الموظفين يوميًا<br>
- ربط كل موظف بالشفت المناسب بشكل ذكي<br>
- دعم الشفتات التي تمتد لليوم التالي<br>
- احتساب `التاخير` و`الخروج المبكر` و`الاضافى`<br>
- تطبيق فترات السماح حسب إعدادات الشركة<br>
- التعرف على حالات `عدم وجود بصمة الدخول والخروج تلقائيا`<br>
- دعم تعدد الشركات والموظفين والشفتات<br>
- تحديث سجلات الحضور بشكل مباشر ودقيق</p>
          </div>
        </div>

        <div class="col-lg-4 col-md-6 mt-5 mt-lg-0 ">
          <div class="icon-box" >
            <div class="icon"><i class="bi bi-bookmark-check-fill" style="color: #73ce78;"></i></div>
            <h4 class="title"> النتيجة</h4>
            <p class="description">- دقة أعلى في البيانات<br>
- وقت أقل في المراجعة اليدوية<br>
- تقارير أوضح لإدارة الموارد البشرية<br>
- قرارات أسرع مبنية على بيانات موثوقة</p>
          </div>
        </div>

      </div>
    </section>
    <!-- End Services Section -->

        <!-- ======= About Section ======= -->
    <section class="about" id="about">
      
      <div class="row d-flex">
        <img src="{{ asset('assets-welcome/img/about.png') }}" alt="" class="order-1 col-md-3 ">
        <h3 class="col-md-8 order-2 p-5" >لوحة تحكم سهلة الاستخدام ومتوافقة مع جميع الاجهزة وتدعم الوضع الليلى  </h3>

      </div>
    </section>
    <!-- End About Section -->


  </main>

  <footer id="footer" class="pb-0">
    <div class="row  text-center">
    <div class="col-12 col-md-12 pb-5 text-start">
        <img src="{{ asset('assets-welcome/img/footer.png') }}" alt="Footer Image">
        <p>
            نظام حضور وانصراف ذكي يختصر الوقت، يقلل الأخطاء، ويمنحك تحكمًا كاملًا في كل دقيقة عمل.
        </p>
    </div>

    <div class="col-12 col-md-6 mb-2">
        <h5>روابط مفيدة</h5>
        <ul class="nav flex-column">
            <li class="nav-item mb-2"><a href="#" class="nav-link p-0">الرئيسية</a></li>
            <li class="nav-item mb-2"><a href="#services" class="nav-link p-0">عن البرنامج</a></li>
            <li class="nav-item mb-2"><a href="#footer" class="nav-link p-0">اتصل بنا</a></li>
        </ul>
    </div>

    <div class="col-12 col-md-4 mb-2">
        <h5>الإيميل</h5>
        <a href="mailto:gemo.phone@gmail.com">gemo.phone@gmail.com</a>

        <br><br>

        <h5>اتصل بنا</h5>
        <a href="tel:01228448050">01228448050</a>
    </div>
    </div>
    <div class=" footer-bottom text-center border-top py-2 ">
      &copy; Copyright <strong><span><a href="https://www.gdwal.com/">GDWAL</a></span></strong>. All Rights Reserved
    </div>
  </footer>
  <script src="{{ asset('assets-welcome/vendor/swiper/swiper-bundle.js') }}"></script>
  <script src="{{ asset('assets-welcome/vendor/aos/aos.js') }}"></script>
  <script src="{{ asset('assets-welcome/js/main.js') }}"></script>
  <script src="{{ asset('assets-welcome/vendor/bootstrap/js/bootstrap.bundle.min.js') }}"></script>

  <script>
    AOS.init();
  </script>
  <script>
    const navEl = document.querySelector('.navbar');
    window.addEventListener('scroll', () => {
      if (window.scrollY >= 100) {
        navEl.classList.add('navbar-scrolled')
      } else {
        navEl.classList.remove('navbar-scrolled')
      }
    })
  </script>
  <script>
    // Add an event listener to close the navbar menu when a link is clicked
    document.querySelectorAll('.navbar-nav > .nav-item > .nav-link').forEach(item => {
      item.addEventListener('click', () => {
        if (window.innerWidth < 992) { // Collapse only on mobile view
          const navbarCollapse = document.querySelector('.navbar-collapse');
          if (navbarCollapse.classList.contains('show')) {
            navbarCollapse.classList.remove('show');
          }
        }
      });
    });
  </script>

</body>

</html>