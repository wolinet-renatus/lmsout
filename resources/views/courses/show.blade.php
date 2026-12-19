@extends('layouts.app')

@push('meta')
    <meta property="og:title" content="{{ $course->title }} | {{ site_name() }}">
    <meta property="og:description" content="{{ Str::limit(strip_tags($course->description), 160) }}">
    <meta property="og:image" content="{{ $course->thumbnail }}">
    <meta property="og:url" content="{{ url()->current() }}">
    <meta property="og:type" content="website">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="{{ $course->title }}">
    <meta name="twitter:description" content="{{ Str::limit(strip_tags($course->description), 160) }}">
    <meta name="twitter:image" content="{{ $course->thumbnail }}">
@endpush

@push('styles')
<link rel="stylesheet" href="{{ asset('assets/front/css/video-js.css') }}">
<style>
    /* ==========================================================================
       Course Details Compact Native Layout (Header Strip + Player + Tabbed Card + Sidebar)
       ========================================================================== */
    .lmsout-cd-page {
        background-color: #f8fafc;
        font-family: 'Plus Jakarta Sans', 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
        padding-bottom: 36px;
    }

    /* 1. Ultra-Compact Course Header Bar (Replaces Tall Gradient Hero) */
    .lmsout-cd-hero {
        background: #ffffff;
        border-bottom: 1px solid #e2e8f0;
        padding: 12px 0;
        color: #0f172a;
        position: relative;
    }
    .lmsout-cd-hero__cat-pill {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        background: rgba(1, 59, 166, 0.08);
        border: 1px solid rgba(1, 59, 166, 0.16);
        color: var(--theme);
        font-size: 11px;
        font-weight: 600;
        padding: 2px 9px;
        border-radius: 999px;
        text-decoration: none;
    }
    .lmsout-cd-hero__cat-pill:hover {
        color: var(--theme);
        background: rgba(1, 59, 166, 0.14);
    }
    .lmsout-cd-hero__title {
        font-size: 20px;
        font-weight: 800;
        color: #0f172a;
        line-height: 1.25;
        letter-spacing: -0.015em;
        margin: 0;
    }
    .lmsout-cd-hero__subtitle {
        display: none;
    }
    .lmsout-cd-hero__meta {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 8px;
        margin-top: 6px;
    }
    .lmsout-cd-hero__rating {
        display: inline-flex;
        align-items: center;
        gap: 2px;
        font-size: 11.5px;
    }
    .lmsout-cd-hero__rating .is-gold {
        color: #f59e0b;
    }
    .lmsout-cd-hero__rating .is-muted {
        color: #cbd5e1;
    }
    .lmsout-cd-hero__rating-text {
        color: #334155;
        font-weight: 600;
        margin-left: 4px;
        font-size: 11.5px;
    }
    .lmsout-cd-hero__pill {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        background: #f1f5f9;
        border: 1px solid #e2e8f0;
        color: #334155;
        font-size: 11px;
        font-weight: 600;
        padding: 2px 8px;
        border-radius: 999px;
    }
    .lmsout-cd-hero__author {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        font-size: 11.5px;
        color: #475569;
    }
    .lmsout-cd-hero__author-avatar {
        width: 22px;
        height: 22px;
        border-radius: 50%;
        object-fit: cover;
        border: 1px solid #cbd5e1;
    }
    .lmsout-cd-hero__author-initials {
        width: 22px;
        height: 22px;
        border-radius: 50%;
        background: rgba(1, 59, 166, 0.12);
        border: 1px solid rgba(1, 59, 166, 0.25);
        color: var(--theme);
        font-size: 9.5px;
        font-weight: 700;
        display: inline-flex;
        align-items: center;
        justify-content: center;
    }
    .lmsout-cd-hero__author strong {
        color: #0f172a;
        font-weight: 700;
    }

    /* 2. Main Body Container */
    .lmsout-cd-body {
        padding-top: 14px;
    }

    /* Course Video Player Card */
    .out-player-shell {
        background: #0f172a;
        border-radius: 14px;
        overflow: hidden;
        box-shadow: 0 8px 24px rgba(15, 23, 42, 0.10);
        margin-bottom: 12px;
        border: 1px solid #1e293b;
    }
    .out-player-topbar {
        background: linear-gradient(135deg, #013BA6 0%, #0f172a 100%);
        padding: 9px 16px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        border-bottom: 2px solid #F4ED2D;
    }
    .out-player-brand-pill {
        background: #F4ED2D;
        color: #013BA6;
        font-size: 10.5px;
        font-weight: 800;
        padding: 3px 9px;
        border-radius: 999px;
        letter-spacing: 0.4px;
        flex-shrink: 0;
    }
    .out-player-title {
        font-size: 13px;
        font-weight: 600;
        color: #ffffff;
    }
    .out-player-stream-badge {
        background: rgba(255, 255, 255, 0.14);
        color: #ffffff;
        font-size: 11px;
        font-weight: 600;
        padding: 3px 10px;
        border-radius: 999px;
    }
    .out-player-stage {
        position: relative;
        background: #020617;
        aspect-ratio: 16 / 9;
        max-height: 300px;
        width: 100%;
        overflow: hidden;
    }
    .out-player-video {
        width: 100%;
        height: 100%;
        object-fit: contain;
        background: #000000;
        display: block;
    }
    .out-player-stage .video-js {
        width: 100% !important;
        height: 100% !important;
    }
    .out-player-poster {
        position: absolute;
        inset: 0;
        z-index: 2;
        cursor: pointer;
    }
    .out-player-poster-img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        display: block;
    }
    .out-player-poster-scrim {
        position: absolute;
        inset: 0;
        background: linear-gradient(180deg, rgba(15, 23, 42, 0.14) 0%, rgba(15, 23, 42, 0.44) 100%);
        display: flex;
        align-items: center;
        justify-content: center;
        transition: background-color 0.2s ease;
    }
    .out-player-poster:hover .out-player-poster-scrim {
        background: rgba(15, 23, 42, 0.52);
    }
    .out-player-hero-play-circle {
        width: 58px;
        height: 58px;
        border-radius: 50%;
        background: rgba(1, 59, 166, 0.92);
        color: #ffffff;
        border: 2px solid #F4ED2D;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 20px;
        padding-left: 3px;
        box-shadow: 0 12px 30px rgba(15, 23, 42, 0.45);
        transition: transform 0.2s ease, background-color 0.2s ease;
    }
    .out-player-poster:hover .out-player-hero-play-circle {
        transform: scale(1.1);
        background: #013BA6;
    }
    .vjs-autostart-hide .vjs-big-play-button {
        display: none !important;
    }
    .out-player-hero-play-btn:hover {
        transform: scale(1.04);
        background: #012d82;
        color: #ffffff;
    }
    .out-player-hero-play-circle {
        width: 46px;
        height: 46px;
        border-radius: 50%;
        background: #F4ED2D;
        color: #013BA6;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 16px;
        flex-shrink: 0;
    }
    .out-player-hero-play-label {
        text-align: left;
        display: flex;
        flex-direction: column;
        line-height: 1.25;
    }
    .out-player-hero-play-label strong {
        font-size: 13.5px;
        color: #ffffff;
    }
    .out-player-hero-play-label small {
        font-size: 11px;
        color: rgba(255, 255, 255, 0.85);
    }
    .out-player-watermark {
        position: absolute;
        top: 12px;
        right: 12px;
        z-index: 3;
        pointer-events: none;
        user-select: none;
        background: rgba(15, 23, 42, 0.62);
        color: rgba(255, 255, 255, 0.92);
        border: 1px solid rgba(244, 237, 45, 0.48);
        font-size: 11px;
        font-weight: 700;
        padding: 3px 10px;
        border-radius: 6px;
        letter-spacing: 0.4px;
    }
    .out-player-controls-bar {
        background: #111827;
        padding: 9px 14px;
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        border-top: 1px solid #1f2937;
    }
    .out-ctrl-btn {
        background: rgba(255, 255, 255, 0.08);
        color: #f8fafc;
        border: 1px solid rgba(255, 255, 255, 0.16);
        border-radius: 6px;
        padding: 4px 10px;
        font-size: 12px;
        font-weight: 600;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        gap: 5px;
    }
    .out-ctrl-btn:hover {
        background: #013BA6;
        border-color: #F4ED2D;
        color: #ffffff;
    }
    .out-ctrl-select-wrap {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        background: rgba(255, 255, 255, 0.08);
        border: 1px solid rgba(255, 255, 255, 0.16);
        border-radius: 6px;
        padding: 2px 8px;
    }
    .out-ctrl-select {
        background: transparent;
        color: #ffffff;
        border: 0;
        font-size: 12px;
        font-weight: 600;
        outline: none;
        cursor: pointer;
    }
    .out-ctrl-select option {
        background: #0f172a;
        color: #ffffff;
    }
    .out-player-drawer {
        background: #1e293b;
        border-top: 1px solid #334155;
        padding: 12px 14px;
    }

    /* Compact Unified Tabbed Details Card */
    .lmsout-cd-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        padding: 16px 18px;
        margin-bottom: 12px;
        box-shadow: 0 1px 4px rgba(15, 23, 42, 0.02);
    }
    .lmsout-cd-tabs-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        overflow: hidden;
        box-shadow: 0 2px 10px rgba(15, 23, 42, 0.03);
    }
    .lmsout-cd-tabs-header {
        background: #f8fafc;
        border-bottom: 1px solid #e2e8f0;
        padding: 8px 14px;
    }
    .lmsout-cd-tabs-nav {
        display: flex;
        flex-wrap: wrap;
        gap: 6px;
        border: 0;
        margin: 0;
        padding: 0;
        list-style: none;
    }
    .lmsout-cd-tabs-nav .nav-link {
        border-radius: 8px;
        padding: 6px 12px;
        font-size: 12.5px;
        font-weight: 600;
        color: #475569;
        border: 1px solid transparent;
        background: transparent;
        display: inline-flex;
        align-items: center;
        gap: 6px;
    }
    .lmsout-cd-tabs-nav .nav-link:hover {
        background: #e2e8f0;
        color: #0f172a;
    }
    .lmsout-cd-tabs-nav .nav-link.active {
        background: var(--theme);
        color: #ffffff;
        box-shadow: 0 2px 6px rgba(1, 59, 166, 0.22);
    }
    .lmsout-cd-tabs-body {
        padding: 16px 18px;
        max-height: 290px;
        overflow-y: auto;
    }
    .lmsout-cd-tabs-body::-webkit-scrollbar {
        width: 6px;
    }
    .lmsout-cd-tabs-body::-webkit-scrollbar-thumb {
        background: #cbd5e1;
        border-radius: 999px;
    }
    .lmsout-cd-compact-heading {
        font-size: 13px;
        font-weight: 700;
        color: #0f172a;
        margin: 0 0 8px;
    }
    .lmsout-cd-card__header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 8px;
        margin-bottom: 14px;
    }
    .lmsout-cd-card__title {
        font-size: 15.5px;
        font-weight: 700;
        color: #0f172a;
        margin: 0 0 14px;
    }
    .lmsout-cd-card__header .lmsout-cd-card__title {
        margin-bottom: 0;
    }
    .lmsout-cd-card__summary-meta {
        font-size: 12px;
        color: #64748b;
        font-weight: 500;
    }

    /* What you'll learn Grid */
    .lmsout-cd-learn-grid {
        display: grid;
        grid-template-columns: repeat(2, 1fr);
        gap: 10px 20px;
        list-style: none;
        padding: 0;
        margin: 0;
    }
    @media (max-width: 575.98px) {
        .lmsout-cd-learn-grid {
            grid-template-columns: 1fr;
        }
    }
    .lmsout-cd-learn-grid li {
        display: flex;
        align-items: flex-start;
        gap: 9px;
        font-size: 13px;
        color: #334155;
        line-height: 1.45;
    }
    .lmsout-cd-learn-grid li i {
        color: var(--theme);
        font-size: 13.5px;
        margin-top: 2px;
        flex-shrink: 0;
    }

    /* Requirements List */
    .lmsout-cd-req-list {
        list-style: disc;
        padding-left: 18px;
        margin: 0;
        display: flex;
        flex-direction: column;
        gap: 6px;
    }
    .lmsout-cd-req-list li {
        font-size: 13px;
        color: #334155;
        line-height: 1.5;
    }

    /* Description Text */
    .lmsout-cd-desc {
        font-size: 13.5px;
        color: #475569;
        line-height: 1.7;
    }
    .lmsout-cd-desc p:last-child {
        margin-bottom: 0;
    }

    /* Course Content Curriculum Accordion */
    .lmsout-cd-curriculum {
        display: flex;
        flex-direction: column;
        gap: 10px;
    }
    .lmsout-cd-section {
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        overflow: hidden;
        background: #ffffff;
    }
    .lmsout-cd-section__btn {
        width: 100%;
        background: #f8fafc;
        border: 0;
        padding: 11px 16px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        text-align: left;
        cursor: pointer;
        transition: background-color 0.15s ease;
    }
    .lmsout-cd-section__btn:hover {
        background: #f1f5f9;
    }
    .lmsout-cd-section__title {
        font-size: 13px;
        font-weight: 700;
        color: #1e293b;
    }
    .lmsout-cd-section__meta {
        display: inline-flex;
        align-items: center;
        gap: 12px;
        font-size: 11.5px;
        color: #64748b;
        font-weight: 500;
    }
    .lmsout-cd-section__chevron {
        font-size: 11px;
        color: #64748b;
        transition: transform 0.2s ease;
    }
    .lmsout-cd-section__btn[aria-expanded="true"] .lmsout-cd-section__chevron {
        transform: rotate(180deg);
    }
    .lmsout-cd-lessons {
        list-style: none;
        padding: 0;
        margin: 0;
        border-top: 1px solid #e2e8f0;
    }
    .lmsout-cd-lesson-item {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        padding: 9px 16px;
        border-bottom: 1px solid #f1f5f9;
        font-size: 12.5px;
        color: #334155;
    }
    .lmsout-cd-lesson-item:last-child {
        border-bottom: 0;
    }
    .lmsout-cd-lesson-item__left {
        display: flex;
        align-items: center;
        gap: 9px;
        min-width: 0;
    }
    .lmsout-cd-lesson-item__icon-play {
        color: var(--theme);
        font-size: 13px;
        flex-shrink: 0;
    }
    .lmsout-cd-lesson-item__icon-lock {
        color: #94a3b8;
        font-size: 12px;
        flex-shrink: 0;
    }
    .lmsout-cd-lesson-item__name {
        color: #334155;
        font-weight: 500;
        text-decoration: none;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }
    a.lmsout-cd-lesson-item__name:hover {
        color: var(--theme);
    }
    .lmsout-cd-lesson-item__preview-badge {
        background: #dcfce7;
        color: #15803d;
        font-size: 10px;
        font-weight: 700;
        padding: 2px 8px;
        border-radius: 999px;
        flex-shrink: 0;
    }
    .lmsout-cd-lesson-item__duration {
        font-size: 11.5px;
        color: #94a3b8;
        white-space: nowrap;
        flex-shrink: 0;
    }

    /* Quizzes Sub-box inside Course Content */
    .lmsout-cd-quiz-box {
        margin-top: 12px;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        padding: 12px 16px;
        background: #ffffff;
    }
    .lmsout-cd-quiz-box__heading {
        font-size: 12.5px;
        font-weight: 700;
        color: #1e293b;
        margin-bottom: 10px;
    }
    .lmsout-cd-quiz-item {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        padding-top: 8px;
        border-top: 1px solid #f1f5f9;
    }
    .lmsout-cd-quiz-item:first-of-type {
        border-top: 0;
        padding-top: 0;
    }
    .lmsout-cd-quiz-item__title {
        font-size: 12.5px;
        font-weight: 700;
        color: #0f172a;
        display: flex;
        align-items: center;
        gap: 7px;
    }
    .lmsout-cd-quiz-item__title i {
        color: var(--theme);
    }
    .lmsout-cd-quiz-item__sub {
        font-size: 11px;
        color: #64748b;
        margin-top: 2px;
        padding-left: 20px;
    }
    .lmsout-cd-quiz-item__lock {
        font-size: 11px;
        color: #94a3b8;
        white-space: nowrap;
        display: inline-flex;
        align-items: center;
        gap: 5px;
    }

    /* Instructor Card */
    .lmsout-cd-instructor {
        display: flex;
        align-items: flex-start;
        gap: 16px;
    }
    .lmsout-cd-instructor__avatar {
        width: 56px;
        height: 56px;
        border-radius: 50%;
        object-fit: cover;
        border: 2px solid var(--theme);
        padding: 2px;
        flex-shrink: 0;
    }
    .lmsout-cd-instructor__initials {
        width: 56px;
        height: 56px;
        border-radius: 50%;
        background: var(--theme);
        color: #ffffff;
        font-size: 18px;
        font-weight: 700;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }
    .lmsout-cd-instructor__name {
        font-size: 14.5px;
        font-weight: 700;
        color: var(--theme);
        margin: 0 0 2px;
        text-decoration: none;
        display: inline-block;
    }
    .lmsout-cd-instructor__role {
        font-size: 12px;
        color: #64748b;
        margin-bottom: 6px;
    }
    .lmsout-cd-instructor__bio {
        font-size: 12.5px;
        color: #475569;
        line-height: 1.55;
        margin: 0;
    }

    /* Student Reviews List */
    .lmsout-cd-reviews-list {
        display: flex;
        flex-direction: column;
    }
    .lmsout-cd-review-item {
        display: flex;
        align-items: flex-start;
        gap: 12px;
        padding: 14px 0;
        border-bottom: 1px solid #f1f5f9;
    }
    .lmsout-cd-review-item:first-child {
        padding-top: 2px;
    }
    .lmsout-cd-review-item:last-child {
        border-bottom: 0;
        padding-bottom: 0;
    }
    .lmsout-cd-review-item__avatar {
        width: 36px;
        height: 36px;
        border-radius: 50%;
        object-fit: cover;
        flex-shrink: 0;
    }
    .lmsout-cd-review-item__initials {
        width: 36px;
        height: 36px;
        border-radius: 50%;
        color: #ffffff;
        font-size: 12px;
        font-weight: 700;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }
    .lmsout-cd-review-item__top {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 6px;
        margin-bottom: 3px;
    }
    .lmsout-cd-review-item__name {
        font-size: 13px;
        font-weight: 700;
        color: #0f172a;
    }
    .lmsout-cd-review-item__stars {
        display: inline-flex;
        align-items: center;
        gap: 1px;
        font-size: 10.5px;
    }
    .lmsout-cd-review-item__stars .is-gold {
        color: #f59e0b;
    }
    .lmsout-cd-review-item__stars .is-muted {
        color: #e2e8f0;
    }
    .lmsout-cd-review-item__date {
        font-size: 11px;
        color: #94a3b8;
    }
    .lmsout-cd-review-item__comment {
        font-size: 12.5px;
        color: #475569;
        line-height: 1.5;
        margin: 0;
    }

    /* 3. Right Sticky Purchase Sidebar Card */
    .lmsout-cd-sidebar {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        padding: 16px 18px;
        box-shadow: 0 6px 20px rgba(15, 23, 42, 0.05);
        position: sticky;
        top: 84px;
    }
    .lmsout-cd-sidebar__price-row {
        display: flex;
        align-items: baseline;
        gap: 8px;
        margin-bottom: 4px;
    }
    .lmsout-cd-sidebar__price {
        font-size: 24px;
        font-weight: 800;
        color: var(--theme);
        line-height: 1.15;
    }
    .lmsout-cd-sidebar__price.is-free {
        color: #059669;
    }
    .lmsout-cd-sidebar__price-old {
        font-size: 14px;
        color: #94a3b8;
        text-decoration: line-through;
        font-weight: 500;
    }
    .lmsout-cd-sidebar__subnote {
        font-size: 11.5px;
        color: #64748b;
        margin-bottom: 14px;
        display: flex;
        align-items: center;
        gap: 5px;
    }
    .lmsout-cd-sidebar__btn-primary {
        width: 100%;
        height: 42px;
        border-radius: 10px;
        background: var(--theme);
        color: #ffffff;
        border: 0;
        font-size: 13.5px;
        font-weight: 700;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        text-decoration: none;
        margin-bottom: 10px;
        transition: opacity 0.15s ease;
    }
    .lmsout-cd-sidebar__btn-primary:hover {
        opacity: 0.93;
        color: #ffffff;
    }
    .lmsout-cd-sidebar__btn-outline {
        width: 100%;
        height: 38px;
        border-radius: 10px;
        background: #ffffff;
        color: var(--theme);
        border: 1.5px solid #cbd5e1;
        font-size: 12.5px;
        font-weight: 600;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 7px;
        text-decoration: none;
        margin-bottom: 14px;
        cursor: pointer;
        transition: border-color 0.15s ease, background-color 0.15s ease;
    }
    .lmsout-cd-sidebar__btn-outline:hover {
        border-color: var(--theme);
        background: rgba(1, 59, 166, 0.03);
        color: var(--theme);
    }
    .lmsout-cd-sidebar__sub-box {
        background: rgba(1, 59, 166, 0.06);
        border: 1px solid rgba(1, 59, 166, 0.18);
        border-radius: 10px;
        padding: 11px 13px;
        font-size: 11.5px;
        color: #334155;
        line-height: 1.45;
        margin-bottom: 12px;
    }
    .lmsout-cd-sidebar__sub-badge {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        background: var(--theme);
        color: #ffffff;
        font-size: 10px;
        font-weight: 600;
        padding: 2px 8px;
        border-radius: 999px;
        margin-right: 4px;
    }
    .lmsout-cd-sidebar__sub-box a {
        color: var(--theme);
        font-weight: 700;
        text-decoration: underline;
    }
    .lmsout-cd-sidebar__gift {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        font-size: 12px;
        font-weight: 600;
        color: var(--theme);
        text-decoration: underline;
        margin-bottom: 16px;
    }
    .lmsout-cd-sidebar__divider {
        border-top: 1px solid #f1f5f9;
        margin: 0 0 14px;
    }
    .lmsout-cd-sidebar__includes-title {
        font-size: 10.5px;
        font-weight: 700;
        letter-spacing: 0.07em;
        text-transform: uppercase;
        color: #64748b;
        margin-bottom: 10px;
    }
    .lmsout-cd-sidebar__includes-list {
        list-style: none;
        padding: 0;
        margin: 0;
        display: flex;
        flex-direction: column;
        gap: 8px;
    }
    .lmsout-cd-sidebar__includes-list li {
        display: flex;
        align-items: center;
        gap: 9px;
        font-size: 12.5px;
        color: #475569;
    }
    .lmsout-cd-sidebar__includes-list li i {
        width: 16px;
        text-align: center;
        color: #64748b;
        font-size: 12px;
    }

    /* 4. Related Courses Section & Cards */
    .lmsout-cd-related {
        margin-top: 36px;
    }
    .lmsout-cd-related__eyebrow {
        font-size: 10.5px;
        font-weight: 700;
        letter-spacing: 0.08em;
        text-transform: uppercase;
        color: var(--theme);
        margin-bottom: 3px;
    }
    .lmsout-cd-related__title {
        font-size: 20px;
        font-weight: 800;
        color: #0f172a;
        margin: 0 0 18px;
    }

    /* Course Catalog Card Styles for Related Courses */
    .lmsout-catalog-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        overflow: hidden;
        display: flex;
        flex-direction: column;
        height: 100%;
        box-shadow: 0 2px 8px rgba(15, 23, 42, 0.04);
        transition: transform 0.2s ease, box-shadow 0.2s ease;
    }
    .lmsout-catalog-card:hover {
        transform: translateY(-3px);
        box-shadow: 0 12px 24px rgba(15, 23, 42, 0.08);
    }
    .lmsout-catalog-card__thumb {
        position: relative;
        height: 175px;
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
    }
    .lmsout-catalog-card__badges-tl {
        position: absolute;
        top: 10px;
        left: 10px;
        right: 64px;
        display: flex;
        flex-wrap: wrap;
        gap: 5px;
        z-index: 2;
        pointer-events: none;
    }
    .lmsout-catalog-card__badge-cat {
        background: rgba(255, 255, 255, 0.96);
        color: #0f172a;
        font-size: 10.5px;
        font-weight: 700;
        padding: 3px 10px;
        border-radius: 999px;
    }
    .lmsout-catalog-card__badge-sub {
        background: var(--theme);
        color: #ffffff;
        font-size: 10px;
        font-weight: 600;
        padding: 3px 9px;
        border-radius: 999px;
        display: inline-flex;
        align-items: center;
        gap: 4px;
    }
    .lmsout-catalog-card__badges-tr {
        position: absolute;
        top: 10px;
        right: 10px;
        z-index: 2;
    }
    .lmsout-catalog-card__badge-free {
        background: #10b981;
        color: #ffffff;
        font-size: 10.5px;
        font-weight: 700;
        padding: 3px 9px;
        border-radius: 999px;
    }
    .lmsout-catalog-card__badge-discount {
        background: #ef4444;
        color: #ffffff;
        font-size: 10.5px;
        font-weight: 700;
        padding: 3px 9px;
        border-radius: 999px;
    }
    .lmsout-catalog-card__wish-btn {
        position: absolute;
        bottom: 10px;
        left: 10px;
        width: 28px;
        height: 28px;
        border-radius: 50%;
        background: rgba(255, 255, 255, 0.95);
        color: #0f172a;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 11px;
        text-decoration: none;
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
        margin-bottom: 7px;
    }
    .lmsout-catalog-card__stars {
        display: inline-flex;
        align-items: center;
        gap: 2px;
        font-size: 11px;
    }
    .lmsout-catalog-card__stars .is-filled { color: #f59e0b; }
    .lmsout-catalog-card__stars .is-empty { color: #e2e8f0; }
    .lmsout-catalog-card__rating-num {
        font-size: 12px;
        font-weight: 700;
        color: #334155;
        margin-left: 4px;
    }
    .lmsout-catalog-card__students {
        font-size: 11.5px;
        color: #64748b;
    }
    .lmsout-catalog-card__title {
        font-size: 14.5px;
        font-weight: 700;
        line-height: 1.38;
        margin: 0 0 9px;
        color: #0f172a;
        display: -webkit-box;
        -webkit-line-clamp: 2;
        -webkit-box-orient: vertical;
        overflow: hidden;
        min-height: 40px;
    }
    .lmsout-catalog-card__title a {
        color: inherit;
        text-decoration: none;
    }
    .lmsout-catalog-card__instructor {
        display: flex;
        align-items: center;
        gap: 7px;
        margin-bottom: 10px;
    }
    .lmsout-catalog-card__avatar {
        width: 20px;
        height: 20px;
        border-radius: 50%;
        object-fit: cover;
    }
    .lmsout-catalog-card__avatar-initials {
        width: 20px;
        height: 20px;
        border-radius: 50%;
        background: var(--theme);
        color: #ffffff;
        font-size: 9px;
        font-weight: 700;
        display: inline-flex;
        align-items: center;
        justify-content: center;
    }
    .lmsout-catalog-card__instructor-name {
        font-size: 12px;
        color: #64748b;
    }
    .lmsout-catalog-card__meta {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 10px;
        font-size: 11.5px;
        color: #64748b;
        padding-bottom: 12px;
        margin-bottom: 12px;
        border-bottom: 1px solid #f1f5f9;
    }
    .lmsout-catalog-card__footer {
        margin-top: auto;
        display: flex;
        align-items: flex-end;
        justify-content: space-between;
        gap: 8px;
    }
    .lmsout-catalog-card__sub-note {
        font-size: 10.5px;
        font-weight: 600;
        color: #059669;
        margin-bottom: 3px;
    }
    .lmsout-catalog-card__price-row {
        display: flex;
        align-items: baseline;
        gap: 6px;
    }
    .lmsout-catalog-card__price {
        font-size: 16px;
        font-weight: 800;
        color: #0f172a;
    }
    .lmsout-catalog-card__price.is-free {
        color: #059669;
    }
    .lmsout-catalog-card__price-old {
        font-size: 12px;
        color: #94a3b8;
        text-decoration: line-through;
    }
    .lmsout-catalog-card__view-btn {
        border: 1.5px solid var(--theme);
        background: #ffffff;
        color: var(--theme);
        border-radius: 8px;
        padding: 5px 15px;
        font-size: 12px;
        font-weight: 600;
        text-decoration: none;
    }
    .lmsout-catalog-card__view-btn:hover {
        background: var(--theme);
        color: #ffffff;
    }

    /* Bottom Newsletter Strip */
    .lmsout-newsletter-strip {
        background: #0b0f19;
        padding: 36px 0 12px;
    }
    .lmsout-newsletter-banner {
        background: linear-gradient(135deg, var(--theme) 0%, var(--theme-2, #228ddd) 100%);
        border-radius: 16px;
        padding: 28px 36px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 20px;
        box-shadow: 0 12px 30px rgba(1, 59, 166, 0.25);
    }
    .lmsout-newsletter-banner__title {
        font-size: 20px;
        font-weight: 800;
        color: #ffffff;
        margin: 0 0 4px;
    }
    .lmsout-newsletter-banner__desc {
        font-size: 13px;
        color: rgba(255, 255, 255, 0.85);
        margin: 0;
    }
    .lmsout-newsletter-banner__form {
        display: flex;
        align-items: center;
        gap: 10px;
        flex: 1;
        max-width: 440px;
    }
    .lmsout-newsletter-banner__input {
        flex: 1;
        height: 42px;
        border-radius: 8px;
        border: 0;
        padding: 0 14px;
        font-size: 13px;
        color: #0f172a;
        background: #ffffff;
        outline: none;
    }
    .lmsout-newsletter-banner__btn {
        height: 42px;
        padding: 0 20px;
        border-radius: 8px;
        border: 0;
        background: #ffffff;
        color: #0f172a;
        font-size: 13px;
        font-weight: 700;
        cursor: pointer;
    }
</style>
@endpush

@section('content')
    @php
        $displayRating = $totalReviews > 0 ? (float) $averageRating : 0.0;
        $roundedRating = (int) round($displayRating);
        $studentsCount = (int) ($course->students_count ?? 0);

        $hours = intdiv((int) $totalDuration, 60);
        $minutes = ((int) $totalDuration) % 60;
        $computedDuration = ((int) $totalDuration) > 0
            ? trim(($hours > 0 ? $hours . 'h ' : '') . ($minutes > 0 ? $minutes . 'm' : ''))
            : 'Self-paced';
        $formattedDuration = filled($course->duration_label) ? (string) $course->duration_label : $computedDuration;

        $instructorName = $course->instructor->name ?? __('frontend.unknown_instructor');
        $instructorInitials = collect(explode(' ', trim($instructorName)))
            ->filter()
            ->map(fn($part) => mb_strtoupper(mb_substr($part, 0, 1)))
            ->take(2)
            ->implode('');

        $isFree = $course->pricing_model === 'free' || ((float) ($course->regular_price ?? 0) <= 0 && (float) ($course->sale_price ?? 0) <= 0);
        $hasDiscount = !$isFree && $course->sale_price !== null && (float) $course->sale_price > 0 && (float) $course->regular_price > (float) $course->sale_price;

        $objectivesList = [];
        if (!empty($course->objectives)) {
            $objectivesList = array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', strip_tags($course->objectives)))));
        }

        $requirementsList = [];
        if (!empty($course->requirements)) {
            $requirementsList = array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', strip_tags($course->requirements)))));
        }

        $allQuizzes = $course->topics->flatMap(fn($topic) => $topic->quizzes ?? collect());
        $allAssignments = $course->topics->flatMap(fn($topic) => $topic->assignments ?? collect());
        $courseFaqs = $course->relationLoaded('faqs') ? $course->faqs : collect();
        $firstPreviewLesson = $course->topics->flatMap(fn($topic) => $topic->lessons ?? collect())->first(fn($l) => $l->is_preview && ($l->video_url || $l->video_path));
        $avatarPalette = ['#013ba6', '#0d9488', '#7c3aed', '#0284c7', '#db2777', '#ea580c'];
    @endphp

    <div class="lmsout-cd-page">
        <!-- 1. Compact Header Strip (Zero Giant Hero) -->
        <section class="lmsout-cd-hero">
            <div class="container">
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                    <div class="d-flex flex-wrap align-items-center gap-2 min-w-0">
                        @if($course->category)
                            <a href="{{ route('courses', ['category' => $course->category]) }}" class="lmsout-cd-hero__cat-pill">
                                <i class="fa-solid fa-tag"></i> {{ $course->category }}
                            </a>
                        @endif
                        @if($course->subcategoryRelation)
                            <a href="{{ route('courses', ['subcategory' => $course->subcategoryRelation->id]) }}" class="lmsout-cd-hero__cat-pill">
                                <i class="fa-solid fa-folder-tree"></i> {{ $course->subcategoryRelation->name }}
                            </a>
                        @endif
                        <h1 class="lmsout-cd-hero__title">
                            {{ $course->title }}
                            @if($course->is_live_course)
                                <span class="badge bg-danger ms-1" style="font-size: 11px; vertical-align: middle;">
                                    <i class="fas fa-broadcast-tower me-1"></i> {{ __('frontend.live') }}
                                </span>
                            @endif
                        </h1>
                    </div>

                    <div class="lmsout-cd-hero__author">
                        @if(!empty($course->instructor->avatar))
                            <img src="{{ $course->instructor->profile_photo_url }}" alt="{{ $instructorName }}" class="lmsout-cd-hero__author-avatar">
                        @else
                            <span class="lmsout-cd-hero__author-initials">{{ $instructorInitials ?: 'IN' }}</span>
                        @endif
                        <span>By <strong>{{ $instructorName }}</strong></span>
                    </div>
                </div>

                <div class="lmsout-cd-hero__meta">
                    <span class="lmsout-cd-hero__rating">
                        @for($i = 1; $i <= 5; $i++)
                            <i class="fa-solid fa-star {{ $i <= $roundedRating ? 'is-gold' : 'is-muted' }}"></i>
                        @endfor
                        <span class="lmsout-cd-hero__rating-text">
                            {{ number_format($displayRating, 1) }} ({{ $totalReviews }})
                        </span>
                    </span>

                    <span class="lmsout-cd-hero__pill">
                        <i class="fa-solid fa-user-group"></i> {{ $studentsCount }} {{ $studentsCount === 1 ? 'student' : 'students' }}
                    </span>

                    <span class="lmsout-cd-hero__pill">
                        <i class="fa-solid fa-signal"></i> {{ ucfirst($course->difficulty ?? 'Beginner') }}
                    </span>

                    <span class="lmsout-cd-hero__pill">
                        <i class="fa-solid fa-globe"></i> {{ strtoupper(substr($course->language ?? 'EN', 0, 2)) }}
                    </span>

                    <span class="lmsout-cd-hero__pill">
                        <i class="fa-regular fa-clock"></i> {{ $formattedDuration }}
                    </span>
                </div>
            </div>
        </section>

        <!-- 2. Main Two-Column Above-The-Fold Workspace -->
        <section class="lmsout-cd-body">
            <div class="container">
                <div class="row g-3 align-items-start">
                    <!-- Left Column: Compact Video Player + Unified Native Tabbed Card -->
                    <div class="col-lg-8">
                        @php
                            $firstPreviewUrl = '';
                            if ($firstPreviewLesson) {
                                $previewDescriptor = in_array($firstPreviewLesson->video_type, ['upload', 'rustfs'], true)
                                    ? app(\App\Services\RustFsMediaService::class)->getLessonPlaybackDescriptor($firstPreviewLesson)
                                    : ['url' => $firstPreviewLesson->video_url];
                                $candidateUrl = (string) ($previewDescriptor['url'] ?? '');
                                if ($candidateUrl !== '' && !preg_match('/(youtube\.com|youtu\.be|vimeo\.com)/i', $candidateUrl)) {
                                    $firstPreviewUrl = $candidateUrl;
                                }
                            }
                        @endphp
                        @include('courses.partials.native-out-player', [
                            'course' => $course,
                            'firstPreviewUrl' => $firstPreviewUrl,
                            'isEmbedMode' => false,
                            'autoPlay' => false,
                        ])

                        <!-- Unified Compact Native Tabbed Details Card -->
                        <div class="lmsout-cd-tabs-card" id="courseDetailsWorkspace">
                            <div class="lmsout-cd-tabs-header">
                                <ul class="nav lmsout-cd-tabs-nav" id="courseDetailsTabs" role="tablist">
                                    <li class="nav-item" role="presentation">
                                        <button class="nav-link active" id="cdTabOverviewBtn" data-bs-toggle="tab" data-bs-target="#cdPaneOverview" type="button" role="tab" aria-controls="cdPaneOverview" aria-selected="true">
                                            <i class="fa-solid fa-circle-info"></i> Overview
                                        </button>
                                    </li>
                                    <li class="nav-item" role="presentation">
                                        <button class="nav-link" id="cdTabCurriculumBtn" data-bs-toggle="tab" data-bs-target="#cdPaneCurriculum" type="button" role="tab" aria-controls="cdPaneCurriculum" aria-selected="false">
                                            <i class="fa-solid fa-layer-group"></i> Course Content
                                            <span class="badge bg-secondary bg-opacity-25 text-dark rounded-pill ms-1" style="font-size:10px;">{{ $lessonCount }}</span>
                                        </button>
                                    </li>
                                    <li class="nav-item" role="presentation">
                                        <button class="nav-link" id="cdTabInstructorBtn" data-bs-toggle="tab" data-bs-target="#cdPaneInstructor" type="button" role="tab" aria-controls="cdPaneInstructor" aria-selected="false">
                                            <i class="fa-solid fa-chalkboard-user"></i> {{ __('frontend.instructor') }}
                                        </button>
                                    </li>
                                    <li class="nav-item" role="presentation">
                                        <button class="nav-link" id="cdTabReviewsBtn" data-bs-toggle="tab" data-bs-target="#cdPaneReviews" type="button" role="tab" aria-controls="cdPaneReviews" aria-selected="false">
                                            <i class="fa-solid fa-star"></i> Reviews
                                            <span class="badge bg-secondary bg-opacity-25 text-dark rounded-pill ms-1" style="font-size:10px;">{{ $totalReviews }}</span>
                                        </button>
                                    </li>
                                </ul>
                            </div>

                            <div class="tab-content lmsout-cd-tabs-body" id="courseDetailsTabContent">
                                <!-- Tab 1: Overview (Learn + Requirements + Description in one compact panel) -->
                                <div class="tab-pane fade show active" id="cdPaneOverview" role="tabpanel" aria-labelledby="cdTabOverviewBtn">
                                    <div class="row g-3">
                                        @if(!empty($objectivesList))
                                            <div class="col-md-6">
                                                <h2 class="lmsout-cd-compact-heading">{{ __('frontend.what_learn') }}</h2>
                                                <ul class="lmsout-cd-learn-grid" style="grid-template-columns: 1fr; gap: 6px;">
                                                    @foreach($objectivesList as $objective)
                                                        <li style="font-size: 12.5px;">
                                                            <i class="fa-solid fa-circle-check"></i>
                                                            <span>{{ $objective }}</span>
                                                        </li>
                                                    @endforeach
                                                </ul>
                                            </div>
                                        @endif
                                        <div class="{{ !empty($objectivesList) ? 'col-md-6' : 'col-12' }}">
                                            @if(!empty($requirementsList))
                                                <h2 class="lmsout-cd-compact-heading">{{ __('frontend.requirements') }}</h2>
                                                <ul class="lmsout-cd-req-list mb-3" style="font-size: 12.5px;">
                                                    @foreach($requirementsList as $req)
                                                        <li>{{ $req }}</li>
                                                    @endforeach
                                                </ul>
                                            @endif
                                            <h2 class="lmsout-cd-compact-heading">{{ __('frontend.description') }}</h2>
                                            <div class="lmsout-cd-desc" style="font-size: 12.5px;">
                                                {!! $course->description ?? '<p>' . __('frontend.no_description') . '</p>' !!}
                                            </div>
                                        </div>
                                    </div>
                                    @if($courseFaqs->count() > 0)
                                        <div class="mt-4 pt-3 border-top">
                                            <h2 class="lmsout-cd-compact-heading mb-2">Frequently Asked Questions</h2>
                                            <div class="accordion accordion-flush" id="cdCourseFaqs">
                                                @foreach($courseFaqs as $faqIdx => $faq)
                                                    <div class="accordion-item border rounded mb-2">
                                                        <h3 class="accordion-header">
                                                            <button class="accordion-button collapsed py-2 px-3 small fw-semibold" type="button" data-bs-toggle="collapse" data-bs-target="#cdFaqCollapse{{ $faqIdx }}">
                                                                {{ $faq->question }}
                                                            </button>
                                                        </h3>
                                                        <div id="cdFaqCollapse{{ $faqIdx }}" class="accordion-collapse collapse" data-bs-parent="#cdCourseFaqs">
                                                            <div class="accordion-body py-2 px-3 small text-muted">
                                                                {{ $faq->answer }}
                                                            </div>
                                                        </div>
                                                    </div>
                                                @endforeach
                                            </div>
                                        </div>
                                    @endif
                                </div>

                                <!-- Tab 2: Course Content / Curriculum -->
                                <div class="tab-pane fade" id="cdPaneCurriculum" role="tabpanel" aria-labelledby="cdTabCurriculumBtn">
                                    <div id="courseContentCard">
                                        <div class="lmsout-cd-card__header mb-2">
                                            <h2 class="lmsout-cd-card__title mb-0" style="font-size: 14px;">Course Content</h2>
                                            <span class="lmsout-cd-card__summary-meta">
                                                {{ $course->topics->count() }} {{ $course->topics->count() === 1 ? 'module' : 'modules' }} &bull; {{ $lessonCount }} {{ $lessonCount === 1 ? 'lesson' : 'lessons' }} &bull; {{ $formattedDuration }}
                                            </span>
                                        </div>

                                        @php
                                            $showLockedPaidTopics = $course->topics->filter(fn ($t) => !$t->is_free && (float) $t->price > 0 && !($hasFullCourseEnrollment ?? false) && !in_array((int) $t->id, $unlockedTopicIds ?? [], true));
                                            $showFullPrice = ($course->sale_price !== null && (float) $course->sale_price > 0) ? (float) $course->sale_price : (float) ($course->regular_price ?? 0);
                                        @endphp
                                        @if($showLockedPaidTopics->count() > 0 && $showFullPrice > 0)
                                            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 p-3 mb-3 rounded-3 text-white" style="background: linear-gradient(135deg, var(--theme, #013BA6) 0%, var(--theme-2, #228DDD) 100%); box-shadow: 0 6px 16px rgba(1, 59, 166, 0.18);">
                                                <div>
                                                    <div class="fw-bold small"><i class="fa-solid fa-lock me-1" style="color: var(--theme-yellow, #F4ED2D);"></i> {{ $showLockedPaidTopics->count() }} {{ $showLockedPaidTopics->count() === 1 ? 'paid module' : 'paid modules' }} available</div>
                                                    <div style="font-size: 11.5px; color: rgba(255, 255, 255, 0.9);">Start free modules right away, unlock a single module below, or save with the full course.</div>
                                                </div>
                                                <a href="{{ route('courses.checkout', ['id' => $course->id]) }}" class="btn btn-sm fw-bold px-3" style="background: var(--theme-yellow, #F4ED2D); color: #013BA6; border-radius: 8px; font-size: 12px;">
                                                    <i class="fa-solid fa-bolt me-1"></i>Full Course ({{ currency_format($showFullPrice) }})
                                                </a>
                                            </div>
                                        @endif

                                        @if($course->topics->count() > 0)
                                            <div class="lmsout-cd-curriculum" id="courseCurriculumAccordion">
                                                @foreach($course->topics as $topicIndex => $topic)
                                                    @php
                                                        $isTopicPaid = !$topic->is_free && (float) $topic->price > 0;
                                                        $isTopicUnlocked = !$isTopicPaid || ($hasFullCourseEnrollment ?? false) || in_array((int) $topic->id, $unlockedTopicIds ?? [], true);
                                                        $firstTopicLesson = $topic->lessons->sortBy('order')->first();
                                                        $topicOpenUrl = $firstTopicLesson
                                                            ? route('student.courses.access', ['courseId' => $course->id, 'item_type' => 'lesson', 'item_id' => $firstTopicLesson->id])
                                                            : route('student.courses.access', $course->id);
                                                    @endphp
                                                    <div class="lmsout-cd-section">
                                                        <button class="lmsout-cd-section__btn {{ $topicIndex === 0 ? '' : 'collapsed' }}"
                                                                type="button"
                                                                data-bs-toggle="collapse"
                                                                data-bs-target="#cdTopicCollapse{{ $topic->id }}"
                                                                aria-expanded="{{ $topicIndex === 0 ? 'true' : 'false' }}"
                                                                aria-controls="cdTopicCollapse{{ $topic->id }}">
                                                            <span class="lmsout-cd-section__title">{{ $topic->title }}</span>
                                                            <span class="lmsout-cd-section__meta d-flex align-items-center flex-wrap gap-2">
                                                                @if($isTopicPaid && !$isTopicUnlocked)
                                                                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle" style="font-size: 11px;">
                                                                        <i class="fa-solid fa-lock me-1"></i>Paid &bull; {{ currency_format((float) $topic->price) }}
                                                                    </span>
                                                                @elseif($isTopicPaid && $isTopicUnlocked)
                                                                    <span class="badge bg-success-subtle text-success border border-success-subtle" style="font-size: 11px;">
                                                                        <i class="fa-solid fa-check me-1"></i>Unlocked
                                                                    </span>
                                                                @else
                                                                    <span class="badge bg-success-subtle text-success border border-success-subtle" style="font-size: 11px;">Free Module</span>
                                                                @endif
                                                                @if(!empty($topic->drip_days) && (int) $topic->drip_days > 0)
                                                                    <span class="badge bg-warning-subtle text-dark" style="font-size: 10.5px;"><i class="fa-regular fa-clock me-1"></i>Day {{ (int) $topic->drip_days }}</span>
                                                                @elseif(!empty($topic->drip_date))
                                                                    <span class="badge bg-warning-subtle text-dark" style="font-size: 10.5px;"><i class="fa-regular fa-calendar me-1"></i>{{ \Carbon\Carbon::parse($topic->drip_date)->format('M d') }}</span>
                                                                @endif
                                                                <span>{{ $topic->lessons->count() }} {{ $topic->lessons->count() === 1 ? 'lesson' : 'lessons' }}</span>
                                                                <i class="fa-solid fa-chevron-down lmsout-cd-section__chevron"></i>
                                                            </span>
                                                        </button>

                                                        <div id="cdTopicCollapse{{ $topic->id }}" class="collapse {{ $topicIndex === 0 ? 'show' : '' }}">
                                                            <div class="px-3 py-2 bg-light border-bottom d-flex flex-wrap align-items-center justify-content-between gap-2 small">
                                                                <span class="text-muted">
                                                                    @if($isTopicPaid && !$isTopicUnlocked)
                                                                        Unlock this module individually for <strong class="text-dark">{{ currency_format((float) $topic->price) }}</strong>
                                                                    @elseif($isTopicPaid && $isTopicUnlocked)
                                                                        <strong class="text-success"><i class="fa-solid fa-unlock-keyhole me-1"></i>Module Unlocked</strong> — ready to study
                                                                    @else
                                                                        This module is open as a <strong class="text-success">Free Module</strong>
                                                                    @endif
                                                                </span>
                                                                @if($isTopicPaid && !$isTopicUnlocked)
                                                                    <a href="{{ route('courses.checkout', ['id' => $course->id, 'topic_id' => $topic->id]) }}" class="btn btn-xs btn-primary py-1 px-3 fw-semibold" style="font-size: 11.5px;">
                                                                        <i class="fa-solid fa-lock-open me-1"></i>Unlock Module ({{ currency_format((float) $topic->price) }})
                                                                    </a>
                                                                @elseif(Auth::check() && Auth::user()->role === 'student')
                                                                    <a href="{{ $topicOpenUrl }}" class="btn btn-xs btn-outline-success py-1 px-3 fw-semibold" style="font-size: 11.5px;">
                                                                        <i class="fa-solid fa-play me-1"></i>{{ $isTopicPaid ? 'Open Module' : 'Start Free Module' }}
                                                                    </a>
                                                                @else
                                                                    <a href="{{ route('courses.checkout', ['id' => $course->id, 'topic_id' => $topic->id]) }}" class="btn btn-xs btn-outline-primary py-1 px-3 fw-semibold" style="font-size: 11.5px;">
                                                                        Enroll Free Module
                                                                    </a>
                                                                @endif
                                                            </div>
                                                            <ul class="lmsout-cd-lessons">
                                                                @foreach($topic->lessons as $lessonIdx => $lesson)
                                                                    @php
                                                                        $previewMediaUrl = in_array($lesson->video_type, ['upload', 'rustfs'], true)
                                                                            ? (app(\App\Services\RustFsMediaService::class)->getLessonPlaybackDescriptor($lesson)['url'] ?? '')
                                                                            : ($lesson->video_type === 'url' ? (string) $lesson->getRawOriginal('video_url') : '');
                                                                        $canPlayPreview = $lesson->is_preview && $previewMediaUrl !== '' && !preg_match('/(youtube\.com|youtu\.be|vimeo\.com)/i', $previewMediaUrl);
                                                                        $lessonMins = max(0, (int) ($lesson->duration ?? 0));
                                                                        $isLessonFreeOrUnlocked = $isTopicUnlocked || $lesson->is_preview || $lesson->is_free;
                                                                    @endphp
                                                                    <li class="lmsout-cd-lesson-item">
                                                                        <div class="lmsout-cd-lesson-item__left">
                                                                            @if($isLessonFreeOrUnlocked)
                                                                                <i class="fa-regular fa-circle-play lmsout-cd-lesson-item__icon-play"></i>
                                                                            @else
                                                                                <i class="fa-solid fa-lock lmsout-cd-lesson-item__icon-lock"></i>
                                                                            @endif

                                                                            @if($canPlayPreview)
                                                                                <a href="javascript:void(0)"
                                                                                   class="lmsout-cd-lesson-item__name lesson-preview-play"
                                                                                   data-video-type="{{ $lesson->video_type }}"
                                                                                   data-video-url="{{ $previewMediaUrl }}"
                                                                                   data-lesson-title="{{ $lesson->title }}">
                                                                                    {{ $lesson->title }}
                                                                                </a>
                                                                            @else
                                                                                <span class="lmsout-cd-lesson-item__name">{{ $lesson->title }}</span>
                                                                            @endif

                                                                            @if($lesson->is_preview || ($isTopicPaid && $lesson->is_free))
                                                                                <span class="lmsout-cd-lesson-item__preview-badge">Free Preview</span>
                                                                            @endif
                                                                        </div>

                                                                        @if($lessonMins > 0)
                                                                            <span class="lmsout-cd-lesson-item__duration">{{ $lessonMins }}m</span>
                                                                        @endif
                                                                    </li>
                                                                @endforeach
                                                            </ul>
                                                        </div>
                                                    </div>
                                                @endforeach
                                            </div>

                                            @if($allQuizzes->count() > 0)
                                                <div class="lmsout-cd-quiz-box mt-2">
                                                    <div class="lmsout-cd-quiz-box__heading">Quizzes ({{ $allQuizzes->count() }})</div>
                                                    @foreach($allQuizzes as $quiz)
                                                        <div class="lmsout-cd-quiz-item">
                                                            <div>
                                                                <div class="lmsout-cd-quiz-item__title">
                                                                    <i class="fa-regular fa-circle-question"></i>
                                                                    <span>{{ $course->title }} — {{ $quiz->title }}</span>
                                                                </div>
                                                                <div class="lmsout-cd-quiz-item__sub">
                                                                    @php $qCount = ($quiz->questions && $quiz->questions->count() > 0) ? $quiz->questions->count() : (int) ($quiz->random_questions_count ?? 0); @endphp
                                                                    Passing score: {{ $quiz->passing_score ?? 70 }}%{{ $qCount > 0 ? ' • ' . $qCount . ' questions' : '' }}
                                                                </div>
                                                            </div>
                                                            <span class="lmsout-cd-quiz-item__lock">
                                                                <i class="fa-solid fa-lock"></i> Enroll to unlock
                                                            </span>
                                                        </div>
                                                    @endforeach
                                                </div>
                                            @endif

                                            @if($allAssignments->count() > 0)
                                                <div class="lmsout-cd-quiz-box mt-2">
                                                    <div class="lmsout-cd-quiz-box__heading">Assignments ({{ $allAssignments->count() }})</div>
                                                    @foreach($allAssignments as $assignment)
                                                        <div class="lmsout-cd-quiz-item">
                                                            <div>
                                                                <div class="lmsout-cd-quiz-item__title">
                                                                    <i class="fa-regular fa-file-lines"></i>
                                                                    <span>{{ $assignment->title }}</span>
                                                                </div>
                                                                <div class="lmsout-cd-quiz-item__sub">
                                                                    Max score: {{ $assignment->max_score ?? 100 }} pts
                                                                </div>
                                                            </div>
                                                            <span class="lmsout-cd-quiz-item__lock">
                                                                <i class="fa-solid fa-lock"></i> Enroll to unlock
                                                            </span>
                                                        </div>
                                                    @endforeach
                                                </div>
                                            @endif
                                        @else
                                            <p class="text-muted small mb-0">{{ __('frontend.no_curriculum') }}</p>
                                        @endif
                                    </div>
                                </div>

                                <!-- Tab 3: Instructor -->
                                <div class="tab-pane fade" id="cdPaneInstructor" role="tabpanel" aria-labelledby="cdTabInstructorBtn">
                                    @if($course->instructor)
                                        <div class="lmsout-cd-instructor">
                                            @if(!empty($course->instructor->avatar))
                                                <img src="{{ $course->instructor->profile_photo_url }}" alt="{{ $instructorName }}" class="lmsout-cd-instructor__avatar">
                                            @else
                                                <span class="lmsout-cd-instructor__initials">{{ $instructorInitials ?: 'IN' }}</span>
                                            @endif
                                            <div>
                                                <a href="{{ route('instructors.show', $course->instructor->id) }}" class="lmsout-cd-instructor__name">
                                                    {{ $instructorName }}
                                                </a>
                                                <div class="lmsout-cd-instructor__role">
                                                    {{ $course->instructor->specialization ?? 'Senior Instructor & Subject Matter Expert' }}
                                                </div>
                                                <p class="lmsout-cd-instructor__bio mb-0">
                                                    {{ $course->instructor->bio ?: __('frontend.instr_fallback_bio') }}
                                                </p>
                                            </div>
                                        </div>
                                    @else
                                        <p class="text-muted small mb-0">{{ __('frontend.instr_not_available') }}</p>
                                    @endif
                                </div>

                                <!-- Tab 4: Student Reviews -->
                                <div class="tab-pane fade" id="cdPaneReviews" role="tabpanel" aria-labelledby="cdTabReviewsBtn">
                                    <h2 class="lmsout-cd-compact-heading">Student Reviews</h2>
                                    @if($totalReviews > 0)
                                        <div class="lmsout-cd-reviews-list">
                                            @foreach($reviews as $revIdx => $review)
                                                @php
                                                    $revUserName = $review->user->name ?? 'Student';
                                                    $revInitials = collect(explode(' ', trim($revUserName)))
                                                        ->filter()
                                                        ->map(fn($part) => mb_strtoupper(mb_substr($part, 0, 1)))
                                                        ->take(2)
                                                        ->implode('');
                                                    $bgColor = $avatarPalette[$revIdx % count($avatarPalette)];
                                                @endphp
                                                <div class="lmsout-cd-review-item">
                                                    @if(!empty($review->user->avatar))
                                                        <img src="{{ $review->user->profile_photo_url }}" alt="{{ $revUserName }}" class="lmsout-cd-review-item__avatar">
                                                    @else
                                                        <span class="lmsout-cd-review-item__initials" style="background: {{ $bgColor }};">
                                                            {{ $revInitials ?: 'ST' }}
                                                        </span>
                                                    @endif
                                                    <div class="flex-grow-1">
                                                        <div class="lmsout-cd-review-item__top">
                                                            <span class="lmsout-cd-review-item__name">{{ $revUserName }}</span>
                                                            <span class="lmsout-cd-review-item__stars">
                                                                @for($s = 1; $s <= 5; $s++)
                                                                    <i class="fa-solid fa-star {{ $s <= $review->rating ? 'is-gold' : 'is-muted' }}"></i>
                                                                @endfor
                                                            </span>
                                                            <span class="lmsout-cd-review-item__date">{{ $review->created_at->diffForHumans() }}</span>
                                                        </div>
                                                        @if($review->comment)
                                                            <p class="lmsout-cd-review-item__comment">{{ $review->comment }}</p>
                                                        @endif

                                                        @if($review->replies && $review->replies->where('is_instructor', true)->count() > 0)
                                                            @foreach($review->replies->where('is_instructor', true) as $reply)
                                                                <div class="mt-2 p-2 rounded" style="background: #f8fafc; border-left: 3px solid var(--theme);">
                                                                    <div class="small fw-bold" style="color: var(--theme);">
                                                                        <i class="fa-solid fa-chalkboard-user me-1"></i> {{ __('frontend.instr_response') }}
                                                                    </div>
                                                                    <p class="small text-muted mb-0 mt-1">{{ $reply->reply }}</p>
                                                                </div>
                                                            @endforeach
                                                        @endif
                                                    </div>
                                                </div>
                                            @endforeach
                                        </div>
                                    @else
                                        <p class="text-muted small mb-0">{{ __('frontend.no_reviews_yet') }}</p>
                                    @endif

                                    @if($canReview && !$userReview)
                                        <div class="mt-3 pt-3 border-top">
                                            <h5 class="fw-bold mb-2" style="font-size: 13px;">{{ __('frontend.write_review') }}</h5>
                                            <form action="{{ route('courses.reviews.store', $course->id) }}" method="POST" id="reviewForm">
                                                @csrf
                                                <div class="mb-2">
                                                    <div class="rating-input" style="display: flex; gap: 5px; font-size: 20px; cursor: pointer;">
                                                        @for($i = 1; $i <= 5; $i++)
                                                            <i class="fas fa-star rating-star" data-rating="{{ $i }}" style="color: #cbd5e1; transition: color 0.2s;"></i>
                                                        @endfor
                                                    </div>
                                                    <input type="hidden" name="rating" id="ratingInput" value="" required>
                                                    <small class="text-danger d-none" id="ratingError">{{ __('frontend.select_rating_error') }}</small>
                                                </div>
                                                <div class="mb-2">
                                                    <textarea name="comment" id="comment" class="form-control form-control-sm" rows="2" placeholder="{{ __('frontend.share_experience') }}"></textarea>
                                                </div>
                                                <button type="submit" class="lmsout-cd-sidebar__btn-primary" style="width: auto; padding: 0 18px; height: 34px; font-size: 12.5px;">
                                                    <i class="fa-solid fa-paper-plane"></i> {{ __('frontend.submit_review') }}
                                                </button>
                                            </form>
                                        </div>
                                    @elseif($canReview && $userReview)
                                        <div class="mt-3 pt-3 border-top">
                                            <h5 class="fw-bold mb-2" style="font-size: 13px;">{{ __('frontend.your_review') }}</h5>
                                            <form action="{{ route('courses.reviews.update', [$course->id, $userReview->id]) }}" method="POST" id="reviewForm">
                                                @csrf
                                                @method('PUT')
                                                <div class="mb-2">
                                                    <div class="rating-input" style="display: flex; gap: 5px; font-size: 20px; cursor: pointer;">
                                                        @for($i = 1; $i <= 5; $i++)
                                                            <i class="fas fa-star rating-star" data-rating="{{ $i }}" style="color: {{ $i <= $userReview->rating ? '#f59e0b' : '#cbd5e1' }}; transition: color 0.2s;"></i>
                                                        @endfor
                                                    </div>
                                                    <input type="hidden" name="rating" id="ratingInput" value="{{ $userReview->rating }}" required>
                                                </div>
                                                <div class="mb-2">
                                                    <textarea name="comment" id="comment" class="form-control form-control-sm" rows="2">{{ $userReview->comment }}</textarea>
                                                </div>
                                                <button type="submit" class="lmsout-cd-sidebar__btn-primary" style="width: auto; padding: 0 18px; height: 34px; font-size: 12.5px;">
                                                    <i class="fa-solid fa-save"></i> {{ __('frontend.update_review') }}
                                                </button>
                                            </form>
                                        </div>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Right Column: Sticky Purchase & Includes Sidebar -->
                    <div class="col-lg-4">
                        <aside class="lmsout-cd-sidebar">
                            <div class="lmsout-cd-sidebar__price-row">
                                @if($isFree)
                                    <span class="lmsout-cd-sidebar__price is-free">{{ __('frontend.free') }}</span>
                                @elseif($hasDiscount)
                                    <span class="lmsout-cd-sidebar__price">{{ $course->formatPrice($course->sale_price, 2, 'symbol') }}</span>
                                    <span class="lmsout-cd-sidebar__price-old">{{ $course->formatPrice($course->regular_price, 2, 'symbol') }}</span>
                                @else
                                    <span class="lmsout-cd-sidebar__price">{{ $course->formatPrice($course->regular_price, 2, 'symbol') }}</span>
                                @endif
                            </div>

                            <div class="lmsout-cd-sidebar__subnote">
                                <i class="fa-solid fa-shield-halved"></i>
                                @if ($course->requiresApplicantForm())
                                    <span>{{ $course->isHybrid() ? 'Hybrid' : 'Face-to-Face' }} Campus &bull; Bank Transfer or Online Pay</span>
                                @else
                                    <span>Full lifetime access &bull; Instant online enrollment</span>
                                @endif
                            </div>

                            @if($isEnrolled)
                                <a href="{{ route('student.courses.access', $course->id) }}" class="lmsout-cd-sidebar__btn-primary" style="background: #10b981;">
                                    <i class="fa-solid fa-circle-check"></i> {{ __('frontend.already_enrolled') }}
                                </a>
                            @elseif($course->requiresApplicantForm())
                                <a href="{{ route('courses.apply', $course->id) }}" class="lmsout-cd-sidebar__btn-primary">
                                    <i class="fa-solid fa-file-signature"></i>
                                    Apply Now (Campus Form)
                                </a>
                            @elseif(auth()->check() && auth()->user()->role === 'student')
                                <a href="{{ route('student.courses.access', $course->id) }}" class="lmsout-cd-sidebar__btn-primary">
                                    <i class="fa-solid fa-play-circle"></i>
                                    {{ $isFree ? __('frontend.enroll_now') : 'Enroll & Access Modules' }}
                                </a>
                            @elseif(auth()->check())
                                <a href="#curriculum" class="lmsout-cd-sidebar__btn-primary">
                                    <i class="fa-solid fa-book-open"></i>
                                    Preview Course Modules
                                </a>
                            @else
                                <a href="{{ route('login', ['redirect' => route('student.courses.access', $course->id)]) }}" class="lmsout-cd-sidebar__btn-primary">
                                    <i class="fa-solid fa-play-circle"></i>
                                    {{ $isFree ? __('frontend.enroll_now') : 'Enroll & Access Modules' }}
                                </a>
                            @endif

                            <div class="d-flex align-items-center gap-2 mb-2">
                                <button type="button" class="lmsout-cd-sidebar__btn-outline mb-0 flex-grow-1" style="height: 36px; font-size: 12px;" onclick="ToastMagic?.info('Added to your wishlist!');">
                                    <i class="fa-regular fa-heart"></i> Wishlist
                                </button>
                                <a href="{{ auth()->check() ? route('courses.checkout', $course->id) : route('login', ['redirect' => route('courses.checkout', $course->id)]) }}" class="lmsout-cd-sidebar__btn-outline mb-0 flex-grow-1" style="height: 36px; font-size: 12px;">
                                    <i class="fa-solid fa-gift"></i> Gift
                                </a>
                            </div>

                            <div class="lmsout-cd-sidebar__divider" style="margin: 10px 0;"></div>

                            <div class="lmsout-cd-sidebar__includes-title" style="margin-bottom: 8px;">THIS COURSE INCLUDES</div>
                            <ul class="lmsout-cd-sidebar__includes-list" style="gap: 6px; font-size: 12px;">
                                @if($course->requiresApplicantForm())
                                    <li>
                                        <i class="fa-solid fa-chalkboard-user"></i>
                                        <span>{{ $course->isHybrid() ? 'Hybrid (Campus + Online LMS)' : 'Face-to-Face Campus Delivery' }}</span>
                                    </li>
                                    @if($course->defaultBranch)
                                        <li>
                                            <i class="fa-solid fa-location-dot"></i>
                                            <span>{{ $course->defaultBranch->name }}{{ $course->defaultVenue ? ' · ' . $course->defaultVenue->name : '' }}</span>
                                        </li>
                                    @endif
                                    <li>
                                        <i class="fa-solid fa-file-invoice-dollar"></i>
                                        <span>Official Tuition Invoice &amp; Installment Plans</span>
                                    </li>
                                    <li>
                                        <i class="fa-solid fa-clipboard-user"></i>
                                        <span>Min {{ $course->attendance_threshold ?? 75 }}% Attendance Clearance</span>
                                    </li>
                                @else
                                    <li>
                                        <i class="fa-regular fa-circle-play"></i>
                                        <span>{{ $lessonCount }} {{ $lessonCount === 1 ? 'lesson' : 'lessons' }}</span>
                                    </li>
                                    <li>
                                        <i class="fa-regular fa-clock"></i>
                                        <span>{{ $formattedDuration }} total duration</span>
                                    </li>
                                @endif
                                <li>
                                    <i class="fa-solid fa-signal"></i>
                                    <span>{{ ucfirst($course->difficulty ?? 'Beginner') }} level</span>
                                </li>
                                <li>
                                    <i class="fa-solid fa-award"></i>
                                    <span>Certificate of completion</span>
                                </li>
                            </ul>

                            @if($course->requiresApplicantForm())
                                @php
                                    $upcomingCohorts = \App\Models\CourseAssignment::withoutGlobalScope('branch')
                                        ->with(['branch:id,name', 'venue:id,name'])
                                        ->where('course_id', $course->id)
                                        ->where('status', 'active')
                                        ->orderBy('start_date')
                                        ->take(3)
                                        ->get();
                                @endphp
                                @if($upcomingCohorts->isNotEmpty())
                                    <div class="lmsout-cd-sidebar__divider"></div>
                                    <div class="lmsout-cd-sidebar__includes-title">UPCOMING COHORTS</div>
                                    <ul class="lmsout-cd-sidebar__includes-list">
                                        @foreach($upcomingCohorts as $cohort)
                                            <li>
                                                <i class="fa-regular fa-calendar"></i>
                                                <span>
                                                    {{ optional($cohort->start_date)->format('M d, Y') }}
                                                    &bull; {{ ucfirst($cohort->session) }}
                                                    @if($cohort->branch) ({{ $cohort->branch->name }}) @endif
                                                </span>
                                            </li>
                                        @endforeach
                                    </ul>
                                @endif
                            @endif
                        </aside>
                    </div>
                </div>

                <!-- 3. Related Courses Section -->
                @if(isset($relatedCourses) && $relatedCourses->count() > 0)
                    <div class="lmsout-cd-related">
                        <div class="lmsout-cd-related__eyebrow">MORE LIKE THIS</div>
                        <h2 class="lmsout-cd-related__title">Related Courses</h2>
                        <div class="row g-4">
                            @include('courses.partials.course-list', ['courses' => $relatedCourses])
                        </div>
                    </div>
                @endif
            </div>
        </section>
    </div>

    @push('scripts')
        <script src="{{ asset('assets/front/js/video.min.js') }}"></script>
        <script>
            @include('courses.partials.native-out-player-script')

            $(document).ready(function() {
                $('.rating-star').on('click', function() {
                    const rating = $(this).data('rating');
                    const container = $(this).closest('.rating-input');
                    const input = container.siblings('#ratingInput');
                    input.val(rating);

                    container.find('.rating-star').each(function() {
                        const starRating = $(this).data('rating');
                        $(this).css('color', starRating <= rating ? '#f59e0b' : '#cbd5e1');
                    });
                });
            });
        </script>
    @endpush
@endsection
