@php use Illuminate\Support\Str; @endphp
@extends('layouts.app')

@push('styles')
<style>
    /* ==========================================================================
       Home Page Redesign (Matching Modern LMS Reference Layout & Brand Palette)
       ========================================================================== */
    .lmsout-home {
        font-family: 'Plus Jakarta Sans', 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
        color: #0f172a;
        background-color: #ffffff;
    }

    /* 1. Compact Gradient Hero Strip (Above-the-fold Courses) */
    .lmsout-home-hero {
        background: linear-gradient(135deg, var(--theme) 0%, var(--theme-2, #228ddd) 100%);
        padding: 18px 0 20px;
        color: #ffffff;
        position: relative;
        overflow: hidden;
    }
    .lmsout-home-hero__eyebrow {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        background: rgba(255, 255, 255, 0.14);
        border: 1px solid rgba(255, 255, 255, 0.24);
        color: #ffffff;
        font-size: 10.5px;
        font-weight: 600;
        padding: 3px 10px;
        border-radius: 999px;
        margin-bottom: 8px;
    }
    .lmsout-home-hero__eyebrow-dot {
        width: 6px;
        height: 6px;
        border-radius: 50%;
        background: var(--theme-yellow, #f4ed2d);
    }
    .lmsout-home-hero__title {
        font-size: 24px;
        font-weight: 800;
        line-height: 1.2;
        letter-spacing: -0.02em;
        color: #ffffff;
        margin: 0 0 6px;
    }
    .lmsout-home-hero__title span {
        color: var(--theme-yellow, #f4ed2d);
        display: inline;
    }
    .lmsout-home-hero__desc {
        font-size: 12.5px;
        color: rgba(255, 255, 255, 0.88);
        line-height: 1.45;
        margin: 0;
        max-width: 540px;
    }
    .lmsout-home-hero__search {
        background: #ffffff;
        border-radius: 999px;
        padding: 4px 4px 4px 16px;
        display: flex;
        align-items: center;
        gap: 8px;
        width: 100%;
        box-shadow: 0 8px 20px rgba(0, 0, 0, 0.14);
        margin-bottom: 8px;
    }
    .lmsout-home-hero__search i {
        color: #94a3b8;
        font-size: 13px;
    }
    .lmsout-home-hero__search input {
        flex: 1;
        border: 0;
        outline: none;
        font-size: 13px;
        color: #0f172a;
        background: transparent;
        min-width: 0;
    }
    .lmsout-home-hero__search button {
        background: var(--theme);
        color: #ffffff;
        border: 0;
        border-radius: 999px;
        padding: 7px 18px;
        font-size: 12px;
        font-weight: 700;
        cursor: pointer;
        transition: opacity 0.15s ease;
    }
    .lmsout-home-hero__search button:hover {
        opacity: 0.92;
    }
    .lmsout-sidebar-stack {
        display: flex;
        flex-direction: column;
        gap: 16px;
        height: 100%;
    }
    .lmsout-sidebar-box {
        background: #ffffff;
        border: 1px solid #cbd5e1;
        border-radius: 16px;
        padding: 18px 20px;
        box-shadow: 0 2px 12px rgba(15, 23, 42, 0.04);
        flex: 1 1 auto;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
    }
    .lmsout-why-list {
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        flex: 1 1 auto;
        gap: 4px;
    }
    .lmsout-why-row {
        display: flex;
        align-items: flex-start;
        gap: 10px;
        padding: 9px 0;
        border-bottom: 1px solid #f1f5f9;
    }
    .lmsout-why-row:last-child {
        border-bottom: 0;
        padding-bottom: 0;
    }
    .lmsout-why-row__icon {
        width: 32px;
        height: 32px;
        border-radius: 8px;
        background: rgba(1, 59, 166, 0.08);
        color: var(--theme);
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 13px;
        flex-shrink: 0;
        margin-top: 2px;
    }
    .lmsout-why-row__title {
        font-size: 13px;
        font-weight: 700;
        color: #0f172a;
        margin: 0 0 2px;
    }
    .lmsout-why-row__desc {
        font-size: 11.5px;
        color: #64748b;
        line-height: 1.4;
        margin: 0;
    }
    .lmsout-wide {
        max-width: 100%;
        padding-left: 32px;
        padding-right: 32px;
    }
    @media (max-width: 991.98px) {
        .lmsout-wide { padding-left: 16px; padding-right: 16px; }
    }
    .lmsout-home-pagination nav { width: 100%; }
    .lmsout-home-pagination nav > div.d-sm-flex { width: 100%; justify-content: space-between !important; align-items: center; gap: 10px; }
    .lmsout-home-pagination nav p.small { margin-bottom: 0; }
    .lmsout-home-catalog-panel {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 16px;
        padding: 20px;
        box-shadow: 0 2px 12px rgba(15, 23, 42, 0.04);
    }
    .lmsout-home-catalog-panel .course-card,
    .lmsout-home-catalog-panel .mz-course-card,
    .lmsout-home-catalog-panel .lmsout-course-card {
        border: 1px solid #cbd5e1 !important;
        border-radius: 14px !important;
        box-shadow: 0 2px 8px rgba(15, 23, 42, 0.05) !important;
        overflow: hidden;
        height: 100%;
        background: #ffffff;
        transition: transform 0.18s ease, box-shadow 0.18s ease, border-color 0.18s ease;
    }
    .lmsout-home-catalog-panel .course-card:hover,
    .lmsout-home-catalog-panel .mz-course-card:hover,
    .lmsout-home-catalog-panel .lmsout-course-card:hover {
        border-color: var(--theme) !important;
        box-shadow: 0 10px 24px rgba(1, 59, 166, 0.12) !important;
        transform: translateY(-2px);
    }
    .lmsout-home-pagination {
        margin-top: 18px;
        padding-top: 14px;
        border-top: 1px solid #f1f5f9;
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 10px;
    }
    .lmsout-home-pagination .pagination {
        margin-bottom: 0;
        gap: 4px;
    }
    .lmsout-home-pagination .page-link {
        border-radius: 8px !important;
        font-size: 12.5px;
        font-weight: 600;
        padding: 5px 11px;
        color: #334155;
        border-color: #e2e8f0;
    }
    .lmsout-home-pagination .page-item.active .page-link {
        background-color: var(--theme);
        border-color: var(--theme);
        color: #ffffff;
    }
    .lmsout-home-hero__tags {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 6px;
        margin-bottom: 18px;
        font-size: 11.5px;
        color: rgba(255, 255, 255, 0.78);
    }
    .lmsout-home-hero__tag {
        background: rgba(255, 255, 255, 0.14);
        border: 1px solid rgba(255, 255, 255, 0.22);
        color: #ffffff;
        padding: 3px 10px;
        border-radius: 999px;
        font-size: 11px;
        font-weight: 500;
        text-decoration: none;
        transition: background-color 0.15s ease;
    }
    .lmsout-home-hero__tag:hover {
        background: rgba(255, 255, 255, 0.25);
        color: #ffffff;
    }
    .lmsout-home-hero__trust {
        display: flex;
        align-items: center;
        gap: 10px;
        margin-bottom: 20px;
    }
    .lmsout-home-hero__avatars {
        display: flex;
        align-items: center;
    }
    .lmsout-home-hero__avatar-dot {
        width: 26px;
        height: 26px;
        border-radius: 50%;
        border: 2px solid #ffffff;
        color: #ffffff;
        font-size: 10px;
        font-weight: 700;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        margin-left: -7px;
    }
    .lmsout-home-hero__avatar-dot:first-child {
        margin-left: 0;
    }
    .lmsout-home-hero__trust-text {
        font-size: 12px;
        color: rgba(255, 255, 255, 0.92);
    }
    .lmsout-home-hero__trust-stars {
        color: #fbbf24;
        font-size: 11px;
        margin-right: 4px;
    }
    .lmsout-home-hero__mini-stats {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 22px;
        padding-top: 8px;
    }
    .lmsout-home-hero__mini-stat {
        display: flex;
        align-items: center;
        gap: 8px;
        font-size: 12px;
        color: rgba(255, 255, 255, 0.85);
    }
    .lmsout-home-hero__mini-stat-icon {
        width: 28px;
        height: 28px;
        border-radius: 8px;
        background: rgba(255, 255, 255, 0.16);
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 12px;
        color: #ffffff;
    }
    .lmsout-home-hero__mini-stat strong {
        display: block;
        font-size: 13px;
        font-weight: 800;
        color: #ffffff;
        line-height: 1.1;
    }

    /* Right Hero Showcase Card */
    .lmsout-home-hero__visual {
        position: relative;
        max-width: 440px;
        margin: 0 auto;
    }
    .lmsout-home-hero__card {
        background: #ffffff;
        border-radius: 18px;
        padding: 12px;
        box-shadow: 0 24px 48px rgba(0, 0, 0, 0.25);
        transform: rotate(1.5deg);
        color: #0f172a;
    }
    .lmsout-home-hero__card-thumb {
        position: relative;
        height: 200px;
        border-radius: 12px;
        overflow: hidden;
        background: #0f172a;
        margin-bottom: 12px;
    }
    .lmsout-home-hero__card-thumb img {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }
    .lmsout-home-hero__card-play {
        position: absolute;
        top: 50%;
        left: 50%;
        transform: translate(-50%, -50%);
        width: 46px;
        height: 46px;
        border-radius: 50%;
        background: rgba(255, 255, 255, 0.95);
        color: var(--theme);
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 16px;
        box-shadow: 0 6px 18px rgba(0, 0, 0, 0.25);
        text-decoration: none;
    }
    .lmsout-home-hero__card-body {
        padding: 4px 6px 6px;
    }
    .lmsout-home-hero__card-title {
        font-size: 14.5px;
        font-weight: 700;
        color: #0f172a;
        margin: 0 0 6px;
        text-decoration: none;
        display: block;
    }
    .lmsout-home-hero__card-meta {
        display: flex;
        align-items: center;
        justify-content: space-between;
        font-size: 12px;
        color: #64748b;
    }
    .lmsout-home-hero__callout {
        position: absolute;
        background: #ffffff;
        color: #0f172a;
        border-radius: 12px;
        padding: 8px 12px;
        box-shadow: 0 10px 24px rgba(15, 23, 42, 0.18);
        display: inline-flex;
        align-items: center;
        gap: 8px;
        font-size: 11px;
        z-index: 3;
    }
    .lmsout-home-hero__callout--tr {
        top: -12px;
        right: -10px;
    }
    .lmsout-home-hero__callout--bl {
        bottom: 18px;
        left: -18px;
    }
    .lmsout-home-hero__callout--br {
        bottom: -14px;
        right: 12px;
    }
    .lmsout-home-hero__callout-icon {
        width: 26px;
        height: 26px;
        border-radius: 7px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 12px;
        flex-shrink: 0;
    }

    /* Shared Section Headers */
    .lmsout-sec {
        padding: 56px 0;
    }
    .lmsout-sec--gray {
        background-color: #f8fafc;
    }
    .lmsout-sec__eyebrow {
        display: inline-block;
        font-size: 10.5px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.08em;
        color: var(--theme);
        background: rgba(1, 59, 166, 0.08);
        padding: 3px 10px;
        border-radius: 999px;
        margin-bottom: 8px;
    }
    .lmsout-sec__title {
        font-size: 22px;
        font-weight: 800;
        color: #0f172a;
        letter-spacing: -0.02em;
        margin: 0;
    }
    .lmsout-sec__header-row {
        display: flex;
        align-items: flex-end;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 12px;
        margin-bottom: 24px;
    }
    .lmsout-sec__link {
        font-size: 12.5px;
        font-weight: 600;
        color: var(--theme);
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        gap: 5px;
    }
    .lmsout-sec__link:hover {
        text-decoration: underline;
        color: var(--theme);
    }

    /* 2. Why Learn With Us */
    .lmsout-why-card {
        background: #ffffff;
        border: 1px solid #f1f5f9;
        border-radius: 14px;
        padding: 20px;
        height: 100%;
        box-shadow: 0 2px 10px rgba(15, 23, 42, 0.02);
    }
    .lmsout-why-card__icon {
        width: 36px;
        height: 36px;
        border-radius: 9px;
        background: rgba(1, 59, 166, 0.08);
        color: var(--theme);
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 15px;
        margin-bottom: 12px;
    }
    .lmsout-why-card__title {
        font-size: 14px;
        font-weight: 700;
        color: #0f172a;
        margin: 0 0 5px;
    }
    .lmsout-why-card__desc {
        font-size: 12px;
        color: #64748b;
        line-height: 1.5;
        margin: 0;
    }

    /* 3. Explore Top Categories */
    .lmsout-cat-item {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        padding: 14px 18px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        text-decoration: none;
        transition: border-color 0.15s ease, transform 0.15s ease, box-shadow 0.15s ease;
    }
    .lmsout-cat-item:hover {
        border-color: var(--theme);
        transform: translateY(-2px);
        box-shadow: 0 6px 16px rgba(15, 23, 42, 0.05);
    }
    .lmsout-cat-item__left {
        display: flex;
        align-items: center;
        gap: 12px;
    }
    .lmsout-cat-item__icon {
        width: 38px;
        height: 38px;
        border-radius: 10px;
        background: rgba(1, 59, 166, 0.08);
        color: var(--theme);
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 15px;
        flex-shrink: 0;
    }
    .lmsout-cat-item--highlight .lmsout-cat-item__icon {
        background: var(--theme);
        color: #ffffff;
    }
    .lmsout-cat-item__name {
        font-size: 13.5px;
        font-weight: 700;
        color: #0f172a;
        margin: 0 0 2px;
    }
    .lmsout-cat-item--highlight .lmsout-cat-item__name {
        color: var(--theme);
    }
    .lmsout-cat-item__count {
        font-size: 11.5px;
        color: #94a3b8;
        margin: 0;
    }
    .lmsout-cat-item__arrow {
        font-size: 11px;
        color: #cbd5e1;
    }

    /* 4 & 5. Course Cards (Featured & Most Popular) */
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
        height: 162px;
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
    .lmsout-catalog-card__badges-tl {
        position: absolute;
        top: 10px;
        left: 10px;
        right: 58px;
        display: flex;
        flex-wrap: wrap;
        gap: 4px;
        z-index: 2;
        pointer-events: none;
    }
    .lmsout-catalog-card__badge-cat {
        background: rgba(255, 255, 255, 0.96);
        color: #0f172a;
        font-size: 10px;
        font-weight: 700;
        padding: 3px 9px;
        border-radius: 999px;
    }
    .lmsout-catalog-card__badge-sub {
        background: var(--theme);
        color: #ffffff;
        font-size: 9.5px;
        font-weight: 600;
        padding: 3px 8px;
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
        font-size: 10px;
        font-weight: 700;
        padding: 3px 8px;
        border-radius: 999px;
    }
    .lmsout-catalog-card__badge-discount {
        background: #ef4444;
        color: #ffffff;
        font-size: 10px;
        font-weight: 700;
        padding: 3px 8px;
        border-radius: 999px;
    }
    .lmsout-catalog-card__wish-btn {
        position: absolute;
        bottom: 10px;
        left: 10px;
        width: 26px;
        height: 26px;
        border-radius: 50%;
        background: rgba(255, 255, 255, 0.95);
        color: #0f172a;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 10.5px;
        text-decoration: none;
    }
    .lmsout-catalog-card__body {
        padding: 13px 14px 14px;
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
        font-size: 13.5px;
        font-weight: 700;
        line-height: 1.38;
        margin: 0 0 8px;
        color: #0f172a;
        display: -webkit-box;
        -webkit-line-clamp: 2;
        -webkit-box-orient: vertical;
        overflow: hidden;
        min-height: 38px;
    }
    .lmsout-catalog-card__title a {
        color: inherit;
        text-decoration: none;
    }
    .lmsout-catalog-card__title a:hover {
        color: var(--theme);
    }
    .lmsout-catalog-card__instructor {
        display: flex;
        align-items: center;
        gap: 6px;
        margin-bottom: 9px;
    }
    .lmsout-catalog-card__avatar {
        width: 19px;
        height: 19px;
        border-radius: 50%;
        object-fit: cover;
    }
    .lmsout-catalog-card__avatar-initials {
        width: 19px;
        height: 19px;
        border-radius: 50%;
        background: var(--theme);
        color: #ffffff;
        font-size: 8.5px;
        font-weight: 700;
        display: inline-flex;
        align-items: center;
        justify-content: center;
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
        align-items: flex-end;
        justify-content: space-between;
        gap: 6px;
    }
    .lmsout-catalog-card__sub-note {
        font-size: 10px;
        font-weight: 600;
        color: #059669;
        margin-bottom: 2px;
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
        border: 1.5px solid var(--theme);
        background: #ffffff;
        color: var(--theme);
        border-radius: 7px;
        padding: 4px 12px;
        font-size: 11.5px;
        font-weight: 600;
        text-decoration: none;
    }
    .lmsout-catalog-card__view-btn:hover {
        background: var(--theme);
        color: #ffffff;
    }

    /* 6. Trusted by learners worldwide */
    .lmsout-stats-box {
        background: #ffffff;
        border: 1px solid #f1f5f9;
        border-radius: 16px;
        padding: 28px 20px;
        box-shadow: 0 4px 20px rgba(15, 23, 42, 0.03);
    }
    .lmsout-stats-item {
        text-align: center;
        padding: 8px;
    }
    .lmsout-stats-item__icon {
        width: 36px;
        height: 36px;
        border-radius: 10px;
        background: var(--theme);
        color: #ffffff;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 14px;
        margin-bottom: 10px;
    }
    .lmsout-stats-item__num {
        font-size: 24px;
        font-weight: 800;
        color: #0f172a;
        line-height: 1.15;
        margin-bottom: 3px;
    }
    .lmsout-stats-item__label {
        font-size: 11.5px;
        color: #64748b;
        margin: 0;
    }

    /* 7. Start learning in 3 simple steps */
    .lmsout-step-item {
        text-align: center;
        padding: 10px 18px;
    }
    .lmsout-step-item__icon-wrap {
        position: relative;
        width: 48px;
        height: 48px;
        border-radius: 50%;
        background: var(--theme);
        color: #ffffff;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 17px;
        margin-bottom: 14px;
        box-shadow: 0 8px 20px rgba(1, 59, 166, 0.22);
    }
    .lmsout-step-item__num {
        position: absolute;
        top: -4px;
        right: -4px;
        width: 18px;
        height: 18px;
        border-radius: 50%;
        background: #ffffff;
        color: var(--theme);
        border: 1.5px solid var(--theme);
        font-size: 10px;
        font-weight: 800;
        display: inline-flex;
        align-items: center;
        justify-content: center;
    }
    .lmsout-step-item__title {
        font-size: 14px;
        font-weight: 700;
        color: #0f172a;
        margin: 0 0 5px;
    }
    .lmsout-step-item__desc {
        font-size: 12px;
        color: #64748b;
        line-height: 1.5;
        max-width: 260px;
        margin: 0 auto;
    }

    /* 8. Learn from top instructors (Full-Width Adaptive Grid — Zero Empty Space) */
    .lmsout-inst-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));
        gap: 16px;
        background: transparent;
        border: 0;
        box-shadow: none;
        overflow: visible;
    }
    .lmsout-inst-cell {
        background: #ffffff;
        border: 1px solid #cbd5e1;
        border-radius: 16px;
        padding: 22px 20px;
        text-align: center;
        height: 100%;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: space-between;
        box-shadow: 0 2px 10px rgba(15, 23, 42, 0.04);
        transition: transform 0.18s ease, box-shadow 0.18s ease, border-color 0.18s ease;
    }
    .lmsout-inst-cell:hover {
        border-color: var(--theme);
        box-shadow: 0 10px 24px rgba(1, 59, 166, 0.1);
        transform: translateY(-2px);
    }
    .lmsout-inst-cell__avatar {
        width: 64px;
        height: 64px;
        border-radius: 50%;
        object-fit: cover;
        border: 2.5px solid var(--theme);
        padding: 2px;
        margin-bottom: 10px;
    }
    .lmsout-inst-cell__initials {
        width: 64px;
        height: 64px;
        border-radius: 50%;
        color: #ffffff;
        font-size: 20px;
        font-weight: 800;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        margin-bottom: 10px;
        border: 2.5px solid rgba(1, 59, 166, 0.2);
    }
    .lmsout-inst-cell__name {
        font-size: 14.5px;
        font-weight: 700;
        color: #0f172a;
        text-decoration: none;
        display: block;
        margin-bottom: 3px;
    }
    .lmsout-inst-cell__name:hover {
        color: var(--theme);
    }
    .lmsout-inst-cell__role {
        font-size: 12px;
        color: #64748b;
        margin-bottom: 10px;
    }
    .lmsout-inst-cell__meta {
        font-size: 11.5px;
        font-weight: 600;
        color: #475569;
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 999px;
        padding: 4px 12px;
        display: inline-flex;
        align-items: center;
        gap: 6px;
    }

    /* 9. What learners say (Full-Width Adaptive Grid) */
    .lmsout-testi-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
        gap: 16px;
    }
    .lmsout-testi-card {
        background: #ffffff;
        border: 1px solid #cbd5e1;
        border-radius: 16px;
        padding: 20px;
        height: 100%;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        box-shadow: 0 2px 10px rgba(15, 23, 42, 0.04);
    }
    .lmsout-testi-card__top {
        display: flex;
        align-items: center;
        justify-content: space-between;
        margin-bottom: 10px;
    }
    .lmsout-testi-card__stars {
        color: #f59e0b;
        font-size: 11px;
    }
    .lmsout-testi-card__quote-icon {
        color: #e2e8f0;
        font-size: 18px;
    }
    .lmsout-testi-card__text {
        font-size: 12.5px;
        color: #475569;
        line-height: 1.6;
        margin-bottom: 16px;
    }
    .lmsout-testi-card__author {
        display: flex;
        align-items: center;
        gap: 10px;
    }
    .lmsout-testi-card__avatar {
        width: 34px;
        height: 34px;
        border-radius: 50%;
        object-fit: cover;
    }
    .lmsout-testi-card__initials {
        width: 34px;
        height: 34px;
        border-radius: 50%;
        background: var(--theme);
        color: #ffffff;
        font-size: 11px;
        font-weight: 700;
        display: inline-flex;
        align-items: center;
        justify-content: center;
    }
    .lmsout-testi-card__name {
        font-size: 12.5px;
        font-weight: 700;
        color: #0f172a;
        line-height: 1.2;
    }
    .lmsout-testi-card__course {
        font-size: 11px;
        color: #94a3b8;
    }

    /* 11. Inbox Card + Footer Newsletter */
    .lmsout-inbox-box {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        padding: 20px 24px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 16px;
    }
    .lmsout-inbox-box__left {
        display: flex;
        align-items: center;
        gap: 12px;
    }
    .lmsout-inbox-box__icon {
        width: 38px;
        height: 38px;
        border-radius: 10px;
        background: var(--theme);
        color: #ffffff;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 15px;
        flex-shrink: 0;
    }
    .lmsout-inbox-box__title {
        font-size: 14.5px;
        font-weight: 700;
        color: #0f172a;
        margin: 0 0 2px;
    }
    .lmsout-inbox-box__desc {
        font-size: 12px;
        color: #64748b;
        margin: 0;
    }
    .lmsout-inbox-box__form {
        display: flex;
        align-items: center;
        gap: 8px;
        flex: 1;
        max-width: 360px;
    }
    .lmsout-inbox-box__input {
        flex: 1;
        height: 38px;
        border: 1px solid #e2e8f0;
        border-radius: 8px;
        padding: 0 12px;
        font-size: 12.5px;
        outline: none;
    }
    .lmsout-inbox-box__btn {
        height: 38px;
        padding: 0 18px;
        border-radius: 8px;
        border: 0;
        background: var(--theme);
        color: #ffffff;
        font-size: 12.5px;
        font-weight: 700;
        cursor: pointer;
    }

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
    $showcaseCourse = $featuredCourses->first();
    $instColors = ['#0d9488', '#013ba6', '#dc2626', '#7c3aed', '#0284c7', '#ea580c'];
