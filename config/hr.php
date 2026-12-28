<?php

return [
    // Days a company keeps access after its subscription_end date. subscription_end = null means no expiry.
    'subscription_grace_days' => (int) env('HR_SUBSCRIPTION_GRACE_DAYS', 3),

    // attendance:sync reads the device log but only re-imports punches from the last N days.
    'sync_days_back' => (int) env('HR_SYNC_DAYS_BACK', 3),

    // Two punches closer than this many minutes (same employee) count as one tap.
    'duplicate_punch_minutes' => (int) env('HR_DUPLICATE_PUNCH_MINUTES', 5),

    // Extra minutes after an overnight shift ends in which a punch still belongs to the previous work day.
    'overnight_buffer_minutes' => (int) env('HR_OVERNIGHT_BUFFER_MINUTES', 120),

    // Employee portal (location-based check-in / check-out).
    'timezone' => env('HR_TIMEZONE', 'Africa/Cairo'),
    'portal_session_cookie' => env('HR_PORTAL_SESSION_COOKIE', 'basma_portal_session'),
    'portal_login_max_attempts' => (int) env('HR_PORTAL_LOGIN_MAX_ATTEMPTS', 5),
    'portal_login_lockout_minutes' => (int) env('HR_PORTAL_LOGIN_LOCKOUT_MINUTES', 15),
    'portal_password_length' => (int) env('HR_PORTAL_PASSWORD_LENGTH', 8),

    // A location punch is sent to the review queue when its GPS accuracy is worse than this (metres).
    'location_accuracy_limit_m' => (int) env('HR_LOCATION_ACCURACY_LIMIT_M', 100),
    'location_default_radius_m' => (int) env('HR_LOCATION_DEFAULT_RADIUS_M', 150),
];


