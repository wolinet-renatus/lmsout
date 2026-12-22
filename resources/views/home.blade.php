@php use Illuminate\Support\Str; @endphp
@extends('layouts.app')

@push('styles')
<style>
    /* ==========================================================================
       Stakeholder 8-Section Homepage Layout (OUT / Unified Short Course LMS)
       ========================================================================== */
    .lmsout-home {
        font-family: 'Plus Jakarta Sans', 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
        color: #0f172a;
        background-color: #ffffff;
    }
    .lmsout-container {
        width: 100%;
        max-width: 100%;
        margin: 0 auto;
        padding-left: clamp(20px, 3vw, 48px);
        padding-right: clamp(20px, 3vw, 48px);
    }

    /* 1. Light 2-Column Split Hero (Ultra-Compact Above the Fold) */
    .lmsout-split-hero {
        background: linear-gradient(180deg, #f8fafc 0%, #ffffff 100%);
        padding: 14px 0 16px;
        border-bottom: 1px solid #f1f5f9;
    }
    .lmsout-split-hero__eyebrow {
        display: inline-block;
        font-size: 10.5px;
        font-weight: 800;
        letter-spacing: 0.08em;
        text-transform: uppercase;
        color: var(--theme-2, #0284c7);
        margin-bottom: 6px;
    }
    .lmsout-split-hero__title {
        font-size: clamp(22px, 2.3vw, 31px);
        font-weight: 800;
        line-height: 1.15;
        letter-spacing: -0.025em;
        color: #0f172a;
        margin: 0 0 8px;
    }
    .lmsout-split-hero__title span {
        color: var(--theme, #013ba6);
    }
    .lmsout-split-hero__desc {
        font-size: 13.5px;
        line-height: 1.5;
        color: #475569;
        max-width: 540px;
        margin: 0 0 14px;
    }
    .lmsout-split-hero__actions {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 10px;
    }
    .lmsout-btn-primary {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        background: var(--theme, #013ba6);
        color: #ffffff !important;
        font-size: 12.5px;
        font-weight: 700;
        padding: 9px 18px;
        border-radius: 9px;
        text-decoration: none;
        box-shadow: 0 4px 12px rgba(1, 59, 166, 0.2);
        transition: transform 0.15s ease, filter 0.15s ease;
    }
    .lmsout-btn-primary:hover {
        filter: brightness(1.06);
        transform: translateY(-1px);
    }
    .lmsout-btn-navy {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        background: #0b1e3f;
        color: #ffffff !important;
        font-size: 12.5px;
        font-weight: 700;
        padding: 9px 18px;
        border-radius: 9px;
        text-decoration: none;
        transition: background-color 0.15s ease, transform 0.15s ease;
    }
    .lmsout-btn-navy:hover {
        background: #132c58;
        transform: translateY(-1px);
    }

    /* Right Hero Visual Frame & Floating Pills */
    .lmsout-hero-media {
        position: relative;
        max-width: 460px;
        margin-left: auto;
    }
    .lmsout-hero-media__frame {
        border-radius: 16px;
        overflow: hidden;
        box-shadow: 0 12px 28px rgba(15, 23, 42, 0.12);
        border: 1px solid #e2e8f0;
        background: #0f172a;
        height: 192px;
    }
    .lmsout-hero-media__frame img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        display: block;
    }
    .lmsout-hero-pill {
        position: absolute;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        background: #ffffff;
        color: #0f172a !important;
        font-size: 11px;
        font-weight: 700;
        padding: 6px 11px;
        border-radius: 10px;
        box-shadow: 0 6px 18px rgba(15, 23, 42, 0.14);
        border: 1px solid #e2e8f0;
        text-decoration: none;
        z-index: 2;
        white-space: nowrap;
    }
    .lmsout-hero-pill--top {
        top: 10px;
        right: -10px;
    }
    .lmsout-hero-pill--bottom {
        bottom: 10px;
        left: -10px;
    }
    @media (max-width: 991.98px) {
        .lmsout-hero-media {
            margin: 8px auto 0;
        }
        .lmsout-hero-media__frame {
            height: 180px;
        }
        .lmsout-hero-pill--top { right: 8px; }
        .lmsout-hero-pill--bottom { left: 8px; }
    }

    /* 2. Contained Deep Navy 4-Stat Trust Bar (Tightened & Aligned) */
    .lmsout-trust-bar-wrap {
        background: #f8fafc;
        padding: 10px 0 0;
    }
    .lmsout-trust-bar {
        background: #0b1e3f;
        color: #ffffff;
        padding: 11px 18px;
        border-radius: 12px;
        box-shadow: 0 6px 16px rgba(11, 30, 63, 0.12);
    }
    .lmsout-trust-stat {
        text-align: center;
        padding: 2px 6px;
    }
    .lmsout-trust-stat__num {
        font-size: clamp(18px, 1.8vw, 22px);
        font-weight: 800;
        line-height: 1.1;
        color: #ffffff;
        margin-bottom: 1px;
    }
    .lmsout-trust-stat__label {
        font-size: 11px;
        font-weight: 500;
        color: rgba(255, 255, 255, 0.78);
        margin: 0;
    }

    /* 4. Two Audience Pathway Cards (Below Course Grid) */
    .lmsout-audience-sec {
        background: #f8fafc;
        padding: 28px 0 28px;
    }
    .lmsout-pathway-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        padding: 24px 26px;
        height: 100%;
        box-shadow: 0 4px 18px rgba(15, 23, 42, 0.04);
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        transition: transform 0.18s ease, box-shadow 0.18s ease;
    }
    .lmsout-pathway-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 12px 26px rgba(15, 23, 42, 0.07);
    }
    .lmsout-pathway-card--sky {
        border-left: 4px solid var(--theme-2, #228ddd);
    }
    .lmsout-pathway-card--navy {
        border-left: 4px solid #0b1e3f;
    }
    .lmsout-pathway-card__title {
        font-size: 17px;
        font-weight: 800;
        color: #0f172a;
        margin: 0 0 8px;
    }
    .lmsout-pathway-card__desc {
        font-size: 13.5px;
        line-height: 1.55;
        color: #475569;
        margin: 0 0 16px;
    }
    .lmsout-pathway-card__link {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        font-size: 13px;
        font-weight: 700;
        text-decoration: none;
    }
    .lmsout-pathway-card--sky .lmsout-pathway-card__link {
        color: var(--theme-2, #0284c7);
    }
    .lmsout-pathway-card--navy .lmsout-pathway-card__link {
        color: #0b1e3f;
    }
    .lmsout-pathway-card__link:hover {
        text-decoration: underline;
    }

    /* 3. Clean Compact Course Toolbar + 3x2 Course Grid (Above the Fold) */
    .lmsout-courses-sec {
        background: #f8fafc;
        padding: 14px 0 28px;
    }
    .lmsout-courses-toolbar {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 10px 16px;
        margin-bottom: 14px;
    }
    .lmsout-courses-toolbar__title {
        font-size: 19px;
        font-weight: 800;
        color: #0f172a;
        letter-spacing: -0.015em;
        margin: 0;
        white-space: nowrap;
    }
    .lmsout-sec-center-head {
        text-align: center;
        max-width: 660px;
        margin: 0 auto 14px;
    }
    .lmsout-sec-center-head__title {
        font-size: clamp(22px, 2.3vw, 28px);
        font-weight: 800;
        color: #0f172a;
        letter-spacing: -0.02em;
        margin: 0 0 8px;
    }
    .lmsout-sec-center-head__sub {
        font-size: 14px;
        color: #64748b;
        margin: 0;
        line-height: 1.5;
    }
    .lmsout-cat-pills {
        display: flex;
        flex-wrap: wrap;
        justify-content: flex-end;
        align-items: center;
        gap: 6px;
        margin: 0;
    }
    .lmsout-cat-pill {
        border: 1px solid #cbd5e1;
        background: #ffffff;
        color: #334155;
        border-radius: 999px;
        padding: 5px 12px;
        font-size: 11.5px;
        font-weight: 600;
        line-height: 1.2;
        cursor: pointer;
        white-space: nowrap;
        transition: all 0.15s ease;
    }
    @media (max-width: 767.98px) {
        .lmsout-cat-pills {
            justify-content: flex-start;
        }
    }
    .lmsout-cat-pill:hover {
        border-color: var(--theme, #013ba6);
        color: var(--theme, #013ba6);
    }
    .lmsout-cat-pill.is-active {
        background: var(--theme, #013ba6);
        border-color: var(--theme, #013ba6);
        color: #ffffff;
        box-shadow: 0 4px 12px rgba(1, 59, 166, 0.22);
    }
    .lmsout-view-all-btn {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        border: 1.5px solid #cbd5e1;
        background: #ffffff;
        color: #0f172a !important;
        font-size: 13px;
        font-weight: 700;
        padding: 10px 22px;
        border-radius: 10px;
        text-decoration: none;
        transition: all 0.15s ease;
    }
    .lmsout-view-all-btn:hover {
        border-color: var(--theme, #013ba6);
        color: var(--theme, #013ba6) !important;
    }

    /* Horizontal Compact Course Cards (Exact Stakeholder Grid Mockup) */
    .lmsout-hc-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        overflow: hidden;
        display: flex;
        flex-direction: column;
        width: 100%;
        height: 100%;
        box-shadow: 0 2px 10px rgba(15, 23, 42, 0.04);
        transition: transform 0.18s ease, box-shadow 0.18s ease, border-color 0.18s ease;
    }
    .lmsout-hc-card:hover {
        transform: translateY(-2px);
        border-color: #0d9488;
        box-shadow: 0 12px 24px rgba(15, 23, 42, 0.09);
    }
    .lmsout-hc-card__top {
        display: flex;
        align-items: stretch;
        flex: 1 1 auto;
        min-height: 122px;
    }
    .lmsout-hc-card__thumb {
        width: 118px;
        min-width: 118px;
        max-width: 118px;
        background: #0f172a;
        overflow: hidden;
        position: relative;
    }
    .lmsout-hc-card__thumb img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        display: block;
        transition: transform 0.35s ease;
    }
    .lmsout-hc-card:hover .lmsout-hc-card__thumb img {
        transform: scale(1.05);
    }
    .lmsout-hc-card__content {
        padding: 12px 14px;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        flex: 1 1 auto;
        min-width: 0;
    }
    .lmsout-hc-card__meta-top {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 6px;
        margin-bottom: 7px;
    }
    .lmsout-hc-card__badge {
        display: inline-block;
        font-size: 9px;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        padding: 3px 8px;
        border-radius: 999px;
        line-height: 1.1;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
        max-width: 145px;
    }
    .lmsout-hc-card__stars {
        display: inline-flex;
        align-items: center;
        gap: 1px;
        font-size: 9.5px;
        flex-shrink: 0;
    }
    .lmsout-hc-card__stars .is-filled { color: #f59e0b; }
    .lmsout-hc-card__stars .is-empty { color: #e2e8f0; }
    .lmsout-hc-card__title {
        font-size: 13.5px;
        font-weight: 800;
        line-height: 1.32;
        color: #0f172a;
        margin: 0 0 8px;
        display: -webkit-box;
        -webkit-line-clamp: 2;
        -webkit-box-orient: vertical;
        overflow: hidden;
    }
    .lmsout-hc-card__title a {
        color: inherit;
        text-decoration: none;
    }
    .lmsout-hc-card__title a:hover {
        color: var(--theme, #013ba6);
    }
    .lmsout-hc-card__info {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 5px;
        font-size: 11px;
        color: #64748b;
        margin-top: auto;
    }
    .lmsout-hc-card__info i {
        font-size: 10.5px;
        color: #94a3b8;
    }
    .lmsout-hc-card__dot {
        color: #cbd5e1;
    }
    .lmsout-hc-card__footer {
        border-top: 1px solid #f1f5f9;
        padding: 9px 14px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        background: #ffffff;
    }
    .lmsout-hc-card__price {
        font-size: 12px;
        color: #475569;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }
    .lmsout-hc-card__price strong {
        font-size: 12.5px;
        font-weight: 800;
        color: #0f172a;
    }
    .lmsout-hc-card__price strong.is-free {
        color: #059669;
    }
    .lmsout-hc-card__price-tzs {
        font-size: 11.5px;
        color: #64748b;
        font-weight: 500;
    }
    .lmsout-hc-card__cta {
        font-size: 12px;
        font-weight: 700;
        color: #0d9488 !important;
        text-decoration: none;
        white-space: nowrap;
        flex-shrink: 0;
    }
    .lmsout-hc-card__cta:hover {
        color: #0f766e !important;
        text-decoration: underline;
    }
    @media (max-width: 575.98px) {
        .lmsout-hc-card__thumb {
            width: 104px;
            min-width: 104px;
            max-width: 104px;
        }
    }

    /* Course Cards (used by courses.partials.course-list default mode) */
    .lmsout-catalog-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        overflow: hidden;
        display: flex;
        flex-direction: column;
        width: 100%;
        height: 100%;
        box-shadow: 0 2px 10px rgba(15, 23, 42, 0.04);
        transition: transform 0.2s ease, box-shadow 0.2s ease, border-color 0.2s ease;
    }
    .lmsout-catalog-card:hover {
        transform: translateY(-3px);
        border-color: var(--theme, #013ba6);
        box-shadow: 0 12px 24px rgba(1, 59, 166, 0.1);
    }
    .lmsout-catalog-card__thumb {
        position: relative;
        height: 168px;
        background: #0f172a;
        overflow: hidden;
    }
    .lmsout-catalog-card__thumb-link {
        display: block;
        width: 100%;
        height: 100%;
    }
    .lmsout-catalog-card__thumb-link img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        transition: transform 0.35s ease;
    }
    .lmsout-catalog-card:hover .lmsout-catalog-card__thumb-link img {
        transform: scale(1.04);
    }
    .lmsout-catalog-card__body {
        padding: 14px 16px 16px;
        display: flex;
        flex-direction: column;
        flex: 1;
    }
    .lmsout-catalog-card__rating-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        margin-bottom: 6px;
    }
    .lmsout-catalog-card__stars {
        display: inline-flex;
        align-items: center;
        gap: 2px;
        font-size: 10.5px;
    }
    .lmsout-catalog-card__stars .is-filled { color: #f59e0b; }
    .lmsout-catalog-card__stars .is-empty { color: #e2e8f0; }
    .lmsout-catalog-card__rating-num {
        font-size: 11.5px;
        font-weight: 700;
        color: #334155;
        margin-left: 3px;
    }
    .lmsout-catalog-card__students {
        font-size: 11px;
        color: #64748b;
    }
    .lmsout-catalog-card__title {
        font-size: 14px;
        font-weight: 700;
        line-height: 1.38;
        margin: 0 0 8px;
        color: #0f172a;
        display: -webkit-box;
        -webkit-line-clamp: 2;
        -webkit-box-orient: vertical;
        overflow: hidden;
        min-height: 39px;
    }
    .lmsout-catalog-card__title a {
        color: inherit;
        text-decoration: none;
    }
    .lmsout-catalog-card__title a:hover {
        color: var(--theme, #013ba6);
    }
    .lmsout-catalog-card__instructor {
        display: flex;
        align-items: center;
        gap: 6px;
        margin-bottom: 9px;
    }
    .lmsout-catalog-card__avatar {
        width: 20px;
        height: 20px;
        border-radius: 50%;
        object-fit: cover;
    }
    .lmsout-catalog-card__instructor-name {
        font-size: 11.5px;
        color: #64748b;
    }
    .lmsout-catalog-card__meta {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 8px;
        font-size: 11px;
        color: #64748b;
        padding-bottom: 10px;
        margin-bottom: 10px;
        border-bottom: 1px solid #f1f5f9;
    }
    .lmsout-catalog-card__meta span {
        display: inline-flex;
        align-items: center;
        gap: 4px;
    }
    .lmsout-catalog-card__footer {
        margin-top: auto;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 6px;
    }
    .lmsout-catalog-card__price-row {
        display: flex;
        align-items: baseline;
        gap: 5px;
    }
    .lmsout-catalog-card__price {
        font-size: 15px;
        font-weight: 800;
        color: #0f172a;
    }
    .lmsout-catalog-card__price.is-free {
        color: #059669;
    }
    .lmsout-catalog-card__price-old {
        font-size: 11.5px;
        color: #94a3b8;
        text-decoration: line-through;
    }
    .lmsout-catalog-card__view-btn {
        border: 1.5px solid var(--theme, #013ba6);
        background: #ffffff;
        color: var(--theme, #013ba6) !important;
        border-radius: 7px;
        padding: 4px 12px;
        font-size: 11.5px;
        font-weight: 700;
        text-decoration: none;
        transition: all 0.15s ease;
    }
    .lmsout-catalog-card__view-btn:hover {
        background: var(--theme, #013ba6);
        color: #ffffff !important;
    }

    /* 5. Warm Highlight Callout Strip */
    .lmsout-highlight-strip {
        background: #fffbeb;
        border: 1px solid #fde68a;
        border-left: 4px solid #f59e0b;
        border-radius: 14px;
        padding: 22px 26px;
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 16px;
        margin-top: 34px;
    }
    .lmsout-highlight-strip__title {
        font-size: 16.5px;
        font-weight: 800;
        color: #0f172a;
        margin: 0 0 4px;
    }
    .lmsout-highlight-strip__desc {
        font-size: 13px;
        color: #475569;
        margin: 0;
    }

    /* 6. Why Learners Choose Us (4-Column Icon Strip) */
    .lmsout-why-sec {
        background: #ffffff;
        padding: 44px 0 48px;
        border-top: 1px solid #f1f5f9;
    }
    .lmsout-why-item {
        text-align: center;
        padding: 12px 14px;
    }
    .lmsout-why-item__icon {
        width: 50px;
        height: 50px;
        border-radius: 14px;
        background: rgba(1, 59, 166, 0.08);
        color: var(--theme, #013ba6);
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 20px;
        margin-bottom: 14px;
    }
    .lmsout-why-item__title {
        font-size: 15px;
        font-weight: 800;
        color: #0f172a;
        margin: 0 0 6px;
    }
    .lmsout-why-item__desc {
        font-size: 12.5px;
        line-height: 1.5;
        color: #64748b;
        margin: 0;
    }

    /* 7. Testimonials (3-Column Horizontal Avatar + Quote Cards) */
    .lmsout-testi-sec {
        background: #f8fafc;
        padding: 48px 0 44px;
        border-top: 1px solid #f1f5f9;
    }
    .lmsout-story-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        padding: 20px;
        height: 100%;
        display: flex;
        align-items: flex-start;
        gap: 14px;
        box-shadow: 0 2px 10px rgba(15, 23, 42, 0.03);
    }
    .lmsout-story-card__avatar {
        width: 48px;
        height: 48px;
        border-radius: 50%;
        object-fit: cover;
        flex-shrink: 0;
        border: 2px solid #e2e8f0;
    }
    .lmsout-story-card__quote {
        font-size: 13px;
        line-height: 1.55;
        color: #334155;
        margin: 0 0 10px;
    }
    .lmsout-story-card__name {
        font-size: 13px;
        font-weight: 800;
        color: #0f172a;
        margin: 0;
    }
    .lmsout-story-card__course {
        font-size: 11.5px;
        color: #64748b;
        text-decoration: none;
        display: block;
    }
    .lmsout-story-card__course:hover {
        color: var(--theme, #013ba6);
    }

    /* 8. Contained Rounded Deep Royal/Navy Bottom CTA Banner */
    .lmsout-cta-sec {
        background: #f8fafc;
        padding: 12px 0 54px;
    }
    .lmsout-cta-banner {
        background: linear-gradient(135deg, #0b1e3f 0%, #013ba6 100%);
        border-radius: 18px;
        padding: 40px 28px;
        text-align: center;
        color: #ffffff;
        box-shadow: 0 14px 32px rgba(1, 59, 166, 0.18);
    }
    .lmsout-cta-banner__title {
        font-size: clamp(20px, 2.2vw, 26px);
        font-weight: 800;
        color: #ffffff;
        margin: 0 0 10px;
    }
    .lmsout-cta-banner__desc {
        font-size: 14px;
        color: rgba(255, 255, 255, 0.85);
        max-width: 640px;
        margin: 0 auto 22px;
        line-height: 1.55;
    }
    .lmsout-cta-banner__btn {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        background: var(--theme-yellow, #f4ed2d);
        color: #0b1e3f !important;
        font-size: 13.5px;
        font-weight: 800;
        padding: 11px 24px;
        border-radius: 10px;
        text-decoration: none;
        box-shadow: 0 6px 18px rgba(0, 0, 0, 0.18);
        transition: transform 0.15s ease, filter 0.15s ease;
    }
    .lmsout-cta-banner__btn:hover {
        filter: brightness(1.04);
        transform: translateY(-1px);
    }
</style>
@endpush

@section('content')
<div class="lmsout-home">
    <!-- 1. Light 2-Column Split Hero -->
    <section class="lmsout-split-hero">
        <div class="lmsout-container">
            <div class="row align-items-center g-4 g-lg-5">
                <div class="col-lg-6">
                    <span class="lmsout-split-hero__eyebrow">
                        Open &amp; Online Learning &bull; Practical Skills &bull; Short Courses
                    </span>
                    <h1 class="lmsout-split-hero__title">
                        Unified Short Course <span>Learning Management System</span>
                    </h1>
                    <p class="lmsout-split-hero__desc">
                        Flexible, career-focused short courses, interactive self-paced modules, and practical workshops designed for professionals, students, and institutions across all regions.
                    </p>
                    <div class="lmsout-split-hero__actions">
                        <a href="{{ route('courses') }}" class="lmsout-btn-primary">
                            <span>Explore All Courses</span>
                            <i class="fa-solid fa-arrow-right"></i>
                        </a>
                        <a href="{{ route('contact') }}" class="lmsout-btn-navy">
                            <span>Request Institutional Training</span>
                        </a>
                    </div>
                </div>

                <div class="col-lg-6">
                    <div class="lmsout-hero-media">
                        <div class="lmsout-hero-media__frame">
                            <img src="{{ asset('storage/courses/images/out-computer-apps.jpg') }}"
                                 onerror="this.onerror=null;this.src='{{ asset('storage/courses/images/out-campus-ict.jpg') }}';"
                                 alt="Learners studying on the Unified Short Course Learning Management System">
                        </div>

                        <a href="{{ route('verify-certificate') }}" class="lmsout-hero-pill lmsout-hero-pill--top">
                            <span>Verified Certificates</span>
                            <i class="fa-solid fa-trophy" style="color: #f59e0b;"></i>
                        </a>

                        <div class="lmsout-hero-pill lmsout-hero-pill--bottom">
                            <i class="fa-solid fa-circle-check" style="color: #10b981;"></i>
                            <span>100% Practical &amp; Modular</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- 2. Contained Deep Navy 4-Stat Trust Bar (100% Live DB Counts) -->
    <section class="lmsout-trust-bar-wrap">
        <div class="lmsout-container">
            <div class="lmsout-trust-bar">
                <div class="row g-3 align-items-center">
                    <div class="col-6 col-md-3">
                        <div class="lmsout-trust-stat">
                            <div class="lmsout-trust-stat__num">{{ number_format($stats['courses']) }}+</div>
                            <p class="lmsout-trust-stat__label">Published Short Courses</p>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="lmsout-trust-stat">
                            <div class="lmsout-trust-stat__num">{{ number_format($stats['enrollments']) }}+</div>
                            <p class="lmsout-trust-stat__label">Course Enrollments</p>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="lmsout-trust-stat">
                            <div class="lmsout-trust-stat__num">{{ number_format($stats['instructors']) }}+</div>
                            <p class="lmsout-trust-stat__label">Approved Facilitators</p>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="lmsout-trust-stat">
                            <div class="lmsout-trust-stat__num">
                                {{ !empty($stats['branches']) ? number_format($stats['branches']) . ' Centers' : 'Online & Campus' }}
                            </div>
                            <p class="lmsout-trust-stat__label">Flexible Delivery Across Regions</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- 3. Clean Compact Course Toolbar + 3x2 Course Grid (Above the Fold, Zero Noise) -->
    <section class="lmsout-courses-sec" id="featured-courses">
        <div class="lmsout-container">
            <div class="lmsout-courses-toolbar">
                <h2 class="lmsout-courses-toolbar__title">Short Courses</h2>

                <!-- Interactive Category Filter Pills -->
                <div class="lmsout-cat-pills" role="tablist" aria-label="Course Categories">
                    <button type="button" class="lmsout-cat-pill is-active" data-home-cat-btn="all" role="tab" aria-selected="true">
                        All
                    </button>
                    @foreach(($categoryCourseTabs ?? collect()) as $tab)
                        <button type="button" class="lmsout-cat-pill" data-home-cat-btn="{{ $tab['slug'] }}" role="tab" aria-selected="false">
                            {{ $tab['name'] }}
                        </button>
                    @endforeach
                </div>
            </div>

            <!-- All Courses Tab Pane (3 Columns x 2 Rows = 6 Cards) -->
            <div data-home-cat-pane="all">
                <div class="row g-3 align-items-stretch">
                    @include('courses.partials.course-list', [
                        'courses' => $featuredCourses,
                        'colClass' => 'col-lg-4 col-md-6 d-flex',
                        'cardStyle' => 'compact-horizontal',
                    ])
                </div>
            </div>

            <!-- Per-Category Instant Tab Panes -->
            @foreach(($categoryCourseTabs ?? collect()) as $tab)
                <div data-home-cat-pane="{{ $tab['slug'] }}" class="d-none">
                    <div class="row g-3 align-items-stretch">
                        @include('courses.partials.course-list', [
                            'courses' => $tab['courses'],
                            'colClass' => 'col-lg-4 col-md-6 d-flex',
                            'cardStyle' => 'compact-horizontal',
                        ])
                    </div>
                </div>
            @endforeach

            <div class="text-center mt-4">
                <a href="{{ route('courses') }}" class="lmsout-view-all-btn">
                    <span>View All {{ number_format($stats['courses']) }}+ Courses</span>
                    <i class="fa-solid fa-arrow-right"></i>
                </a>
            </div>
        </div>
    </section>

    <!-- 4. Two Side-by-Side Audience Pathway Cards (Below Course Grid) -->
    <section class="lmsout-audience-sec">
        <div class="lmsout-container">
            <div class="row g-4 align-items-stretch">
                <div class="col-md-6">
                    <div class="lmsout-pathway-card lmsout-pathway-card--sky">
                        <div>
                            <h2 class="lmsout-pathway-card__title">For Individual Learners &amp; Career Builders</h2>
                            <p class="lmsout-pathway-card__desc">
                                Advance your career with self-paced digital modules, hands-on assignments, and accredited short courses you can study from anywhere.
                            </p>
                        </div>
                        <a href="{{ route('courses') }}" class="lmsout-pathway-card__link">
                            <span>Browse Short Courses</span>
                            <i class="fa-solid fa-arrow-right"></i>
                        </a>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="lmsout-pathway-card lmsout-pathway-card--navy">
                        <div>
                            <h2 class="lmsout-pathway-card__title">For Institutions, Corporates &amp; Regional Cohorts</h2>
                            <p class="lmsout-pathway-card__desc">
                                Upskill staff, educators, and teams through tailored online, hybrid, or face-to-face short-course cohorts across regional centers.
                            </p>
                        </div>
                        <a href="{{ route('contact') }}" class="lmsout-pathway-card__link">
                            <span>Explore Institutional Training</span>
                            <i class="fa-solid fa-arrow-right"></i>
                        </a>
                    </div>
                </div>
            </div>

            <!-- 5. Warm Highlight Callout Banner -->
            <div class="lmsout-highlight-strip mt-4">
                <div>
                    <h3 class="lmsout-highlight-strip__title">
                        Start With Free Introductory Modules &mdash; Unlock Paid Modules as You Progress
                    </h3>
                    <p class="lmsout-highlight-strip__desc">
                        Preview foundational lessons for free and choose flexible pay-per-module or full-course enrollment.
                    </p>
                </div>
                <a href="{{ route('courses') }}" class="lmsout-btn-navy" style="padding: 10px 18px; font-size: 12.5px;">
                    <span>Start Learning Today</span>
                    <i class="fa-solid fa-arrow-right"></i>
                </a>
            </div>
        </div>
    </section>

    <!-- 6. Why Learners Choose Us (4-Column Icon Feature Strip) -->
    <section class="lmsout-why-sec">
        <div class="lmsout-container">
            <div class="lmsout-sec-center-head mb-4">
                <h2 class="lmsout-sec-center-head__title">Why Learners Choose Us</h2>
            </div>

            <div class="row g-4">
                <div class="col-lg-3 col-sm-6">
                    <div class="lmsout-why-item">
                        <div class="lmsout-why-item__icon"><i class="fa-solid fa-book-open-reader"></i></div>
                        <h3 class="lmsout-why-item__title">Guided Practical Modules</h3>
                        <p class="lmsout-why-item__desc">Step-by-step lessons, labs, and real-world assessments.</p>
                    </div>
                </div>
                <div class="col-lg-3 col-sm-6">
                    <div class="lmsout-why-item">
                        <div class="lmsout-why-item__icon"><i class="fa-solid fa-laptop-code"></i></div>
                        <h3 class="lmsout-why-item__title">Interactive Digital Campus</h3>
                        <p class="lmsout-why-item__desc">Quizzes, flashcards, discussion forums, and live sessions.</p>
                    </div>
                </div>
                <div class="col-lg-3 col-sm-6">
                    <div class="lmsout-why-item">
                        <div class="lmsout-why-item__icon"><i class="fa-solid fa-award"></i></div>
                        <h3 class="lmsout-why-item__title">Verifiable Certificates</h3>
                        <p class="lmsout-why-item__desc">QR-authenticated credentials shareable with employers.</p>
                    </div>
                </div>
                <div class="col-lg-3 col-sm-6">
                    <div class="lmsout-why-item">
                        <div class="lmsout-why-item__icon"><i class="fa-solid fa-mobile-screen-button"></i></div>
                        <h3 class="lmsout-why-item__title">Learn Anytime, Anywhere</h3>
                        <p class="lmsout-why-item__desc">Responsive access across computer, tablet, and mobile.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- 7. What Our Learners Say (3-Column Horizontal Avatar + Quote Cards, 100% DB-Backed) -->
    @if($testimonials->isNotEmpty())
    <section class="lmsout-testi-sec">
        <div class="lmsout-container">
            <div class="lmsout-sec-center-head mb-4">
                <h2 class="lmsout-sec-center-head__title">
                    {{ $testimonialSettings['title'] ?? 'What Our Learners Say' }}
                </h2>
            </div>

            <div class="row g-4 justify-content-center align-items-stretch">
                @foreach($testimonials as $testi)
                    <div class="col-lg-4 col-md-6 d-flex">
                        <div class="lmsout-story-card w-100">
                            <img src="{{ !empty($testi['student_avatar']) ? $testi['student_avatar'] : asset('assets/admin/img/avatar/avatar-1.png') }}"
                                 alt="{{ $testi['student_name'] }}"
                                 class="lmsout-story-card__avatar">
                            <div class="min-w-0">
                                <p class="lmsout-story-card__quote">&ldquo;{{ Str::limit($testi['comment'], 135) }}&rdquo;</p>
                                <div class="lmsout-story-card__name">{{ $testi['student_name'] }}</div>
                                @if(!empty($testi['course_id']) && !empty($testi['course_title']))
                                    <a href="{{ route('courses.show', $testi['course_id']) }}" class="lmsout-story-card__course text-truncate">
                                        {{ $testi['course_title'] }}
                                    </a>
                                @elseif(!empty($testi['date']))
                                    <span class="lmsout-story-card__course">{{ $testi['date'] }}</span>
                                @endif
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </section>
    @endif

    <!-- 8. Contained Rounded Deep Royal/Navy Bottom CTA Banner -->
    <section class="lmsout-cta-sec">
        <div class="lmsout-container">
            <div class="lmsout-cta-banner">
                <h2 class="lmsout-cta-banner__title">
                    Need a Tailor-Made Short-Course Program for Your Team or Institution?
                </h2>
                <p class="lmsout-cta-banner__desc">
                    Partner with us for customized workshops, digital literacy cohorts, and flexible online or regional-center training.
                </p>
                <a href="{{ route('contact') }}" class="lmsout-cta-banner__btn">
                    <span>Request Training Inquiry</span>
                    <i class="fa-solid fa-arrow-right"></i>
                </a>
            </div>
        </div>
    </section>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const buttons = document.querySelectorAll('[data-home-cat-btn]');
    const panes = document.querySelectorAll('[data-home-cat-pane]');
    if (!buttons.length || !panes.length) return;

    buttons.forEach(function (btn) {
        btn.addEventListener('click', function () {
            const target = btn.getAttribute('data-home-cat-btn');
            buttons.forEach(function (b) {
                const active = b.getAttribute('data-home-cat-btn') === target;
                b.classList.toggle('is-active', active);
                b.setAttribute('aria-selected', active ? 'true' : 'false');
            });
            panes.forEach(function (pane) {
                const match = pane.getAttribute('data-home-cat-pane') === target;
                pane.classList.toggle('d-none', !match);
            });
        });
    });
});
</script>
@endpush
@endsection
