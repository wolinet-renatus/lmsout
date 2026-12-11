@extends('layouts.app')

@section('title', ($title ?? 'Page Not Found') . ' — ' . site_name())

@section('content')
    <section class="py-5" style="background-color: #f8fafc; min-height: 62vh;">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-6 col-md-8">
                    <div class="card border shadow-sm rounded-4 overflow-hidden" style="border-color: #cbd5e1 !important;">
                        <div class="card-body p-4 p-md-5 text-center">
                            <div class="d-inline-flex align-items-center justify-content-center rounded-circle mb-3"
                                style="width: 64px; height: 64px; background: #eff6ff; color: #013BA6;">
                                <i class="fa-solid fa-compass fa-2x"></i>
                            </div>
                            <div class="mb-2">
                                <span class="badge bg-primary-subtle text-primary rounded-pill px-3 py-1 fw-semibold">404 &bull; Page Not Found</span>
                            </div>
                            <h1 class="h4 fw-bold text-dark mb-2">We couldn&rsquo;t find that page</h1>
                            <p class="text-muted small mb-4">
                                The link you followed may be outdated, moved, or no longer available. Use the buttons below to continue exploring {{ site_name() }}.
                            </p>

                            <div class="d-flex flex-wrap justify-content-center gap-2">
                                <a href="{{ route('home') }}" class="btn btn-primary px-4 fw-semibold" style="background: var(--theme, #013BA6); border-color: var(--theme, #013BA6); border-radius: 10px;">
                                    <i class="fa-solid fa-house me-1"></i> Go to Homepage
                                </a>
                                <a href="{{ route('courses') }}" class="btn btn-outline-primary px-4 fw-semibold" style="border-radius: 10px;">
                                    <i class="fa-solid fa-book-open me-1"></i> Browse Courses
                                </a>
                                <button type="button" onclick="history.back()" class="btn btn-outline-secondary px-3 fw-semibold" style="border-radius: 10px;">
                                    <i class="fa-solid fa-arrow-left me-1"></i> Back
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection
