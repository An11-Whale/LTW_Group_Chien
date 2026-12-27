<?php

return [
    'require_sources' => env('KNW_REQUIRE_SOURCES', app()->environment(['local', 'testing'])),
    'timezone' => env('KNW_DISPLAY_TIMEZONE', config('app.timezone')),
];
