<?php

// Advertising stays off until an AdSense account is approved. Do not add a publisher ID, ads.txt or scripts before then.
// Enabling ads also requires a consent notice, updated privacy and cookie policies and Content-Security-Policy changes.
return [
    'enabled' => (bool) env('ADS_ENABLED', false),
    'client' => env('ADSENSE_CLIENT'),
];
