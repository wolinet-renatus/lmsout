@extends('layouts.app')

@section('title', 'Access Restricted — ' . site_name())

@section('content')
    <section class="py-5" style="background-color: #f8fafc; min-height: 62vh;">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-6 col-md-8">
                    <div class="card border shadow-sm rounded-4 overflow-hidden" style="border-color: #cbd5e1 !important;">
                        <div class="card-body p-4 p-md-5 text-center">
                            <div class="d-inline-flex align-items-center justify-content-center rounded-circle mb-3"
                                style="width: 64px; height: 64px; background: #fef2f2; color: #dc2626;">
                                <i class="fa-solid fa-shield-halved fa-2x"></i>
                            </div>
                            <span class="badge bg-danger-subtle text-danger rounded-pill px-3 py-1 mb-2 fw-semibold">403 &bull; Access Restricted</span>
                            <h1 class="h4 fw-bold text-dark mb-2">You don&rsquo;t have permission to view this page</h1>
                            <p class="text-muted small mb-4">
                                @php
                                    $msg = isset($exception) && $exception->getMessage() ? $exception->getMessage() : '';
                                @endphp
                                @if($msg && $msg !== 'Unauthorized access')
                                    {{ $msg }}
                                @elseif(auth()->check())
                                    Your current account (<strong>{{ auth()->user()->name }}</strong> &mdash; {{ ucfirst(str_replace(['_', '-'], ' ', auth()->user()->role)) }}) cannot access this section. If you are testing a student course or another portal, please switch to the appropriate account.
                                @else
                                    Please sign in with an authorized account or enroll in the course/module to access this resource.
                                @endif
                            </p>

                            <div class="d-flex flex-wrap justify-content-center gap-2">
                                @if(auth()->check())
                                    @php
                                        $dashRoute = match(auth()->user()->role) {
                                            'admin' => route('admin.dashboard'),
                                            'instructor' => route('instructor.dashboard'),
                                            default => route('student.dashboard'),
                                        };
                                    @endphp
                                    <a href="{{ $dashRoute }}" class="btn btn-primary px-4" style="background: var(--theme, #013BA6); border-color: var(--theme, #013BA6);">
                                        <i class="fa-solid fa-gauge-high me-1"></i> Go to My Dashboard
                                    </a>
                                @else
                                    <a href="{{ route('login') }}" class="btn btn-primary px-4" style="background: var(--theme, #013BA6); border-color: var(--theme, #013BA6);">
                                        <i class="fa-solid fa-right-to-bracket me-1"></i> Sign In
                                    </a>
                                @endif
                                <a href="{{ route('courses') }}" class="btn btn-outline-secondary px-4">
                                    <i class="fa-solid fa-book-open me-1"></i> Browse Courses
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection
