<html>

<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Beershop</title>
    <link rel="icon" href="{{ asset('/images/kkkkk.png') }}" type="image/png">
    <!-- Render All Elements Normally -->
    <link rel="stylesheet" href="{{ asset('../css/normalize.css') }}">
    <!-- Main template file -->
    <link rel="stylesheet" href="{{ asset('../css/main.css') }}">
    <!-- another css template file -->
    <link rel="stylesheet" href="{{ asset('assets/css/main.css') }}">
    <link rel="stylesheet" href="{{ asset('/css/products.css') }}">
    <link rel="stylesheet" href="{{ asset('/css/cart.css') }}">
    <link rel="stylesheet" href="{{ asset('/css/product.css') }}">
    <!-- Bootstrap library -->
    <link rel="stylesheet" href="{{ asset('../css/bootstrap.min.css') }}">
    <!-- Font Awsome library -->
    <link rel="stylesheet" href="{{ asset('../css/all.min.css') }}">
    <!-- Google Fonts -->
    <!-- <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Open+Sans:wght@400;700&display=swap" rel="stylesheet"> -->
</head>

<body>
    <div class="co">

    <div class="top-bar">
        <div class="left-box">
            <div class="list">
                <i onclick=ff() class="fa-solid fa-bars"></i>
            </div>
            <a class="logo" href="/">
                <img src="{{ asset('../images/kkkk.jpg') }}" alt="logo">
                <p><span>beer</span>shop</p>
            </a>
        </div>
        <div class="right-box">
            <div class="profile">
                @guest
                    @if (Route::has('register'))
                        <li class="second-li">
                            <a href="{{ route('register') }}">{{ __('string.register') }}</a>
                        </li>
                    @endif
                    <span>
                        @if (Route::has('login'))
                            <li class="first-li">
                                <a href="{{ route('login') }}"><i class="fa-regular fa-user"></i>{{ __('string.login') }}</a>
                            </li>
                        @endif
                    @else
                        <li class="third-li" style="margin-left: 40px!important;">
                            <a id="navbarDropdown" href="#" role="button" aria-haspopup="true" aria-expanded="false"
                                v-pre>
                                <i class="fa-regular fa-user"></i> {{ Auth::user()->name }}
                            </a>
                        </li>
                    @endguest
                </span>
            </div>
            <a class="two" href="/showcart">
                <div class="cart">
                    <i class="fa-solid fa-cart-shopping"></i>
                    <span>{{ $cartcount }}</span>
                </div>
            </a>
        </div>
    </div>



    <nav>
        <div class="left-list">
            <p>{{__('string.cat')}}</p>
            <ul class="menu">
                @foreach ($allcategories as $item)
                    <li><a class="choice" href="/products/{{ $item->id }}">{{session()->get('locale') === 'en' ? $item->name : $item->namear }}</a>
                        <ul class="sub">
                            @foreach ($allsecondcategories as $secondcategory)
                                @if ($secondcategory->category_id == $item->id)
                                    <li>
                                        <a class="in" href="/products/{{ $item->id }}/{{ $secondcategory->id }}">{{session()->get('locale') === 'en' ? $secondcategory->name : $secondcategory->namear }}</a>
                                    </li>
                                @endif
                            @endforeach
                        </ul>
                    </li>
                @endforeach
                @auth
                    @if (Route::has('login'))
                        <li><a class="choice" href="/showuserorders">-{{ __('string.yourorders') }}</a>
                            @if (Auth::user()->role == 'admin')
                        <li class="five-li">
                            <a class="choice" href="{{ route('showdash') }}">>Admin dashboard</a>
                        </li>
                    @endif
                    @if (Auth::user()->role == 'seller')
                        <li class="five-li">
                            <a class="choice" href="{{ route('showsellerproduct') }}">>seller dashboard</a>
                        </li>
                    @endif
                    <li class="four-li">
                        <a class="choice"
                            href="{{ route('logout') }}"onclick="event.preventDefault();document.getElementById('logout-form').submit();">
                            {{ __('string.logout') }}
                        </a>
                        <form id="logout-form" action="{{ route('logout') }}" method="POST" class="d-none">
                            @csrf
                        </form>
                    </li>
                    @endif
                @endauth
                {{-- <form action="{{ route('changelang') }}" method="POST">
                    @csrf
                    @if (session()->get('lacale') === 'en')
                        <button class="lang arbutton" type="submit" style="color: gray !important;" value="en">English</button>
                        <button class="lang arbutton" type="submit" value="ar">English</button>
                        @else
                        <button class="lang arbutton" type="submit" value="en">English</button>
                        <button class="lang arbutton" type="submit" style="color: gray !important;" value="ar">English</button>
                    @endif
                </form> --}}
                <form action="{{ route('changelang', ['locale' => session()->get('locale') === 'en' ? 'ar' : 'en']) }}" method="POST">
                    @csrf
                    @if (session()->get('locale') === 'en')
                        <button class="lang arbutton" type="submit" style="color: gray !important;" value="en">English</button>
                        <button class="lang enbutton" type="submit" value="ar">Arabic</button>
                    @else
                        <button class="lang arbutton" type="submit" value="en">English</button>
                        <button class="lang enbutton" type="submit" style="color: gray !important;" value="ar">Arabic</button>
                    @endif
                </form>
                {{-- <form action="{{ route('changelang', 'ar') }}" method="POST">
                    @csrf
                    @if (session()->get('lacale') === 'ar')
                        <button style="color: gray!important;" class="lang enbutton" type="submit">Arabic</button>
                    @else
                        <button class="lang enbutton" type="submit">Arabic</button>
                    @endif
                </form> --}}
            </ul>
        </div>
    </nav>


    <header>
        <div class="container">
            <div class="search" style="direction: {{session()->get('locale') === 'en' ? 'ltr' : 'rtl'}}">
                <form method="post" action="/search">
                    @csrf()
                    <button type="submit"><i for="ss" class="fa-solid fa-magnifying-glass"></i></button>
                    <input type="text" class="myInput" name="searchkey" id="myInput" onkeyup="myFunction()"
                        placeholder="{{ __('string.searchbar') }}" autocomplete="off">
                    <ul class="myUL" id="myUL" {{ $num = 1 }}>
                        @foreach ($allcategories as $item)
                            <li class="{{ $num }}"><a
                                    href="/products/{{ $item->id }}">{{session()->get('locale') === 'en' ? $item->name : $item->namear }}</a></li>
                            <php? {{ $num++ }}>
                        @endforeach
                        @foreach ($allsecondcategories as $item)
                            <li class="{{ $num }}"><a
                                    href="/products/{{ $item->category_id }}/{{ $item->id }}">{{session()->get('locale') === 'en' ? $item->name : $item->namear }}</a>
                            </li>
                            <php? {{ $num++ }}>
                        @endforeach
                        @if ($products)
                            @foreach ($products as $item)
                                <li class="{{ $num }}"><a
                                        href="/products/{{ $item->category_id }}/{{ $item->second_category_id }}">{{session()->get('locale') === 'en' ? $item->name : $item->namear }}</a>
                                </li>
                                <php? {{ $num++ }}>
                            @endforeach
                        @endif
                </form>
                </ul>
            </div>
            <div class="under-bar">
                <ul class="main-categories">
                    {{-- <li><a href="/products/">AllCategories</a></li> --}}
                    @foreach ($allcategories as $item)
                        <li><a href="/products/{{ $item->id }}">{{session()->get('locale') === 'en' ? $item->name : $item->namear }}</a></li>
                    @endforeach
                </ul>
            </div>
        </div>
    </header>


    @yield('content')

    </div>
    <footer>
        <div class="container">
            <p class="f">{{ __('string.footer1') }}</p>
            <div class="i-cont">
                <i class="fa-brands fa-youtube"></i>
                <i class="fa-brands fa-twitter"></i>
                <i class="fa-brands fa-facebook"></i>
            </div>
            <ul>
                <li><a href="#">{{ __('string.footerlist1') }}</a></li>
                <li><a href="#">{{ __('string.footerlist2') }}</a></li>
                <li><a href="#">{{ __('string.footerlist3') }}</a></li>
                <li><a href="#">{{ __('string.footerlist4') }}</a></li>
            </ul>
            <hr>
            <p class="l">{{ __('string.footer2') }}</p>
        </div>
    </footer>
    <div class="loader" id="loader" style="display: none">
        <div class="loader-inner">
            <div class="circle"></div>
        </div>
    </div>
    <script src="{{ asset('../js/main.js') }}"></script>
    {{-- <script src="{{ asset('assets/js/main.js') }}"></script> --}}
</body>

</html>
