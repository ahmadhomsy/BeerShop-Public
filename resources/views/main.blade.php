@extends('layouts.master')

@section('content')
    <div class="main">
        <div class="container">
            <div class="slideshow-container">
                @foreach ($sliderimage as $item)
                    <div class="mySlides fade">
                        <img src="{{ asset($item->imgpath) }}">
                        <div class="text">{{ $item->slider->description }}</div>
                    </div>
                @endforeach


                <a class="prev" onclick="plusSlides(-1)">&#10094;</a>
                <a class="next" onclick="plusSlides(1)">&#10095;</a>
            </div>
            <br>
        </div>
    </div>


    <div class="row first">
        <div class="aa text-center">
            <div class="section-title text-center">
                <h3 style="display:flex;  justify-content: center; "><span class="blue-text" style="padding: 0 7px;">{{ __('string.header1') }} </span> {{ __('string.header11') }}</h3>
                <p>{{ __('string.header12') }}</p>
            </div>
        </div>
    </div>
    <div class="product-section mt-50 mb-50">
        <div class="container">
            <div class="second">
                @foreach ($lastproducts as $item)
                    <div class="single-product-item">
                        <a href="/showproduct/{{ $item->id }}">
                            <div class="product-image">
                                <img src="{{ asset($item->imgpath) }}" alt="productimg">
                            </div>
                            <h3>{{session()->get('locale') === 'en' ? $item->name : $item->namear }}</h3>
                            <p class="product-price"><span>{{ $item->quantity }}</span> {{ $item->price }}$ </p>
                        </a>
                        <a href="/addcart/{{ $item->id }}" class="c-btn"><i class="fas fa-shopping-cart"></i>{{ __('string.showproduct3') }}</a>
                    </div>
                @endforeach
            </div>
        </div>
    </div>


    <div class="categoriesSection">
        <div class="container">
            <p class="head">{{ __('string.header2') }}</p>
            <div class="box-cont">
                @foreach ($allcategories as $item)
                    <a class="f" href="/products/{{ $item->id }}">
                        <div class="box">
                            <img src="{{ asset($item->imgpath) }}" alt="cat-img">
                            <p>{{session()->get('locale') === 'en' ? $item->name : $item->namear }}</p>
                        </div>
                    </a>
                @endforeach
            </div>
        </div>
    </div>

    @foreach ($allcategories as $item)
        <p class="head categoryProductsP" style="display:flex;  justify-content: center; "><span style="padding: 0 7px;">{{session()->get('locale') === 'en' ? $item->name : $item->namear}}</span> {{ __('string.header3') }}</p>
        <div class="categoryProducts">
            <div class="container">
                <div class="box-cont">
                    @foreach ($products as $product)
                        @if ($product->category_id == $item->id)
                            <div class="box">
                                <img src="{{ asset($product->imgpath) }}" alt="imgpath">
                                <p>{{session()->get('locale') === 'en' ? $product->name : $product->namear}}</p>
                                <h2>{{ $product->price }}$</h2>
                                <a href="/showproduct/{{ $product->id }}" class="btn ">{{ __('string.showproduct4') }}</a>
                            </div>
                        @endif
                    @endforeach
                </div>
            </div>
        </div>
    @endforeach
@endsection
