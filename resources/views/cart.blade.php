@extends('layouts.master')
@section('content')
    {{-- <div class="cart">
  <div class="container">
    <div class="headbox">
      <h3>Shopping Cart</h3>
      <p>the price:</p>
    </div>
    <div class="cartbox">
      <div class="box-cont">
        <div class="box">
          <a class="delete" href="#">x</a>
          <a href="#" class="imgcont"><img src="/images/shoes.jpg" alt=""></a>
          <a href="#" class="pcont"><p>shoes for child</p></a>
          <p class="text">Lorem ipsum it. At placeat laborum sequi ducimus perspiciatis, similique provident volupta</p>
          <h2>30 SAR</h2>
          <label for="num">Q:</label>
          <select name="q" id="num">
              <option value="1">1</option>
              <option value="2">2</option>
              <option value="4">4</option>
              <option value="5">5</option>
          </select>
        </div>
        <div class="box">
          <a class="delete" href="#">x</a>
          <a href="#" class="imgcont"><img src="/images/shoes.jpg" alt=""></a>
          <a href="#" class="pcont"><p>shoes for child</p></a>
          <p class="text">Lorem ipsum it. At placeat laborum sequi ducimus perspiciatis, similique provident volupta</p>
          <h2>30 SAR</h2>
          <label for="num">Q:</label>
          <select name="q" id="num">
              <option value="1">1</option>
              <option value="2">2</option>
              <option value="4">4</option>
              <option value="5">5</option>
          </select>
        </div>


      </div>
    </div>
    <div class="footbox">
      <p>Subtotal (<span class="totalItems">1</span> item): AED <span class="totalMoney">11.10</span></p>
      <button class="buyButton">process to buy</button>
    </div>
  </div>
</div> --}}

    <!-- cart -->
    <div class="cart-section mt-150 mb-150">
        <div class="container">
            <div class="cart-table-wrap">
                @if ($mess !== '')
                <p>{{$mess}}</p>
                @endif
                <table class="cart-table cart">
                    <thead class="cart-table-head">
                        <tr class="table-head-row">
                            <th class="product-remove"></th>
                            <th class="product-image">{{ __('string.cart1') }}</th>
                            <th class="product-name">{{ __('string.cart2') }}</th>
                            <th class="product-price">{{ __('string.cart3') }}</th>
                            <th class="product-quantity">{{ __('string.cart4') }}</th>
                            <th class="product-total">{{ __('string.cart5') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($usercart as $item)
                            <tr class="table-body-row">
                                <td class="product-remove"><a href="/deletecart/{{ $item->product->id }}"><i
                                            class="far fa-window-close"></i></a></td>
                                <td class="product-image"><img src="{{ asset($item->product->imgpath) }}" alt="imgpath">
                                </td>
                                <td class="product-name">{{ $item->product->name }}</td>
                                <td class="product-price">${{ $item->product->price }}</td>
                                <td class="product-quantity"><a class="minus"
                                        href="/deleteonecart/{{ $item->product->id }}">-</a> {{ $item->quantity }}
                                    <a class="plus" href="/addcart/{{ $item->product->id }}">+</a>
                                </td>
                                <td class="product-total">{{ $item->product->price * $item->quantity }}</td>
                            </tr>
                        @endforeach
                        <tr class="totaltr f">
                            <td class="totalftd" colspan="2"><strong>{{ __('string.cart6') }}: </strong></td>
                            <td class="totalltd" colspan="4">${{ $total }}</td>
                        </tr>
                        <tr class="totaltr">
                            <td class="totalftd" colspan="2"><strong>{{ __('string.cart7') }}: </strong></td>
                            <td class="totalltd" colspan="4">$15</td>
                        </tr>
                        <tr class="totaltr" >
                            <td class="totalftd" colspan="2"><strong>{{ __('string.cart5') }}: </strong></td>
                            <td class="totalltd" colspan="4">@if ($total == 0)
                                0
                                @else
                                ${{ $total + 15 }}
                                @endif
                                </td>
                        </tr>
                    </tbody>
                </table>
                <div class="cart-buttons">
                    <a href="/clearallcart" class="boxed-btn">{{__('string.cart8') }}</a>
                    <a href="/checkout" class="boxed-btn black">{{ __('string.cart9') }}</a>
                    @if (session('message'))
    <div class="alert alert-warning">
        {{ session('message') }}
    </div>
@endif
                </div>
            </div>

            {{-- <div class="total-section">
                <table class="total-table">
                    <thead class="total-table-head">
                        <tr class="table-total-row">
                            <th>Total</th>
                            <th>Price</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr class="total-data">
                            <td><strong>Subtotal: </strong></td>
                            <td>${{ $total }}</td>
                        </tr>
                        <tr class="total-data">
                            <td><strong>Shipping: </strong></td>
                            <td>$15</td>
                        </tr>
                        <tr class="total-data">
                            <td><strong>Total: </strong></td>
                            <td>@if ($total == 0)
                                0
                                @else
                                ${{ $total + 15 }}
                                @endif
                                </td>
                        </tr>
                    </tbody>
                </table>
                <div class="cart-buttons">
                    <a href="/clearallcart" class="boxed-btn">clear Cart</a>
                    <a href="/checkout" class="boxed-btn black">Check Out</a>
                </div>
            </div> --}}

            {{-- <div class="coupon-section">
                <h3>Apply Coupon</h3>
                <div class="coupon-form-wrap">
                    <form action="index.html">
                        <p class="acoupon"><input type="text" placeholder="Coupon"></p>
                        <p><input class="coupon" type="submit" value="Apply"></p>
                    </form>
                </div>
            </div> --}}
        </div>
    </div>
    <!-- end cart -->

    <p class="same1ProductSectionP" class="head">{{ __('string.prod6') }}</p>
    <div class="same1ProductSection">
        <div class="container">
            <div class="box-cont">
                @foreach ($productsecondcat as $item)
                    <div class="box">
                        <img src="{{ $item->imgpath }}" alt="imgpath">
                        <p>{{session()->get('locale') === 'en' ? $item->name : $item->namear }}</p>
                        <h2>{{ $item->price }}$</h2>
                        <a class="showbutton" href="/showproduct/{{$item->id}}">{{ __('string.showproduct4') }}</a>
                    </div>
                    @endforeach
                </div>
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
                        <a class="showbutton" href="/showproduct/{{$item->id}}">{{ __('string.showproduct4') }}</a>
                    </div>
                @endforeach
            </div>
        </div>

@endsection