@endphp

<div class="lmsout-home">
    <!-- 1. Hero Section -->
    <!-- 1. Compact Hero Strip (Courses visible immediately above the fold) -->
    <section class="lmsout-home-hero">
        <div class="container-fluid lmsout-wide">
            <div class="row align-items-center g-3">
                <div class="col-lg-6">
                    <div class="lmsout-home-hero__eyebrow">
                        <span class="lmsout-home-hero__eyebrow-dot"></span>
                        <span>{{ $hero['preheading'] }}</span>
                    </div>
                    <h1 class="lmsout-home-hero__title">
                        Learn without limits, <span>grow without fear.</span>
                    </h1>
                    <p class="lmsout-home-hero__desc">
                        {{ Str::limit($hero['description'], 115) }}
                    </p>
                </div>

                <div class="col-lg-6">
                    <form action="{{ route('courses') }}" method="GET" class="lmsout-home-hero__search">
                        <i class="fa-solid fa-magnifying-glass"></i>
                        <input type="text" name="search" placeholder="What do you want to learn today?">
                        <button type="submit">{{ __('frontend.search') }}</button>
                    </form>
                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                        <div class="lmsout-home-hero__tags mb-0">
                            <span>Popular:</span>
                            @foreach($topCategories->take(4) as $catChip)
                                <a href="{{ route('courses', ['category' => $catChip['name']]) }}" class="lmsout-home-hero__tag">
                                    {{ $catChip['name'] }}
                                </a>
                            @endforeach
                        </div>
                        <div class="d-flex align-items-center gap-3 small text-white-50">
                            <span><strong class="text-white">{{ number_format($stats['courses']) }}+</strong> {{ __('frontend.courses') }}</span>
                            <span><strong class="text-white">{{ number_format($stats['students']) }}+</strong> {{ __('frontend.students') }}</span>
                            <span><strong class="text-white">{{ number_format($stats['instructors']) }}+</strong> {{ __('frontend.instructors') }}</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- 2. Two-Column Body: Left Sidebar (Why Learn + Categories) & Right Main (Featured + Most Popular Courses) -->
    <section class="lmsout-sec py-4" style="background-color: #f8fafc;">
        <div class="container-fluid lmsout-wide">
            <div class="row g-4 align-items-stretch">
                <!-- Left Sidebar (Stretched flush top & bottom with Course Cards — Zero Empty Space) -->
                <aside class="col-lg-3 col-xl-3 d-flex flex-column">
                    <div class="lmsout-sidebar-stack">
                        <!-- Why learn with us -->
                        <div class="lmsout-sidebar-box">
                            <div class="mb-2">
                                <span class="lmsout-sec__eyebrow">{{ $featureSettings['eyebrow'] ?? 'WHY SCLMS' }}</span>
                                <h2 class="lmsout-sec__title" style="font-size: 17px;">{{ $featureSettings['title'] ?? __('frontend.why_learn_with_us') }}</h2>
                            </div>
                            <div class="lmsout-why-list">
                                <div class="lmsout-why-row">
                                    <div class="lmsout-why-row__icon"><i class="fa-solid fa-chalkboard-user"></i></div>
                                    <div>
                                        <h3 class="lmsout-why-row__title">Expert Instructors ({{ number_format($stats['instructors']) }}+)</h3>
                                        <p class="lmsout-why-row__desc">Learn directly from seasoned industry practitioners and domain specialists.</p>
                                    </div>
                                </div>
                                <div class="lmsout-why-row">
                                    <div class="lmsout-why-row__icon"><i class="fa-solid fa-clock-rotate-left"></i></div>
                                    <div>
                                        <h3 class="lmsout-why-row__title">Self-Paced &amp; Live</h3>
                                        <p class="lmsout-why-row__desc">Study across {{ number_format($stats['courses']) }} courses on your schedule with adaptive HLS &amp; live classes.</p>
                                    </div>
                                </div>
                                <div class="lmsout-why-row">
                                    <div class="lmsout-why-row__icon"><i class="fa-solid fa-certificate"></i></div>
                                    <div>
                                        <h3 class="lmsout-why-row__title">Verified Certificates</h3>
                                        <p class="lmsout-why-row__desc">Earn shareable QR-verified certificates upon completing your courses.</p>
                                    </div>
                                </div>
                                <div class="lmsout-why-row">
                                    <div class="lmsout-why-row__icon"><i class="fa-solid fa-layer-group"></i></div>
                                    <div>
                                        <h3 class="lmsout-why-row__title">Hands-On Projects</h3>
                                        <p class="lmsout-why-row__desc">Reinforce every concept with real-world assignments, quizzes, and feedback.</p>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Explore top categories -->
                        <div class="lmsout-sidebar-box">
                            <div class="mb-2">
                                <span class="lmsout-sec__eyebrow">{{ strtoupper(__('frontend.categories')) }}</span>
                                <h2 class="lmsout-sec__title" style="font-size: 17px;">{{ __('frontend.explore_top_categories') }}</h2>
                            </div>
                            <div class="d-flex flex-column gap-2 justify-content-between flex-grow-1">
                                @foreach($topCategories->take(6) as $catItem)
                                    <a href="{{ route('courses', ['category' => $catItem['name']]) }}" class="lmsout-cat-item p-2">
                                        <div class="lmsout-cat-item__left">
                                            <span class="lmsout-cat-item__icon"><i class="{{ $catItem['icon_class'] }}"></i></span>
                                            <div>
                                                <h3 class="lmsout-cat-item__name" style="font-size: 13px;">{{ $catItem['name'] }}</h3>
                                                <p class="lmsout-cat-item__count" style="font-size: 11px;">{{ $catItem['courses_count'] }} {{ $catItem['courses_count'] === 1 ? 'course' : 'courses' }}</p>
                                            </div>
                                        </div>
                                        <i class="fa-solid fa-chevron-right lmsout-cat-item__arrow"></i>
                                    </a>
                                @endforeach

                                <a href="{{ route('courses') }}" class="lmsout-cat-item lmsout-cat-item--highlight p-2">
                                    <div class="lmsout-cat-item__left">
                                        <span class="lmsout-cat-item__icon"><i class="fa-solid fa-table-cells-large"></i></span>
                                        <div>
                                            <h3 class="lmsout-cat-item__name" style="font-size: 13px;">{{ __('frontend.browse_all_categories') }}</h3>
                                            <p class="lmsout-cat-item__count" style="font-size: 11px;">Explore {{ number_format($stats['courses']) }} courses &rarr;</p>
                                        </div>
                                    </div>
                                    <i class="fa-solid fa-chevron-right lmsout-cat-item__arrow"></i>
                                </a>
                            </div>
                        </div>

                        <!-- Trusted by learners worldwide -->
                        <div class="lmsout-sidebar-box">
                            <div class="mb-2 d-flex align-items-center justify-content-between gap-2">
                                <h2 class="lmsout-sec__title" style="font-size: 17px;">{{ $aboutSettings['stats_title'] ?? 'Trusted by learners worldwide' }}</h2>
                                @if(!empty($stats['branches']))
                                    <span class="badge bg-primary-subtle text-primary rounded-pill" style="font-size: 10.5px;">{{ $stats['branches'] }} Centers</span>
                                @endif
                            </div>
                            <div class="row g-2 my-auto">
                                <div class="col-6">
                                    <div class="p-2 rounded-3 bg-light text-center border h-100">
                                        <div class="fw-bold text-primary" style="font-size: 18px;">{{ number_format($stats['courses']) }}</div>
                                        <div class="text-muted" style="font-size: 11px;">{{ __('frontend.courses_published') }}</div>
                                    </div>
                                </div>
                                <div class="col-6">
                                    <div class="p-2 rounded-3 bg-light text-center border h-100">
                                        <div class="fw-bold text-primary" style="font-size: 18px;">{{ number_format($stats['students']) }}</div>
                                        <div class="text-muted" style="font-size: 11px;">Active Learners</div>
                                    </div>
                                </div>
                                <div class="col-6">
                                    <div class="p-2 rounded-3 bg-light text-center border h-100">
                                        <div class="fw-bold text-primary" style="font-size: 18px;">{{ number_format($stats['instructors']) }}</div>
                                        <div class="text-muted" style="font-size: 11px;">{{ __('frontend.expert_instructors') }}</div>
                                    </div>
                                </div>
                                <div class="col-6">
                                    <div class="p-2 rounded-3 bg-light text-center border h-100">
                                        <div class="fw-bold text-primary" style="font-size: 18px;">{{ number_format($stats['enrollments']) }}</div>
                                        <div class="text-muted" style="font-size: 11px;">{{ __('frontend.enrollments_completed') }}</div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- How it works: 3 simple steps -->
                        <div class="lmsout-sidebar-box">
                            <div class="mb-2">
                                <span class="lmsout-sec__eyebrow">HOW IT WORKS</span>
                                <h2 class="lmsout-sec__title" style="font-size: 17px;">Start learning in 3 simple steps</h2>
                            </div>
                            <div class="lmsout-why-list">
                                <div class="lmsout-why-row">
                                    <div class="lmsout-why-row__icon fw-bold">1</div>
                                    <div>
                                        <h3 class="lmsout-why-row__title">Find your course</h3>
                                        <p class="lmsout-why-row__desc">Explore {{ number_format($topCategories->count()) }} active subject areas across technology, design, and business.</p>
                                    </div>
                                </div>
                                <div class="lmsout-why-row">
                                    <div class="lmsout-why-row__icon fw-bold">2</div>
                                    <div>
                                        <h3 class="lmsout-why-row__title">Learn at your pace</h3>
                                        <p class="lmsout-why-row__desc">Watch HD lessons, practice with quizzes, and complete hands-on assignments.</p>
                                    </div>
                                </div>
                                <div class="lmsout-why-row">
                                    <div class="lmsout-why-row__icon fw-bold">3</div>
                                    <div>
                                        <h3 class="lmsout-why-row__title">Get certified</h3>
                                        <p class="lmsout-why-row__desc">Receive an official verifiable certificate to highlight your new skills.</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </aside>

                <!-- Right Main Content: Featured + Most Popular Courses (Aligned Top & Bottom with Left Sidebar) -->
                <div class="col-lg-9 col-xl-9 d-flex flex-column gap-3">
                    <!-- Handpicked For You: Featured courses -->
                    <div class="lmsout-home-catalog-panel mb-0" id="featured-courses">
                        <div class="lmsout-sec__header-row mb-3">
                            <div>
                                <span class="lmsout-sec__eyebrow">HANDPICKED FOR YOU</span>
                                <h2 class="lmsout-sec__title">{{ __('frontend.featured_courses') }}</h2>
                            </div>
                            <a href="{{ route('courses') }}" class="lmsout-sec__link">
                                View all <i class="fa-solid fa-arrow-right"></i>
                            </a>
                        </div>
                        <div class="row g-3 align-items-stretch">
                            @include('courses.partials.course-list', [
                                'courses' => $featuredCourses,
                                'colClass' => 'col-xl-4 col-md-6 d-flex',
                            ])
                        </div>
                        @if(method_exists($featuredCourses, 'hasPages') && $featuredCourses->hasPages())
                            <div class="lmsout-home-pagination">
                                <div>
                                    {{ $featuredCourses->fragment('featured-courses')->onEachSide(1)->links('pagination::bootstrap-5') }}
                                </div>
                            </div>
                        @endif
                    </div>

                    <!-- Trending Now: Most popular -->
                    <div class="lmsout-home-catalog-panel flex-grow-1" id="popular-courses">
                        <div class="lmsout-sec__header-row mb-3">
                            <div>
                                <span class="lmsout-sec__eyebrow">TRENDING NOW</span>
                                <h2 class="lmsout-sec__title">{{ __('frontend.most_popular') }}</h2>
                            </div>
                            <a href="{{ route('courses', ['sort' => 'popular']) }}" class="lmsout-sec__link">
                                See all <i class="fa-solid fa-arrow-right"></i>
                            </a>
                        </div>
                        <div class="row g-3 align-items-stretch">
                            @include('courses.partials.course-list', [
                                'courses' => $popularCourses ?? $featuredCourses,
                                'colClass' => 'col-xl-4 col-md-6 d-flex',
                            ])
                        </div>
                        @if(isset($popularCourses) && method_exists($popularCourses, 'hasPages') && $popularCourses->hasPages())
                            <div class="lmsout-home-pagination">
                                <div>
                                    {{ $popularCourses->fragment('popular-courses')->onEachSide(1)->links('pagination::bootstrap-5') }}
                                </div>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- 8. Learn from top instructors (Dynamic DB Instructors, Zero Empty Space) -->
    @if($featuredInstructors->isNotEmpty())
    <section class="lmsout-sec py-4">
        <div class="container-fluid lmsout-wide">
            <div class="lmsout-sec__header-row mb-3">
                <div>
                    <span class="lmsout-sec__eyebrow">{{ $instructorSettings['eyebrow'] ?? 'INSTRUCTORS' }}</span>
                    <h2 class="lmsout-sec__title">{{ $instructorSettings['title'] ?? __('frontend.learn_from_top_instructors') }}</h2>
                </div>
                <a href="{{ route('instructors.index') }}" class="lmsout-sec__link">
                    View all ({{ number_format($stats['instructors']) }}) <i class="fa-solid fa-arrow-right"></i>
                </a>
            </div>
            <div class="lmsout-inst-grid">
                @foreach($featuredInstructors as $instIdx => $instructor)
                    @php
                        $instInitials = collect(explode(' ', trim($instructor['name'])))
                            ->filter()
                            ->map(fn($part) => mb_strtoupper(mb_substr($part, 0, 1)))
                            ->take(2)
                            ->implode('');
                        $instBg = $instColors[$instIdx % count($instColors)];
                    @endphp
                    <div class="lmsout-inst-cell">
                        <div>
                            <img src="{{ !empty($instructor['avatar']) ? $instructor['avatar'] : asset('assets/admin/img/avatar/avatar-1.png') }}" alt="{{ $instructor['name'] }}" class="lmsout-inst-cell__avatar">
                            <a href="{{ route('instructors.show', $instructor['id']) }}" class="lmsout-inst-cell__name">
                                {{ $instructor['name'] }}
                            </a>
                            <div class="lmsout-inst-cell__role">{{ $instructor['headline'] }}</div>
                        </div>
                        <div class="lmsout-inst-cell__meta">
                            <span>{{ $instructor['courses_count'] }} {{ $instructor['courses_count'] === 1 ? 'course' : 'courses' }}</span>
                            <span>&bull;</span>
                            <span>{{ number_format($instructor['students_count']) }} {{ $instructor['students_count'] === 1 ? 'student' : 'students' }}</span>
                            @if(!empty($instructor['rating']))
                                <span>&bull;</span>
                                <span style="color:#d97706;"><i class="fa-solid fa-star"></i> {{ number_format($instructor['rating'], 1) }}</span>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </section>
    @endif

    <!-- 9. What learners say (Real DB Reviews & Ratings, Zero Empty Space) -->
    @if($testimonials->isNotEmpty())
    <section class="lmsout-sec lmsout-sec--gray py-4">
        <div class="container-fluid lmsout-wide">
            <div class="lmsout-sec__header-row mb-3">
                <div>
                    <span class="lmsout-sec__eyebrow">{{ $testimonialSettings['eyebrow'] ?? 'TESTIMONIALS' }}</span>
                    <h2 class="lmsout-sec__title">{{ $testimonialSettings['title'] ?? __('frontend.what_learners_say') }}</h2>
                </div>
                <span class="small text-muted fw-semibold">{{ number_format($stats['enrollments']) }} verified course enrollments</span>
            </div>
            <div class="lmsout-testi-grid">
                @foreach($testimonials as $tIdx => $testi)
                    @php
                        $tInitials = collect(explode(' ', trim($testi['student_name'])))
                            ->filter()
                            ->map(fn($part) => mb_strtoupper(mb_substr($part, 0, 1)))
                            ->take(2)
                            ->implode('');
                        $realRating = (int) ($testi['rating'] ?? 5);
                    @endphp
                    <div class="lmsout-testi-card">
                        <div>
                            <div class="lmsout-testi-card__top">
                                <div class="lmsout-testi-card__stars" aria-label="{{ $realRating }} out of 5 stars">
                                    @for($s = 1; $s <= 5; $s++)
                                        <i class="fa-solid fa-star" style="{{ $s <= $realRating ? 'color:#f59e0b;' : 'color:#e2e8f0;' }}"></i>
                                    @endfor
                                </div>
                                <i class="fa-solid fa-quote-right lmsout-testi-card__quote-icon"></i>
                            </div>
                            <p class="lmsout-testi-card__text">"{{ $testi['comment'] }}"</p>
                        </div>
                        <div class="lmsout-testi-card__author pt-2 border-top">
                            <img src="{{ !empty($testi['student_avatar']) ? $testi['student_avatar'] : asset('assets/front/img/home-2/testimonial/client-01.png') }}" alt="{{ $testi['student_name'] }}" class="lmsout-testi-card__avatar">
                            <div class="min-w-0">
                                <div class="lmsout-testi-card__name">{{ $testi['student_name'] }}</div>
                                @if(!empty($testi['course_id']) && !empty($testi['course_title']))
                                    <a href="{{ route('courses.show', $testi['course_id']) }}" class="lmsout-testi-card__course text-decoration-none d-block text-truncate">
                                        {{ $testi['course_title'] }}
                                    </a>
                                @else
                                    <div class="lmsout-testi-card__course">{{ $testi['date'] ?? '' }}</div>
                                @endif
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </section>
    @endif

    <!-- 11. Compact Newsletter Inbox Banner (DB-Backed Stats & Settings) -->
    <section class="lmsout-sec py-3" id="newsletter-box">
        <div class="container-fluid lmsout-wide">
            <div class="lmsout-inbox-box" style="border: 1px solid #cbd5e1; box-shadow: 0 4px 16px rgba(15, 23, 42, 0.04);">
                <div class="lmsout-inbox-box__left">
                    <span class="lmsout-inbox-box__icon"><i class="fa-regular fa-envelope"></i></span>
                    <div>
                        <h3 class="lmsout-inbox-box__title">{{ $newsletterSettings['title'] ?? 'Get new courses in your inbox' }}</h3>
                        <p class="lmsout-inbox-box__desc">
                            {{ $newsletterSettings['description'] ?? 'Stay updated across all ' . number_format($stats['courses']) . ' published courses, study guides, and member offers.' }}
                        </p>
                    </div>
                </div>
                <div class="d-flex flex-column align-items-end gap-2" style="min-width: 300px; flex: 1; max-width: 480px;">
                    <form action="{{ route('newsletter.subscribe') }}" method="POST" id="homeNewsletterForm" class="lmsout-inbox-box__form w-100">
                        @csrf
                        <input type="email" name="email" id="homeNewsletterEmail" class="lmsout-inbox-box__input" placeholder="Enter your email..." required>
                        <button type="submit" id="homeNewsletterBtn" class="lmsout-inbox-box__btn">{{ __('frontend.subscribe') }}</button>
                    </form>
                    <div id="homeNewsletterFeedback" class="w-100 {{ session('newsletter_success') || $errors->has('email') ? '' : 'd-none' }}">
                        @if(session('newsletter_success'))
                            <div class="alert alert-success py-2 px-3 mb-0 small fw-semibold rounded-3">
                                <i class="fa-solid fa-circle-check me-1"></i> {{ session('newsletter_success') }}
                            </div>
                        @elseif($errors->has('email'))
                            <div class="alert alert-danger py-2 px-3 mb-0 small fw-semibold rounded-3">
                                <i class="fa-solid fa-circle-exclamation me-1"></i> {{ $errors->first('email') }}
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>
@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('homeNewsletterForm');
    if (!form) return;
    form.addEventListener('submit', async function (e) {
        e.preventDefault();
        const emailInput = document.getElementById('homeNewsletterEmail');
        const btn = document.getElementById('homeNewsletterBtn');
        const fb = document.getElementById('homeNewsletterFeedback');
        const email = (emailInput?.value || '').trim();
        if (!email) return;

        btn.disabled = true;
        btn.textContent = '...';
        try {
            const res = await fetch(form.action, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': form.querySelector('input[name="_token"]')?.value || ''
                },
                body: JSON.stringify({ email: email, source: 'homepage' })
            });
            const data = await res.json();
            fb.classList.remove('d-none');
            if (res.ok && data.success) {
                fb.innerHTML = '<div class="alert alert-success py-2 px-3 mb-0 small fw-semibold rounded-3"><i class="fa-solid fa-circle-check me-1"></i>' + (data.message || 'Subscribed successfully!') + '</div>';
                if (!data.already_subscribed) emailInput.value = '';
            } else {
                const errMsg = data?.errors?.email?.[0] || data?.message || 'Please enter a valid email address.';
                fb.innerHTML = '<div class="alert alert-danger py-2 px-3 mb-0 small fw-semibold rounded-3"><i class="fa-solid fa-circle-exclamation me-1"></i>' + errMsg + '</div>';
            }
        } catch (err) {
            form.submit();
        } finally {
            btn.disabled = false;
            btn.textContent = @json(__('frontend.subscribe'));
        }
    });
});
</script>
@endpush
@endsection
