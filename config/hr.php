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
];
