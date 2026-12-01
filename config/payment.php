<?php
/*
    =====================================================
    ReMobile - Reservation Deposit & Payment Gateway Config
    Include this file (after config/database.php) on any page
    that needs the deposit amount or gateway credentials:

        require_once 'config/payment.php';

    Change the deposit amount in ONE place: RESERVATION_DEPOSIT.
    Never hard-code Rs. 1000 anywhere else in the project - always
    call getReservationDeposit() from includes/payment-functions.php.

    Credentials below use environment variables first
    (getenv), falling back to the OFFICIAL PUBLIC SANDBOX/UAT
    test values published by each gateway's own developer docs.
    These are test-only values - no real money moves through them.
    NEVER put a live secret key in this file or in any
    front-end/JS code; set it as a server environment variable
    instead when this project is deployed for real.
    =====================================================
*/

// ---- Reservation deposit amount (Rs.) ----
// This is a flat deposit, independent of the mobile's sale price.
if (!defined('RESERVATION_DEPOSIT')) {
    define('RESERVATION_DEPOSIT', 1000.00);
}

// ---- eSewa (official RC/UAT sandbox - epay v2) ----
// Docs: https://developer.esewa.com.np/pages/Epay#test-credentials
if (!defined('ESEWA_MERCHANT_CODE')) {
    define('ESEWA_MERCHANT_CODE', getenv('ESEWA_MERCHANT_CODE') ?: 'EPAYTEST');
}
if (!defined('ESEWA_SECRET_KEY')) {
    define('ESEWA_SECRET_KEY', getenv('ESEWA_SECRET_KEY') ?: '8gBm/:&EnhH.1/q');
}
if (!defined('ESEWA_FORM_URL')) {
    define('ESEWA_FORM_URL', 'https://rc-epay.esewa.com.np/api/epay/main/v2/form');
}
if (!defined('ESEWA_STATUS_CHECK_URL')) {
    define('ESEWA_STATUS_CHECK_URL', 'https://rc.esewa.com.np/api/epay/transaction/status/');
}

// ---- Khalti (sandbox epayment API) ----
// Get your own test secret key from https://test-admin.khalti.com
// and set it as the KHALTI_SECRET_KEY environment variable -
// intentionally left as a placeholder here rather than a
// fabricated key.
if (!defined('KHALTI_SECRET_KEY')) {
    define('KHALTI_SECRET_KEY', getenv('KHALTI_SECRET_KEY') ?: 'PUT_YOUR_KHALTI_TEST_SECRET_KEY_HERE');
}
if (!defined('KHALTI_INITIATE_URL')) {
    define('KHALTI_INITIATE_URL', 'https://dev.khalti.com/api/v2/epayment/initiate/');
}
if (!defined('KHALTI_LOOKUP_URL')) {
    define('KHALTI_LOOKUP_URL', 'https://dev.khalti.com/api/v2/epayment/lookup/');
}

// ---- Base URL used to build gateway success/failure/return callbacks ----
// Adjust APP_BASE_URL if the project isn't served from this path.
if (!defined('PAYMENT_BASE_URL')) {
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $guessed = $scheme . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . '/ReMobiles/';
    define('PAYMENT_BASE_URL', getenv('APP_BASE_URL') ?: $guessed);
}
