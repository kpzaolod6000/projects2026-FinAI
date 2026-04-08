<?php

use Illuminate\Support\Facades\Route;

Route::post('/webhooks/stripe', function () {
    // Stripe webhook handler — will be implemented with payment provider
    return response()->json(['status' => 'received']);
})->name('webhooks.stripe');

Route::post('/webhooks/culqi', function () {
    // Culqi webhook handler — will be implemented with payment provider
    return response()->json(['status' => 'received']);
})->name('webhooks.culqi');
