<html>

<head>
    <link rel="stylesheet" href="{{ asset('assets/css/main.css') }}">
    <link rel="stylesheet" href="{{ asset('../css/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('../css/all.min.css') }}">
    <link rel="stylesheet" href="{{ asset('../css/checkout.css') }}">

</head>

<body>


    <div class="checkout-section mt-150 mb-150">
        <div class="container">
            <div class="row" style="{{session()->get('locale') === 'en' ? '' : 'direction:rtl;'}}">
                <div class="col-lg-8">
                    <div class="checkout-accordion-wrap">
                        <div class="accordion" id="accordionExample">
                            <div class="card single-accordion">
                                <div class="card-header" id="headingOne">
                                    <h5 class="mb-0">
                                        <button class="btn btn-link" type="button" data-toggle="collapse"
                                            data-target="#collapseOne" aria-expanded="true" aria-controls="collapseOne">
                                            {{ __('string.mainout1') }}
                                        </button>
                                    </h5>
                                </div>

                                <div id="collapseOne" class="collapse show" aria-labelledby="headingOne"
                                    data-parent="#accordionExample">
                                    <div class="card-body">
                                        <div class="billing-address-form">
                                            <form id="storeorder" action="/storeorder" method="POST">
                                                @csrf
                                                <p style="margin: 20px 0 0 0!important;"><input required type="text" name="name" placeholder="{{ __('string.address1') }}" value={{old('name')}}></p>
                                                <span class="text-danger">
                                                    @error('name')
                                                        {{ $message }}
                                                    @enderror
                                                </span>
                                                <p style="margin: 20px 0 0 0!important;"><input required type="email" name="email" placeholder="{{ __('string.address2') }}" value={{old('email')}}></p>
                                                <span class="text-danger">
                                                    @error('email')
                                                        {{ $message }}
                                                    @enderror
                                                </span>
                                                <p style="margin: 20px 0 0 0!important;"><input required type="text" name="address" placeholder="{{ __('string.address3') }}" value={{old('address')}}></p>
                                                <span class="text-danger">
                                                    @error('address')
                                                        {{ $message }}
                                                    @enderror
                                                </span>
                                                <p style="margin: 20px 0 0 0!important;"><input required type="tel" name="phone" placeholder="{{ __('string.address4') }}" style="{{session()->get('locale') === 'en' ? '' : 'direction:rtl;'}}" value={{old('phone')}} ></p>
                                                <span class="text-danger">
                                                    @error('phone')
                                                        {{ $message }}
                                                    @enderror
                                                </span>
                                                <p style="margin: 20px 0 0 0!important;">
                                                    <textarea name="note" id="bill" cols="30" rows="10" placeholder="{{ __('string.address5') }}" >{{old('note')}}</textarea>
                                                </p>
                                                <span class="text-danger">
                                                    @error('note')
                                                        {{ $message }}
                                                    @enderror
                                                </span>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="card single-accordion">
                                <div class="card-header" id="headingTwo">
                                    <h5 class="mb-0">
                                        <button class="btn btn-link collapsed" type="button" data-toggle="collapse"
                                            data-target="#collapseTwo" aria-expanded="false"
                                            aria-controls="collapseTwo">
                                            {{ __('string.mainout2') }}
                                        </button>
                                    </h5>
                                </div>
                                <div id="collapseTwo" class="collapse" aria-labelledby="headingTwo"
                                    data-parent="#accordionExample">
                                    <div class="card-body">
                                        <div class="shipping-address-form">
                                            <div class="cart-table-wrap">
                                                <table class="cart-table checkout-table">
                                                    <thead class="cart-table-head">
                                                        <tr class="table-head-row">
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

                                                                <td class="product-image"><img
                                                                        src="{{ asset($item->product->imgpath) }}"
                                                                        alt="imgpath">
                                                                </td>
                                                                <td class="product-name">{{ $item->product->name }}
                                                                </td>
                                                                <td class="product-price">${{ $item->product->price }}
                                                                </td>
                                                                <td class="product-quantity">
                                                                    {{ $item->quantity }}
                                                                </td>
                                                                <td class="product-total">
                                                                    ${{ $item->product->price * $item->quantity }}</td>
                                                            </tr>
                                                        @endforeach
                                                    </tbody>
                                                </table>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="card single-accordion">
                                <div class="card-header" id="headingThree">
                                    <h5 class="mb-0">
                                        <button class="btn btn-link collapsed" type="button" data-toggle="collapse"
                                            data-target="#collapseThree" aria-expanded="false"
                                            aria-controls="collapseThree">
                                            {{ __('string.mainout3') }}
                                        </button>
                                    </h5>
                                </div>
                                <div id="collapseThree" class="collapse" aria-labelledby="headingThree"
                                    data-parent="#accordionExample">
                                    <div class="card-body" id="card-body">
                                        <div class="card-details">
                                            <div class="check">
                                                <input class="cashinput" checked id="cash" name="option"
                                                    value="cash" type="radio" onclick="toggleForm()">
                                                <label class="cashlabel" for="cash">{{ __('string.pay1') }}</label>
                                            </div>
                                            <div class="check">
                                                <input class="cardinput" id="option1" name="option"
                                                    value="card" type="radio" onclick="toggleForm()">
                                                <label class="cardlabel" for="radioform2">{{ __('string.pay2') }}</label>
                                                <form class="form2 visaform show" action="" id="myForm"
                                                    style="display: none;">
                                                    <label for="cardNumber">{{ __('string.pay21') }}:</label>
                                                    <input type="text" id="cardNumber" name="cardNumber"
                                                        maxlength="16" placeholder="{{ __('string.pay211') }}" required>

                                                    <label for="expirationDate">{{ __('string.pay22') }}:</label>
                                                    <input type="text" id="expirationDate" name="expirationDate"
                                                        maxlength="5" placeholder="{{ __('string.pay221') }}" required>

                                                    <label for="cvv">{{ __('string.pay23') }}:</label>
                                                    <input type="text" id="cvv" name="cvv"
                                                        maxlength="3" placeholder="{{ __('string.pay231') }}" required>
                                                </form>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col">
                    <div class="order-details-wrap">
                        <table class="order-details">
                            <thead>
                                <tr>
                                    <th>{{ __('string.adout1') }}</th>
                                    <th>{{ __('string.cart3') }}</th>
                                </tr>
                            </thead>
                            <tbody class="checkout-details">
                                <tr>
                                    <td>{{ __('string.cart6') }}</td>
                                    <td>${{ $total }}</td>
                                </tr>
                                <tr>
                                    <td>{{ __('string.cart7') }}</td>
                                    <td>$15</td>
                                </tr>
                                <tr>
                                    <td>{{ __('string.cart5') }}</td>
                                    <td>${{ $total + 15 }}</td>
                                </tr>
                            </tbody>
                        </table>
                        <a class="boxed-btn" onClick="event.preventDefault(); document.getElementById('storeorder').submit();">{{ __('string.adout2') }}</a>
                    </div>
                </div>
            </div>
        </div>
    </div>




    <script>
        function toggleForm() {
            var form = document.getElementById("myForm");
            var radio1 = document.getElementById("option1");

            if (radio1.checked) {
                form.style.display = 'block';
            } else {
                form.style.display = 'none';
            }
        }
    </script>
</body>
<!-- jquery -->
<script src="assets/js/jquery-1.11.3.min.js"></script>
<!-- bootstrap -->
<script src="assets/bootstrap/js/bootstrap.min.js"></script>
<!-- count down -->
<script src="assets/js/jquery.countdown.js"></script>
<!-- isotope -->
<script src="assets/js/jquery.isotope-3.0.6.min.js"></script>
<!-- waypoints -->
<script src="assets/js/waypoints.js"></script>
<!-- owl carousel -->
<script src="assets/js/owl.carousel.min.js"></script>
<!-- magnific popup -->
<script src="assets/js/jquery.magnific-popup.min.js"></script>
<!-- mean menu -->
<script src="assets/js/jquery.meanmenu.min.js"></script>
<!-- sticker js -->
<script src="assets/js/sticker.js"></script>
<!-- main js -->
<script src="assets/js/main.js"></script>

<style>
    .text-danger {
        font-size: 12px;
    }
</style>
</html>
