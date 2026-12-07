<?php
/**
 * OUT Boost SCSS token & theme styling hooks.
 *
 * @package    theme_outboost
 * @copyright  2026 Wolinet Technology (The Open University of Tanzania - OUT - IEMT)
 * @author     Renatus Bernardo
 * @license    Wolinet Licence / GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

/**
 * Pre-SCSS variables enforcing Open University of Tanzania (OUT) visual tokens.
 */
function theme_outboost_get_pre_scss($theme) {
    return '
$primary: #013BA6;
$secondary: #228DDD;
$info: #228DDD;
$warning: #F4ED2D;
$navbar-bg: #013BA6;
$body-bg: #f4f7fb;
$link-color: #013BA6;
$link-hover-color: #228DDD;
$card-border-radius: 0.65rem;
';
}

/**
 * Extra institutional SCSS for OUT navbar, login card, dashboard cards, and footer.
 */
function theme_outboost_get_extra_scss($theme) {
    return '
.navbar.fixed-top {
    background: linear-gradient(90deg, #013BA6 0%, #0b4ec7 65%, #228DDD 100%) !important;
    border-bottom: 3px solid #F4ED2D !important;
    box-shadow: 0 4px 16px rgba(1, 59, 166, 0.16);
}
.navbar.fixed-top .nav-link,
.navbar.fixed-top .navbar-brand,
.navbar.fixed-top .btn-icon,
.navbar.fixed-top .icon {
    color: #ffffff !important;
}
.navbar.fixed-top .nav-link.active,
.navbar.fixed-top .nav-link:hover {
    color: #F4ED2D !important;
}
#page-login-index {
    background: linear-gradient(135deg, #f4f7fb 0%, #e6eefc 100%);
}
#page-login-index .login-container {
    border-top: 4px solid #013BA6;
    border-bottom: 3px solid #F4ED2D;
    border-radius: 0.75rem;
    box-shadow: 0 14px 36px rgba(1, 59, 166, 0.14);
}
#page-login-index .login-container::before {
    content: "The Open University of Tanzania (OUT) — IEMT OER & Virtual Labs";
    display: block;
    font-size: 0.78rem;
    font-weight: 700;
    letter-spacing: 0.03em;
    color: #013BA6;
    text-transform: uppercase;
    margin-bottom: 0.75rem;
    padding-bottom: 0.5rem;
    border-bottom: 1px solid #e2e8f0;
}
.btn-primary,
.btn-primary:focus {
    background-color: #013BA6;
    border-color: #013BA6;
}
.btn-primary:hover {
    background-color: #012d80;
    border-color: #012d80;
}
.card.dashboard-card {
    border-top: 3px solid #228DDD;
}
#page-footer {
    border-top: 2px solid #013BA6;
}
';
}
