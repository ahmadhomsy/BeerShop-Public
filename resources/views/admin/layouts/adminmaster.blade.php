<html lang="en">

<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, shrink-to-fit=no">
    <meta name="description" content="CoreUI - Open Source Bootstrap Admin Template">
    <meta name="author" content="Łukasz Holeczek">
    <meta name="keyword" content="Bootstrap,Admin,Template,Open,Source,jQuery,CSS,HTML,RWD,dashbboard">
    <title>Admin dashboard</title>
    <!-- Vendors styles-->
    <link rel="stylesheet" href="{{ asset('dashb/vendors/simplebar/css/simplebar.css') }}">
    <link rel="stylesheet" href="{{ asset('dashb/css/vendors/simplebar.css') }}">
    <!-- Main styles for this application-->
    <link href="{{ asset('dashb/css/style.css') }}" rel="stylesheet">
    <link href="{{ asset('css/admin.css') }}" rel="stylesheet">





    <link rel="stylesheet" href="https://cdn.datatables.net/1.11.5/css/jquery.dataTables.min.css">
    <!-- We use those styles to show code examples, you should remove them in your application.-->
    <style>
        .logoimg {
            width: 90px;
            height: 90px;
            margin: 12px;
        }
    </style>
</head>


<body>
    <div class="sidebar sidebar-dark sidebar-fixed" id="sidebar">
        <div class="sidebar-brand d-none d-md-flex">
            <img class="logoimg" src="{{ asset('images/kkkkk.png') }}" alt="logo">
            <svg class="sidebar-brand-narrow" width="46" height="46" alt="CoreUI Logo">
            </svg>
        </div>
        <ul class="sidebar-nav" data-coreui="navigation" data-simplebar="">
            <li class="nav-item"><a class="nav-link" href="/showdash">
                    <svg class="nav-icon"></svg>Admin dashbboard</a></li>
            <li class="nav-title">users</li>
            <li class="nav-item"><a class="nav-link" href="/showusers/2">
                    <svg class="nav-icon">
                    </svg> sellers</a></li>
            <li class="nav-item"><a class="nav-link" href="/showusers/3">
                    <svg class="nav-icon">
                    </svg> costumers</a></li>
            <li class="nav-title">Components</li>
            <li class="nav-group"><a class="nav-link nav-group-toggle" href="#">
                    <svg class="nav-icon">
                    </svg> orders</a>
                <ul class="nav-group-items">
                    <li class="nav-item"><a class="nav-link" href="/mainorders"><span class="nav-icon"></span>Main
                            orders</a></li>
                    <li class="nav-item"><a class="nav-link" href="/sellerorders"><span class="nav-icon"></span>sellers
                            orders</a></li>
                    <li class="nav-item"><a class="nav-link" href="/finishedorders"><span
                                class="nav-icon"></span>finished orders</a></li>
                </ul>
            </li>
            <li class="nav-group"><a class="nav-link nav-group-toggle" href="#">
                    <svg class="nav-icon">
                    </svg> products</a>
                <ul class="nav-group-items">
                    <li class="nav-item"><a class="nav-link" href="/adminshowproducts"><span
                                class="nav-icon"></span>show products</a></li>
                    <li class="nav-item"><a class="nav-link" href="/adminshowlastproducts"><span
                                class="nav-icon"></span>show new products</a></li>
                    <li class="nav-item"><a class="nav-link" href="/adminaddproduct"><span class="nav-icon"></span>add
                            products</a></li>
                </ul>
            </li>
            <li class="nav-group"><a class="nav-link nav-group-toggle" href="charts.html">
                    <svg class="nav-icon">
                    </svg> cart</a>
                <ul class="nav-group-items">
                    <li class="nav-item"><a class="nav-link" href="/admingetcostemercarts">show costemers carts</a></li>
                    <li class="nav-item"><a class="nav-link" href="/admingetsellercarts">show sellers carts</a></li>
                </ul>
            </li>
            <li class="nav-group"><a class="nav-link nav-group-toggle" href="#">
                    <svg class="nav-icon">
                    </svg> category</a>
                <ul class="nav-group-items">
                    <li class="nav-item"><a class="nav-link" href="/adminshowcategories">show categories</a></li>
                    <li class="nav-item"><a class="nav-link" href="/adminshowsecondcategories">show second
                            categories</a></li>
                    <li class="nav-item"><a class="nav-link" href="/adminaddcat">add category</a></li>
                    <li class="nav-item"><a class="nav-link" href="/adminaddscat">add second category</a></li>
                </ul>
            </li>
        </ul>
        <a href="/" class="sidebar-toggler" type="button"></a>
    </div>



    <div class="wrapper d-flex flex-column min-vh-100 bg-light">
        <header class="header header-sticky mb-4">
            <div class="container-fluid" style="justify-content: start!important;">
                <button class="header-toggler px-md-0 me-md-3" type="button"
                    onclick="coreui.Sidebar.getInstance(document.querySelector('#sidebar')).toggle()">
                    <svg class="icon icon-lg">
                        <use xlink:href="vendors/@coreui/icons/svg/free.svg#cil-menu"></use>
                    </svg>
                </button><a class="header-brand d-md-none" href="#">
                    <svg width="118" height="46" alt="CoreUI Logo">
                        <use xlink:href="assets/brand/coreui.svg#full"></use>
                    </svg></a>
                <ul class="header-nav d-none d-md-flex">
                    <li class="nav-item"><a class="nav-link" href="/showdash">dashbboard</a></li>
                    <li class="nav-item"><a class="nav-link" href="#">settings</a></li>
                </ul>
            </div>

            <div class="header-divider"></div>
            <div class="container-fluid">
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb my-0 ms-2">
                        <li class="breadcrumb-item">
                            <!-- if breadcrumb is single--><span>Home</span>
                        </li>
                        <li class="breadcrumb-item active"><span>dashboard</span></li>
                    </ol>
                </nav>
            </div>



            @yield('admincontent')


        </div>
            <footer class="footer">
                <div class="ms-auto">Powered by&nbsp;<a href="">abdullrazak</a></div>
            </footer>
    </div>
    <!-- CoreUI and necessary plugins-->
    <script src="{{ asset('dashb/vendors/@coreui/coreui/js/coreui.bundle.min.js') }}"></script>
    <script src="{{ asset('dashb/vendors/simplebar/js/simplebar.min.js') }}"></script>
    <!-- Plugins and scripts required by this view-->
    <script src="{{ asset('dashb/vendors/chart.js/js/chart.min.js') }}"></script>
    <script src="{{ asset('dashb/vendors/@coreui/chartjs/js/coreui-chartjs.js') }}"></script>
    <script src="{{ asset('dashb/vendors/@coreui/utils/js/coreui-utils.js') }}"></script>
    <script src="{{ asset('dashb/js/main.js') }}"></script>
    <script src="https://cdn.datatables.net/1.11.5/js/jquery.dataTables.min.js"></script>

</body>

</html>
