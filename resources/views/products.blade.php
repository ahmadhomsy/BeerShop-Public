@extends('layouts.master')
@section('content')

<div class="products">
  <div class="container">
    @if ($categories != '')
    @foreach ($categories as $item)
    <p class="head" style="display: flex; justify-content:center;">{{session()->get('locale') === 'en' ? $item->name : $item->namear }} <span style="padding: 0 7px">{{ __('string.header3') }}</span></p>
    @endforeach
    @endif
    @if ($categories == '')
    <p class="head">{{ __('string.header4') }}</p>
    @endif

    <div class="box-cont">
        @foreach ($products as $item)
        <div class="box">
            <a href="/showproduct/{{$item->id}}">
            <img src="{{asset($item->imgpath)}}" alt="imgpath">
            <p>{{session()->get('locale') === 'en' ? $item->name : $item->namear }}</p>
            <p>{{$item->description}}</p>
            <p>{{ __('string.showproduct1') }} - {{ __('string.showproduct5') }}:<span>{{$item->quantity}}</span></p>
            <h2>{{$item->price}} {{ __('string.showproduct2') }}</h2>
            </a>
            <a href="/addcart/{{$item->id}}" class="cart-btn"><i class="fas fa-shopping-cart"></i>{{ __('string.showproduct3') }}</a>
        </div>
        @endforeach
    </div>
  </div>
</div>


@endsection
