@extends('adminlte::auth.auth-page', ['authType' => 'login'])

@section('title', 'Sign In')

@section('auth_header')
    <div class="text-center">
        <div class="h5 mb-1">Welcome back</div>
        <div class="small text-muted">Sign in to continue to SarielERP</div>
    </div>
@stop

@section('auth_body')
    @if(session('status'))
        <x-adminlte-alert theme="success" dismissable>
            {{ session('status') }}
        </x-adminlte-alert>
    @endif

    <form action="{{ route('login') }}" method="POST">
        @csrf

        <div class="input-group mb-3">
            <input type="email" name="email" class="form-control @error('email') is-invalid @enderror"
                   value="{{ old('email') }}" placeholder="Email address" autofocus required>
            <div class="input-group-append">
                <div class="input-group-text"><span class="fas fa-envelope"></span></div>
            </div>
            @error('email')
                <span class="invalid-feedback" role="alert"><strong>{{ $message }}</strong></span>
            @enderror
        </div>

        <div class="input-group mb-3">
            <input type="password" name="password" class="form-control @error('password') is-invalid @enderror"
                   placeholder="Password" required>
            <div class="input-group-append">
                <div class="input-group-text"><span class="fas fa-lock"></span></div>
            </div>
            @error('password')
                <span class="invalid-feedback" role="alert"><strong>{{ $message }}</strong></span>
            @enderror
        </div>

        <div class="row align-items-center">
            <div class="col-7">
                <div class="icheck-primary">
                    <input type="checkbox" name="remember" id="remember" {{ old('remember') ? 'checked' : '' }}>
                    <label for="remember">Remember me</label>
                </div>
                <a href="{{ route('password.request') }}" class="small">Forgot password?</a>
            </div>
            <div class="col-5">
                <button type="submit" class="btn btn-primary btn-block">
                    <i class="fas fa-sign-in-alt mr-1"></i> Sign In
                </button>
            </div>
        </div>
    </form>

@stop

@section('auth_footer')
    <div class="sariel-login-footer text-center">
        <strong>Version 1.0</strong>
        <span>Built with love by Erick Boniventure</span>
        <span>0766661506</span>
        <a href="https://eboniventure.site" target="_blank" rel="noopener">eboniventure.site</a>
        <a href="mailto:erickboniventure3@gmail.com">erickboniventure3@gmail.com</a>
    </div>
@stop

@push('css')
    <style>
        .login-page {
            background: #eef3f8;
            min-height: 100vh;
        }

        .login-box {
            width: 420px;
            max-width: calc(100% - 2rem);
        }

        .login-box .card {
            border: 0;
            border-radius: 10px;
            box-shadow: 0 18px 45px rgba(9, 36, 63, .12);
            overflow: hidden;
        }

        .login-box .card-header {
            background: #fff;
            border-bottom: 1px solid #e8edf4;
            padding: 1rem 1.25rem;
        }

        .login-box .card-body {
            padding: 1.35rem;
        }

        .login-box .card-footer {
            background: #f8fafc;
            border-top: 1px solid #e8edf4;
            padding: .9rem 1.25rem;
        }

        .login-logo a {
            display: block;
            font-size: 0;
            color: #1f2d3d;
            font-weight: 700;
        }

        .login-logo img.sariel-auth-logo {
            display: block;
            height: auto;
            max-width: min(280px, 84vw);
            margin: 0 auto .75rem;
        }

        .btn {
            border-radius: 6px;
        }

        .form-control,
        .input-group-text {
            border-radius: 6px;
        }

        .sariel-login-footer {
            color: #53627a;
            display: flex;
            flex-direction: column;
            gap: .2rem;
            font-size: .8rem;
            line-height: 1.35;
        }

        .sariel-login-footer a {
            color: #0d6efd;
            font-weight: 600;
        }
    </style>
@endpush
