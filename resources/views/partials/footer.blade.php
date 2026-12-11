@php
    // Up to 3 contact buttons. Set SOCIAL_1_URL, SOCIAL_2_URL, SOCIAL_3_URL in .env.
    // A button only shows when its link is filled in.
    $iconMap = [
        'telegram'  => 'fa-brands fa-telegram',
        'facebook'  => 'fa-brands fa-facebook-f',
        'instagram' => 'fa-brands fa-instagram',
        'x'         => 'fa-brands fa-x-twitter',
        'whatsapp'  => 'fa-brands fa-whatsapp',
        'tiktok'    => 'fa-brands fa-tiktok',
        'discord'   => 'fa-brands fa-discord',
        'email'     => 'fa-solid fa-envelope',
        'phone'     => 'fa-solid fa-phone',
    ];

    $socials = [];
    foreach ([1, 2, 3] as $n) {
        $url = trim((string) env("SOCIAL_{$n}_URL", ''));
        if ($url === '') continue;

        if (!preg_match('#^(https?://|mailto:|tel:)#i', $url)) $url = 'https://' . $url;

        $key = strtolower(trim((string) env("SOCIAL_{$n}_ICON", 'telegram')));
        $socials[] = ['url' => $url, 'icon' => $iconMap[$key] ?? $iconMap['telegram'], 'label' => ucfirst($key)];
    }

    // Right-hand picture: FOOTER_LOGO in .env = web link, or a file name inside public/images
    $logoSetting = trim((string) env('FOOTER_LOGO', ''));
    $footerLogo = null;
    if (preg_match('#^https?://#i', $logoSetting)) {
        $footerLogo = $logoSetting;
    } elseif ($logoSetting !== '' && is_file(public_path('images/' . ltrim($logoSetting, '/')))) {
        $footerLogo = asset('images/' . ltrim($logoSetting, '/'));
    }
@endphp

<footer class="site-footer">
    <div class="footer-top">
        <div class="socials">
            @foreach ($socials as $s)
                <a href="{{ $s['url'] }}" target="_blank" rel="noopener noreferrer" aria-label="{{ $s['label'] }}">
                    <i class="{{ $s['icon'] }}"></i>
                </a>
            @endforeach
        </div>

        <div class="monogram {{ $footerLogo ? 'has-img' : '' }}">
            @if ($footerLogo)
                <img src="{{ $footerLogo }}" alt="{{ config('app.name') }}">
            @else
                {{ mb_substr(config('app.name'), 0, 1) }}
            @endif
        </div>
    </div>
    @php
        $copyright = str_replace('{year}', date('Y'), (string) env('COPYRIGHT_TEXT', 'Copyright © {year} ' . config('app.name') . ' COMPANY LIMITED. Powered by LY'));
    @endphp
    <p class="copyright">{{ $copyright }}</p>
</footer>