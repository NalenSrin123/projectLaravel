@extends('frontend.layout')
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/js/bootstrap.bundle.min.js" integrity="sha384-MrcW6ZMFYlzcLA8Nl+NtUVF0sA7MsXsP1UyJoMp4YLEuNSfAP+JcXn/tWtIaxVXM" crossorigin="anonymous"></script>
@section('title')
NL SHOPPING
@endsection
<style>
    @media (min-width: 1025px) {
.h-custom {
height: 100vh !important;
}
}

.number-input input[type="number"] {
-webkit-appearance: textfield;
-moz-appearance: textfield;
appearance: textfield;
}

.number-input input[type=number]::-webkit-inner-spin-button,
.number-input input[type=number]::-webkit-outer-spin-button {
-webkit-appearance: none;
}

.number-input button {
-webkit-appearance: none;
background-color: transparent;
border: none;
align-items: center;
justify-content: center;
cursor: pointer;
margin: 0;
position: relative;
}

.number-input button:before,
.number-input button:after {
display: inline-block;
position: absolute;
content: '';
height: 2px;
transform: translate(-50%, -50%);
}

.number-input button.plus:after {
transform: translate(-50%, -50%) rotate(90deg);
}

.number-input input[type=number] {
text-align: center;
}

.number-input.number-input {
border: 1px solid #ced4da;
width: 10rem;
border-radius: .25rem;
}

.number-input.number-input button {
width: 2.6rem;
height: .7rem;
}

.number-input.number-input button.minus {
padding-left: 10px;
}

.number-input.number-input button:before,
.number-input.number-input button:after {
width: .7rem;
background-color: #495057;
}

.number-input.number-input input[type=number] {
max-width: 4rem;
padding: .5rem;
border: 1px solid #ced4da;
border-width: 0 1px;
font-size: 1rem;
height: 2rem;
color: #495057;
}

@media not all and (min-resolution:.001dpcm) {
@supports (-webkit-appearance: none) and (stroke-color:transparent) {

.number-input.def-number-input.safari_only button:before,
.number-input.def-number-input.safari_only button:after {
margin-top: -.3rem;
}
}
}

.shopping-cart .def-number-input.number-input {
border: none;
}

.shopping-cart .def-number-input.number-input input[type=number] {
max-width: 2rem;
border: none;
}

.shopping-cart .def-number-input.number-input input[type=number].black-text,
.shopping-cart .def-number-input.number-input input.btn.btn-link[type=number],
.shopping-cart .def-number-input.number-input input.md-toast-close-button[type=number]:hover,
.shopping-cart .def-number-input.number-input input.md-toast-close-button[type=number]:focus {
color: #212529 !important;
}

.shopping-cart .def-number-input.number-input button {
width: 1rem;
}

.shopping-cart .def-number-input.number-input button:before,
.shopping-cart .def-number-input.number-input button:after {
width: .5rem;
}

.shopping-cart .def-number-input.number-input button.minus:before,
.shopping-cart .def-number-input.number-input button.minus:after {
background-color: #9e9e9e;
}

.shopping-cart .def-number-input.number-input button.plus:before,
.shopping-cart .def-number-input.number-input button.plus:after {
background-color: #4285f4;
}
</style>



@section('content')
<div class="h-100 h-custom" style="background-color: #eee;">

    <div class="container h-100 py-5">
        @if (Session::has('message'))
        <p class="text-center" style="font-size: 25px;color: #65ff18"><b>{{ Session::get('message') }}</b></p>
        @endif
      <div class="row d-flex justify-content-center align-items-center h-100">
        <div class="col">
          <div class="card shopping-cart" style="border-radius: 15px;">
            <div class="card-body text-black">

              <div class="row">
                <div class="col-lg-6 px-5 py-4">

                  <h3 class="mb-5 pt-2 text-center fw-bold text-uppercase">Your products</h3>

                  <div class="d-flex flex-column flex-sm-row align-items-sm-center mb-5 gap-3">
                    <div class="flex-shrink-0">
                      @if (filled($product->thumbnail))
                        <img src="{{ asset('images/' . $product->thumbnail) }}"
                          class="img-fluid" style="width: 150px;" alt="{{ $product->proName }}">
                      @endif
                    </div>
                    <div class="flex-grow-1 ms-3">
                      <a href="#!" class="float-end text-black"><i class="fas fa-times"></i></a>
                      <h5 class="text-primary">{{$product->proName}}</h5>
                      <h6 style="color: #9e9e9e;">Color:{{$product->color}}</h6>
                      <p class="fw-bold mb-0 me-5 pe-3">Reqular Price : $ {{$product->regular_price}}</p>
                      <div class="d-flex flex-wrap align-items-center gap-2">

                        <p class="fw-bold mb-0 me-5 pe-3">Sale Price : $ {{$product->sale_price}}</p>
                        <p class="mb-0">Choose quantity in the payment section.</p>
                      </div>
                    </div>
                  </div>




                  <hr class="mb-4" style="height: 2px; background-color: #1266f1; opacity: 1;">

                  <div class="d-flex justify-content-between px-x">
                    <p class="fw-bold">Discount:</p>
                    <p class="fw-bold">$ {{$discountAmount}}</p>
                  </div>
                  <div class="d-flex justify-content-between p-2 mb-2" style="background-color: #e1f5fe;">
                    <h5 class="fw-bold mb-0">Unit price:</h5>
                    <h5 class="fw-bold mb-0">$ {{$product->sale_price}}</h5>
                  </div>

                </div>
                <div class="col-lg-6 px-5 py-4" style="display:flex; flex-direction: column">

                  <h3 class="mb-5 pt-2 text-center fw-bold text-uppercase">Payment</h3>

                  <form action="{{route('buy-product-submit',$product->id)}}" class="mb-5" method="post">
                    @csrf
                    <p class="text-center">Pay with NL Bank sandbox virtual money.</p>
                    @if ($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
                    <label for="quantity" class="form-label">Quantity</label>
                    <input id="quantity" class="form-control" name="quantity" type="number" min="1" max="100" value="{{ old('quantity', $quantity) }}" required>

                    <button type="submit" class="btn btn-primary btn-lg d-block mx-auto mt-5">Continue to sandbox payment</button>
                    <button type="submit" formaction="{{ route('cart.add', $product->id) }}" class="btn btn-outline-primary d-block mx-auto mt-3">Add to cart</button>

                    <h5 class="fw-bold mt-4 text-center">
                      <a href="{{route('product',$product->id)}}"><i class="fas fa-angle-left me-2 "></i>Back to shopping</a>
                    </h5>

                  </form>

                </div>
              </div>

            </div>
          </div>
        </div>
      </div>
    </div>
</div>
<script>
    function changeQuantity(btn, delta) {
        var input = btn.parentNode.querySelector('input[type=number]');
        var newValue = parseInt(input.value) + delta;
        // Ensure quantity is at least 1
        newValue = Math.max(newValue, 1);
        input.value = newValue;
    }
</script>

@endsection
