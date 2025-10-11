@extends('layouts.master')
@section('content')
    <!-- single product -->
    <div class="sing-prod single-product mb-50 "
        style="position:relative; background-color: slategray; padding-top: 100px; padding-bottom: 80px;">
        <div class="container">
            <div class="row" style="{{session()->get('locale') === 'en' ? 'direction: ltr;' : 'direction: rtl;'}}">
                <div class="col-md-5">
                    <div class="single-product-img">
                        <img src="{{ asset($product->imgpath) }}" alt="" style="width: 300px; height:350px;">
                    </div>
                </div>
                <div class="col-md-7">
                    <div class="single-product-content">
                        <h3>{{session()->get('locale') === 'en' ? $product->name : $product->namear }}</h3>
                        <p class="single-product-pricing"><span>{{ __('string.prod1') }}: {{ $product->quantity }}</span>
                            {{ $product->price }}</p>
                        <p>{{ $product->description }}</p>
                        <div class="single-product-form">
                            <form id="addcartq" action="/addcartq" method="POST">
                                @csrf
                                <input type="number" name="quantity" placeholder="0" value="1">
                                <input type="hidden" name="productid" value="{{ $product->id }}">
                            </form>
                            <a style="{{session()->get('locale') === 'en' ? 'right: 12px;' : 'left: 12px;right: unset;'}}" onClick="event.preventDefault(); document.getElementById('addcartq').submit();"
                                class="cart-btn"><i class="fas fa-shopping-cart"></i> {{ __('string.showproduct3') }}</a>
                            @foreach ($allcategories as $item)
                                @if ($item->id === $product->category_id)
                                    <p><strong>{{ __('string.prod2') }}: </strong>{{session()->get('locale') === 'en' ? $item->name : $item->namear }},
                                        @foreach ($allsecondcategories as $val)
                                            @if ($product->second_category_id === $val->id)
                                                {{session()->get('locale') === 'en' ? $val->name : $val->namear }}
                                    </p>
                                @endif
                            @endforeach
                            @endif
                            @endforeach
                        </div>
                        <h4>{{ __('string.prod3') }}:</h4>
                        <ul class="product-share">
                            <li><a href=""><i class="fab fa-facebook-f"></i></a></li>
                            <li><a href=""><i class="fab fa-twitter"></i></a></li>
                            <li><a href=""><i class="fab fa-google-plus-g"></i></a></li>
                            <li><a href=""><i class="fab fa-linkedin"></i></a></li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <!-- end single product -->
    <div class="container">
<div class="sl">
    <div class="imgsslider">
        @foreach ($productimgs as $img)
            <img class="sliderimg" src="{{ asset($img->imgpath) }}" alt="Image">
        @endforeach
    </div>

    <div class="slider-controls">
        <button class="btn-sliderp btn" onclick="changeSlide(-1)">{{ __('string.prod4') }}</button>
        <button class="btn-slidern btn" onclick="changeSlide(1)">{{ __('string.prod5') }}</button>
    </div>
</div>
</div>

    <p class="same1ProductSectionP" class="head">{{ __('string.prod6') }}</p>
    <div class="same1ProductSection">
        <div class="container">
            <div class="box-cont">
                @foreach ($productsecondcat as $item)
                    <div class="box">
                        <img src="{{ $item->imgpath }}" alt="imgpath">
                        <p>{{session()->get('locale') === 'en' ? $item->name : $item->namear }}</p>
                        <h2>{{ $item->price }}$</h2>
                        <a class="showbutton" href="/showproduct/{{ $item->id }}">{{ __('string.showproduct4') }}</a>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    <p class="same2ProductSectionP">{{ __('string.prod6') }}</p>
    <div class="same2ProductSection">
        <div class="container">
            <div class="box-cont">
                @foreach ($productcat as $item)
                    <div class="box">
                        <img src="{{ $item->imgpath }}" alt="imgpath">
                        <p>{{session()->get('locale') === 'en' ? $item->name : $item->namear }}</p>
                        <h2>{{ $item->price }}$</h2>
                        <a class="showbutton" href="/showproduct/{{ $item->id }}">{{ __('string.showproduct4') }}</a>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    <script>
        // let slides = document.querySelectorAll('.sliderimg');
let nbtn = document.querySelector('.btn-slidern');
let pbtn = document.querySelector('.btn-sliderp');

let currentSlide = 0;
function changeSlide(direction) {
    const slides = document.querySelector('.imgsslider');
    const totalSlides = slides.children.length;
    currentSlide = (currentSlide + direction + totalSlides) % totalSlides;
    // slides.style.transform = `translateX(-${currentSlide * 100}%)`;
    slides.style.transform = `translateX(-${currentSlide * 450}px)`;

}

// function removeall() {
//     slides[0].classList.remove('active');
//     slides[1].classList.remove('active');
//     slides[2].classList.remove('active');
// };

// nbtn.addEventListener('click', () => {
//     if (slides[0].classList.contains('active')) {
//         removeall();
//         slides[1].classList.add('active');
//     }
//     if (slides[1].classList.contains('active')) {
//     removeall();
//     slides[2].classList.add('active');
//     }
// });

// pbtn.addEventListener('click', () => {
//     if (slides[2].classList.contains('active')) {
//         removeall();
//         slides[1].classList.add('active');
//     }
//     if (slides[1].classList.contains('active')) {
//     removeall();
//     slides[0].classList.add('active');
//     }
// });
// slides[1].classList.add('active');


    </script>

@endsection
