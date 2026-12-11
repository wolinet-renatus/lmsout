@extends('layouts.app')

@php
    $pageTitle = __('frontend.verify_certificate') ?? 'Verify Certificate';
@endphp

@section('content')
    <section class="py-4" style="background-color: #f8fafc; min-height: 65vh;">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-8">
                    <!-- Compact Header & Verifier Card (Zero Hero) -->
                    <div class="card border shadow-sm rounded-4 mb-4" style="border-color: #cbd5e1 !important;">
                        <div class="card-body p-4">
                            <div class="d-flex align-items-center gap-3 mb-3">
                                <div class="d-inline-flex align-items-center justify-content-center rounded-3 flex-shrink-0"
                                    style="width: 48px; height: 48px; background: rgba(1, 59, 166, 0.1); color: var(--theme, #013BA6);">
                                    <i class="fa-solid fa-certificate fa-lg"></i>
                                </div>
                                <div>
                                    <h1 class="h4 fw-bold mb-1 text-dark">{{ __('frontend.certificate_authenticity_verifier') ?? 'Certificate Authenticity Verifier' }}</h1>
                                    <p class="text-muted small mb-0">
                                        {{ __('frontend.verify_certificate_desc') ?? 'Enter the Certificate Number printed on the document to verify its official authenticity.' }}
                                    </p>
                                </div>
                            </div>

                            <form action="{{ route('verify-certificate') }}" method="GET">
                                <div class="input-group shadow-sm rounded-3 overflow-hidden border" style="border-color: #cbd5e1 !important;">
                                    <span class="input-group-text bg-white border-0 ps-3">
                                        <i class="fa-solid fa-shield-halved text-primary"></i>
                                    </span>
                                    <input type="text" name="certificate_number" class="form-control border-0 ps-2 py-2"
                                        placeholder="e.g. CERT-000012-A1B2C3 or OUT-CERT-2026-000012" value="{{ $code }}" required
                                        style="font-size: 14.5px;">
                                    <button class="btn btn-primary border-0 px-4 fw-semibold" type="submit" style="background: var(--theme, #013BA6);">
                                        <i class="fa-solid fa-magnifying-glass me-1"></i>
                                        {{ __('frontend.verify') ?? 'Verify' }}
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>

                    <!-- Verification Result Display -->
                    @if ($result)
                        @if ($result['is_valid'])
                            <div class="card border shadow-sm rounded-4 overflow-hidden mb-4" style="border-color: #10b981 !important;">
                                <div class="px-4 py-3 text-white d-flex align-items-center justify-content-between flex-wrap gap-2" style="background: linear-gradient(135deg, #10b981 0%, #059669 100%);">
                                    <div class="d-flex align-items-center gap-3">
                                        <div class="d-inline-flex align-items-center justify-content-center bg-white rounded-circle flex-shrink-0"
                                            style="width: 42px; height: 42px; color: #10b981;">
                                            <i class="fa-solid fa-circle-check fa-lg"></i>
                                        </div>
                                        <div>
                                            <h2 class="h5 text-white fw-bold mb-0">{{ __('frontend.authentic_certificate') ?? 'Authentic & Verified Certificate' }}</h2>
                                            <small class="text-white-50"><i class="fa-solid fa-lock me-1"></i> {{ __('frontend.verified_by_system') ?? 'Issued & verified by our official portal.' }}</small>
                                        </div>
                                    </div>
                                    <span class="badge bg-white text-success fw-bold px-3 py-2 rounded-pill">VALID</span>
                                </div>

                                <div class="card-body p-4 bg-white">
                                    <div class="row g-3">
                                        <div class="col-sm-6">
                                            <div class="p-3 rounded-3 bg-light border">
                                                <small class="text-muted text-uppercase fw-semibold d-block mb-1" style="font-size: 10.5px;">
                                                    {{ __('frontend.certificate_number') ?? 'Certificate Number' }}
                                                </small>
                                                <span class="fw-bold text-dark font-monospace" style="font-size: 14px;">{{ $result['certificate_number'] }}</span>
                                            </div>
                                        </div>
                                        <div class="col-sm-6">
                                            <div class="p-3 rounded-3 bg-light border">
                                                <small class="text-muted text-uppercase fw-semibold d-block mb-1" style="font-size: 10.5px;">
                                                    {{ __('frontend.completion_date') ?? 'Completion Date' }}
                                                </small>
                                                <span class="fw-bold text-dark" style="font-size: 14px;">{{ $result['completion_date'] }}</span>
                                            </div>
                                        </div>
                                        <div class="col-sm-6">
                                            <div class="p-3 rounded-3 bg-light border">
                                                <small class="text-muted text-uppercase fw-semibold d-block mb-1" style="font-size: 10.5px;">
                                                    {{ __('frontend.student_name') ?? 'Issued To (Student)' }}
                                                </small>
                                                <span class="fw-bold text-dark" style="font-size: 15px;">{{ $result['student_name'] }}</span>
                                            </div>
                                        </div>
                                        <div class="col-sm-6">
                                            <div class="p-3 rounded-3 bg-light border">
                                                <small class="text-muted text-uppercase fw-semibold d-block mb-1" style="font-size: 10.5px;">
                                                    {{ __('frontend.instructor_name') ?? 'Course Instructor' }}
                                                </small>
                                                <span class="fw-bold text-dark" style="font-size: 14px;">{{ $result['instructor_name'] }}</span>
                                            </div>
                                        </div>
                                        <div class="col-12">
                                            <div class="p-3 rounded-3 bg-light border">
                                                <small class="text-muted text-uppercase fw-semibold d-block mb-1" style="font-size: 10.5px;">
                                                    {{ __('frontend.course_title') ?? 'Course Name' }}
                                                </small>
                                                <span class="fw-bold text-dark" style="font-size: 15px;">{{ $result['course_title'] }}</span>
                                            </div>
                                        </div>
                                        @if (!empty($result['branch_name']) || !empty($result['delivery_mode']))
                                            <div class="col-sm-6">
                                                <div class="p-3 rounded-3 bg-light border">
                                                    <small class="text-muted text-uppercase fw-semibold d-block mb-1" style="font-size: 10.5px;">Centre / Campus</small>
                                                    <span class="fw-bold text-dark" style="font-size: 14px;">{{ $result['branch_name'] ?? 'Regional Campus' }}</span>
                                                </div>
                                            </div>
                                            <div class="col-sm-6">
                                                <div class="p-3 rounded-3 bg-light border">
                                                    <small class="text-muted text-uppercase fw-semibold d-block mb-1" style="font-size: 10.5px;">Delivery Mode</small>
                                                    <span class="fw-bold text-dark" style="font-size: 14px;">{{ ucwords(str_replace('_', ' ', $result['delivery_mode'] ?? 'online')) }}</span>
                                                </div>
                                            </div>
                                        @endif
                                    </div>

                                    <div class="mt-3 pt-3 border-top">
                                        <small class="text-muted d-block mb-1">{{ __('frontend.verification_url') ?? 'Direct Verification URL' }}</small>
                                        <div class="input-group input-group-sm">
                                            <input type="text" class="form-control font-monospace" id="certUrlInput" value="{{ $result['verification_url'] }}" readonly>
                                            <button class="btn btn-outline-primary" type="button" onclick="navigator.clipboard.writeText(document.getElementById('certUrlInput').value); if(window.ToastMagic){ToastMagic.success('Verification link copied!');}">
                                                <i class="fa-regular fa-copy me-1"></i> Copy Link
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @else
                            <div class="card border shadow-sm rounded-4 overflow-hidden mb-4" style="border-color: #ef4444 !important;">
                                <div class="px-4 py-3 text-white d-flex align-items-center gap-3" style="background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%);">
                                    <div class="d-inline-flex align-items-center justify-content-center bg-white rounded-circle flex-shrink-0"
                                        style="width: 42px; height: 42px; color: #ef4444;">
                                        <i class="fa-solid fa-triangle-exclamation fa-lg"></i>
                                    </div>
                                    <div>
                                        <h2 class="h5 text-white fw-bold mb-0">{{ __('frontend.unverified_certificate') ?? 'Unverified / Invalid Certificate Code' }}</h2>
                                        <small class="text-white-50">{{ $result['message'] }}</small>
                                    </div>
                                </div>
                                <div class="card-body p-4 bg-white d-flex flex-wrap align-items-center justify-content-between gap-3">
                                    <p class="text-muted small mb-0">
                                        {{ __('frontend.unverified_certificate_help') ?? 'Please double-check the Certificate Number printed on the document for any typos.' }}
                                    </p>
                                    <a href="{{ route('contact') }}" class="btn btn-outline-danger btn-sm">
                                        <i class="fa-solid fa-headset me-1"></i> {{ __('frontend.contact_support') ?? 'Contact Support' }}
                                    </a>
                                </div>
                            </div>
                        @endif
                    @endif
                </div>
            </div>
        </div>
    </section>
@endsection
