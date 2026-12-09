<?php

return [
    'checkout_breakdown' => filter_var(env('FEATURE_CHECKOUT_BREAKDOWN', true), FILTER_VALIDATE_BOOLEAN),
    'ticket_thread' => filter_var(env('FEATURE_TICKET_THREAD', false), FILTER_VALIDATE_BOOLEAN),
    'product_reviews' => filter_var(env('FEATURE_PRODUCT_REVIEWS', false), FILTER_VALIDATE_BOOLEAN),
    'telegram_bot' => filter_var(env('FEATURE_TELEGRAM_BOT', false), FILTER_VALIDATE_BOOLEAN),
];
