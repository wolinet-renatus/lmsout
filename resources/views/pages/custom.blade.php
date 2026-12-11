@extends('layouts.app')

@section('content')
    <section class="py-4" style="background-color: #f8fafc; min-height: 65vh;">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-9">
                    <div class="card border shadow-sm rounded-4 overflow-hidden" style="border-color: #cbd5e1 !important;">
                        <div class="card-header bg-white border-bottom px-4 py-3">
                            <nav aria-label="breadcrumb" class="mb-1">
                                <ol class="breadcrumb mb-0 small">
                                    <li class="breadcrumb-item"><a href="{{ route('home') }}" class="text-decoration-none">Home</a></li>
                                    <li class="breadcrumb-item active text-muted" aria-current="page">{{ $page->title }}</li>
                                </ol>
                            </nav>
                            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                                <h1 class="h4 fw-bold text-dark mb-0">{{ $page->title }}</h1>
                                @if ($page->updated_at)
                                    <span class="badge bg-light text-muted border fw-normal">
                                        Updated {{ $page->updated_at->format('M d, Y') }}
                                    </span>
                                @endif
                            </div>
                            @if ($page->description)
                                <p class="text-muted small mb-0 mt-1">{{ $page->description }}</p>
                            @endif
                        </div>

                        <div class="card-body p-4 bg-white sclms-legal-body" style="font-size: 14.5px; line-height: 1.7; color: #334155;">
                            {!! $page->content !!}
                        </div>

                        <div class="card-footer bg-light border-top px-4 py-3 d-flex flex-wrap align-items-center justify-content-between gap-2 small">
                            <span class="text-muted">{{ site_name() }} &bull; The Open University of Tanzania (OUT)</span>
                            <div class="d-flex align-items-center gap-3">
                                <a href="{{ route('courses') }}" class="text-decoration-none fw-semibold">Browse Courses</a>
                                <a href="{{ route('contact') }}" class="text-decoration-none fw-semibold">Contact Support</a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection

@push('styles')
<style>
    .sclms-legal-body h2,
    .sclms-legal-body h3,
    .sclms-legal-body h4 {
        color: #0f172a;
        font-weight: 700;
        margin-top: 1.25rem;
        margin-bottom: 0.5rem;
    }
    .sclms-legal-body h2 { font-size: 1.15rem; }
    .sclms-legal-body h3 { font-size: 1.05rem; }
    .sclms-legal-body ul,
    .sclms-legal-body ol {
        padding-left: 1.25rem;
        margin-bottom: 0.9rem;
    }
    .sclms-legal-body p:last-child {
        margin-bottom: 0;
    }
</style>
@endpush

@push('meta')
    @if (!empty($seoMeta['title']))
        <title>{{ $seoMeta['title'] }}</title>
    @endif
    @if (!empty($seoMeta['description']))
        <meta name="description" content="{{ $seoMeta['description'] }}">
    @endif
@endpush
