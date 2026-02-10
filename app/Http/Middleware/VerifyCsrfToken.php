<?php

namespace App\Http\Middleware;

use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken as Middleware;

class VerifyCsrfToken extends Middleware
{
    /**
     * The URIs that should be excluded from CSRF verification.
     *
     * @var array<int, string>
     */
    protected $except = [
        'api/flight-booking/payment-store', // Pastikan ada prefix 'api/' kalau di api.php
        'api/flight-booking/*',
        //
    ];
}
