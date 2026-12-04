<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title itemprop="name">
        {{config("app.name")}}
    </title>
    <meta name="twitter:card" content="summary" />
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:site" content="@enpix" />
    <meta name="twitter:creator" content="@enpix" />
    <meta name="twitter:title" content="{{config("app.name")}}" />
    <meta name="twitter:description" content="Tasks Remember" />
    <meta name="twitter:image"
        content="https://s3.amazonaws.com/creativetim_bucket/products/737/original/corporate-ui-dashboard-laravel.jpg?1695288974" />
    <meta name="twitter:url" content="{{config("app.url")}}" />
    <meta name="description" content="Tasks Remember">
    <meta name="keywords" content="">
    <meta property="og:app_id" content="">
    <meta property="og:type" content="product">
    <meta property="og:title" content="{{config("app.name")}}">
    <meta property="og:url" content="{{config("app.url")}}">
    <meta property="og:image"
        content="https://s3.amazonaws.com/creativetim_bucket/products/737/original/corporate-ui-dashboard-laravel.jpg?1695288974">
    <meta property="product:price:amount" content="FREE">
    <meta property="product:price:currency" content="EUR">
    <meta property="product:availability" content="in Stock">
    <meta property="product:brand" content="">
    <meta property="product:category" content="Admin &amp; Dashboards">
    <meta name="data-turbolinks-track" content="false">

    <link rel="apple-touch-icon" sizes="76x76" href="/assets/img/apple-icon.png">
    <link rel="icon" type="image/png" href="/assets/img/favicon.png">
    <title>
        {{config("app.name")}}
    </title>
    <!--     Fonts and icons     -->
    <link
        href="https://fonts.googleapis.com/css?family=Open+Sans:300,400,600,700|Noto+Sans:300,400,500,600,700,800|PT+Mono:300,400,500,600,700"
        rel="stylesheet" />
    <!-- Nucleo Icons -->
    <link href="/assets/css/nucleo-icons.css" rel="stylesheet" />
    <link href="/assets/css/nucleo-svg.css" rel="stylesheet" />

    <link href="/assets/css/dataTables.dataTables.css" rel="stylesheet" />
    <link rel="stylesheet" href="/assets/css/bootstrap-colorpicker.min.css">
    <link rel="stylesheet" href="/assets/fonts/fontawesome-all.min.css">
    <link rel="stylesheet" href="/assets/fonts/font-awesome.min.css">
    <link rel="stylesheet" href="/assets/fonts/ionicons.min.css">
    <link rel="stylesheet" href="/assets/fonts/line-awesome.min.css">
    <link rel="stylesheet" href="/assets/fonts/fontawesome5-overrides.min.css">

    <!-- CSRF Token -->
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <!-- Font Awesome Icons -->
    <link href="/assets/css/nucleo-svg.css" rel="stylesheet" />
    <!-- CSS Files -->
    <link id="pagestyle" href="/assets/css/corporate-ui-dashboard.css?v=1.0.0" rel="stylesheet" />
</head>

<body class="g-sidenav-show  bg-black" style="background: #0d1219">

    {{ $slot }}

    @vite(['resources/js/app.js'])
</body>

</html>
