@extends('Backend.master-login-register')
@section('title')
    Login
@endsection
{{-- <style>
    .container-fluid{
        height: 100vh;
        background-image: url('backgorund.jpg');
        background-size: cover;
        background-position: center;
        display: flex;
        align-items: center;
        justify-content: center;
    }
</style> --}}
@section('content')

<div class="container-fluid">
    <div class="container-xxl">
        <div class="authentication-wrapper authentication-basic container-p-y">
          <div class="authentication-inner">
            <!-- Register -->
            <div class="card">
              <div class="card-body">
                <!-- Logo -->

                @if (Session::has('message'))
                    <p class="text-danger text-center">{{ Session::get('message') }}</p>
                @endif

                <form id="formAuthentication" class="mb-3" action="{{route('signin-submit')}}" method="POST">
                  @csrf
                  <div class="mb-3">
                    <label for="email" class="form-label">Email or Username</label>
                    <input
                      type="text"
                      class="form-control"
                      id="email"
                      name="name_email"
                      value="{{ old('name_email') }}"
                      placeholder="Enter your email or username"
                      autofocus
                    />
                  </div>
                  <div class="mb-3 form-password-toggle">
                    <div class="d-flex justify-content-between">
                      <label class="form-label" for="password">Password</label>
                    </div>
                    <div class="input-group input-group-merge">
                      <input
                        type="password"
                        id="password"
                        class="form-control"
                        name="password"
                        placeholder="&#xb7;&#xb7;&#xb7;&#xb7;&#xb7;&#xb7;&#xb7;&#xb7;&#xb7;&#xb7;&#xb7;&#xb7;"
                        aria-describedby="password"
                      />
                      <span class="input-group-text cursor-pointer"><i class="bx bx-hide"></i></span>
                    </div>
                  </div>
                  <div class="mb-3">
                    <div class="form-check">
                      <input class="form-check-input" type="checkbox" id="remember-me" name="remember" value="true" />
                      <label class="form-check-label" for="remember-me"> Remember Me </label>
                    </div>
                  </div>
                  <div class="mb-3">
                    @if (Session::has('status'))
                      <small class="text-danger">Invalid Username or Password</small>
                    @endif
                  </div>
                  <div class="mb-3">
                    <button class="btn btn-primary d-grid w-100" type="submit">Sign in</button>
                  </div>
                </form>

                <p class="text-center">
                  <span>New on our platform?</span>
                  <a href="{{route('signup')}}">
                    <span>Create an account</span>
                  </a>
                </p>
              </div>
            </div>
            <!-- /Register -->
          </div>
        </div>
    </div>
</div>

@endsection
