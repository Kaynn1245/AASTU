<?php

return [
    'socials' => [
        [
            'url'  => env('SOCIAL_1_URL', ''),
            'icon' => env('SOCIAL_1_ICON', 'telegram'),
        ],
        [
            'url'  => env('SOCIAL_2_URL', ''),
            'icon' => env('SOCIAL_2_ICON', 'instagram'),
        ],
        [
            'url'  => env('SOCIAL_3_URL', ''),
            'icon' => env('SOCIAL_3_ICON', 'facebook'),
        ],
    ],
    'footer_logo' => env('FOOTER_LOGO', ''),
    'copyright'   => env('COPYRIGHT_TEXT', 'Copyright © {year} ' . env('APP_NAME', 'AASTU') . ' COMPANY LIMITED. Powered by LY'),
];