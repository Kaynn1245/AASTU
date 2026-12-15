@php
    // Up to 3 contact buttons configured via config/site.php (SOCIAL_1_URL, SOCIAL_2_URL, SOCIAL_3_URL).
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
    foreach (config('site.socials', []) as $item) {
        $url = trim((string) ($item['url'] ?? ''));
        if ($url === '') {
            continue;
        }

        if (!preg_match('#^(https?://|mailto:|tel:)#i', $url)) {
            $url = 'https://' . $url;
        }

        if (!filter_var($url, FILTER_VALIDATE_URL) && !preg_match('#^(mailto:|tel:)#i', $url)) {
            continue;
        }

        $key = strtolower(trim((string) ($item['icon'] ?? 'telegram')));
        $socials[] = [
            'url'   => $url,
            'icon'  => $iconMap[$key] ?? $iconMap['telegram'],
            'label' => ucfirst($key),
        ];
    }

    // Right-hand picture: FOOTER_LOGO in env -> config('site.footer_logo') = web link, or a file name inside public/images
    $logoSetting = trim((string) config('site.footer_logo', ''));
    $footerLogo = null;
    if ($logoSetting !== '') {
        if (preg_match('#^https?://#i', $logoSetting)) {
            $footerLogo = $logoSetting;
        } elseif (is_file(public_path('images/' . ltrim($logoSetting, '/')))) {
            $footerLogo = asset('images/' . ltrim($logoSetting, '/'));
        }
    }

    $copyrightTemplate = (string) config(
        'site.copyright',
        'Copyright © {year} ' . config('app.name') . ' COMPANY LIMITED. Powered by LY'
    );
    $copyright = str_replace('{year}', date('Y'), $copyrightTemplate);
@endphp

<footer class="site-footer">
    <div class="footer-top">
        <div class="socials">
            @foreach ($socials as $s)
                <a href="{{ $s['url'] }}" target="_blank" rel="noopener noreferrer" aria-label="{{ $s['label'] }}" title="{{ $s['label'] }}">
                    <i class="{{ $s['icon'] }}" aria-hidden="true"></i>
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
    <p class="copyright">{{ $copyright }}</p>
</footer>