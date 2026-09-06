<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    @include('partials.global-assets')
    <title>@yield('title', 'Naqdino')</title>
    @stack('styles') {{-- برای اضافه کردن استایل‌های اختصاصی هر صفحه --}}
    <style>
body {
    /* direction: rtl; */
    display: flex;
    justify-content: center;
    margin: 0;
    padding: 0;
    font-family: 'Vazir', Tahoma, sans-serif;
    background-color: #0f172a; /* بک‌گراند پشت کانتینر اصلی */
}

@media (min-width: 768px){
    .container{
        width: 100%;
        max-width: 480px;
        /* min-height: calc(100vh - 40px); */
        /* margin: 20px 0; */
        border-radius: 20px;
        box-shadow: 0 20px 50px rgba(15, 23, 42, 0.3);
    }
}

.container {
    width: 100%;
    max-width: 768px;
    background-color: #f0f4f7;
    min-height: 100vh;
    box-sizing: border-box;
    background-size: cover;
    background-position: center;
    transition: background-image 0.5s ease, color 0.3s ease; /* انیمیشن نرم هنگام تغییر بک‌گراند بازی */
}
    </style>
</head>
<body>

    {{-- محتوای اصلی صفحه --}}
    {{-- <div class="main-content"> --}}
    @yield('content')
    {{-- </div> --}}

    @include('layout.bottom-menu')

    @stack('scripts')       
</body>
</html>