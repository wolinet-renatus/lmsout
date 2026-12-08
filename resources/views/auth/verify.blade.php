@extends('layouts.app')

@section('content')
<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-7 col-lg-6">
            <div class="card border-0 shadow-sm rounded-4">
                <div class="card-body p-4 p-md-5 text-center">
                    <div class="mb-3 text-primary">
                        <i class="fa-solid fa-envelope-circle-check fa-3x"></i>
                    </div>
                    <h2 class="h4 fw-bold mb-2">Verify Your Email Address</h2>
                    <p class="text-muted small mb-4">
                        Before proceeding, please check your email inbox for a verification link.
                        If you did not receive the email, request another one below.
                    </p>

                    @if (session('resent'))
                        <div class="alert alert-success small" role="alert">
                            A fresh verification link has been sent to your email address.
                        </div>
                    @endif

                    <form method="POST" action="{{ route('verification.resend') }}" class="d-inline">
                        @csrf
                        <button type="submit" class="btn btn-primary fw-semibold px-4">
                            <i class="fa-solid fa-paper-plane me-1"></i> Resend Verification Email
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
