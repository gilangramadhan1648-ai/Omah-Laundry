<?php
declare(strict_types=1);

function lucide_icon(string $name, string $class = 'h-4 w-4', string $extraAttrs = ''): string
{
    $paths = [
        'alert-triangle' => '<path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3"/><path d="M12 9v4"/><path d="M12 17h.01"/>',
        'arrow-left' => '<path d="m12 19-7-7 7-7"/><path d="M19 12H5"/>',
        'arrow-right' => '<path d="M5 12h14"/><path d="m12 5 7 7-7 7"/>',
        'arrow-up-right' => '<path d="M7 7h10v10"/><path d="M7 17 17 7"/>',
        'bar-chart-3' => '<path d="M3 3v16a2 2 0 0 0 2 2h16"/><path d="M18 17V9"/><path d="M13 17V5"/><path d="M8 17v-3"/>',
        'bell' => '<path d="M10.268 21a2 2 0 0 0 3.464 0"/><path d="M3.262 15.326A1 1 0 0 0 4 17h16a1 1 0 0 0 .74-1.673C19.41 13.956 18 12.499 18 8A6 6 0 0 0 6 8c0 4.499-1.411 5.956-2.738 7.326"/>',
        'calendar' => '<path d="M8 2v4"/><path d="M16 2v4"/><rect width="18" height="18" x="3" y="4" rx="2"/><path d="M3 10h18"/>',
        'check' => '<path d="M20 6 9 17l-5-5"/>',
        'check-circle-2' => '<circle cx="12" cy="12" r="10"/><path d="m9 12 2 2 4-4"/>',
        'clipboard-list' => '<rect width="8" height="4" x="8" y="2" rx="1" ry="1"/><path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"/><path d="M12 11h4"/><path d="M12 16h4"/><path d="M8 11h.01"/><path d="M8 16h.01"/>',
        'clock' => '<circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/>',
        'coins' => '<circle cx="8" cy="8" r="6"/><path d="M18.09 10.37A6 6 0 1 1 10.34 18"/><path d="M7 6h1v4"/><path d="m16.71 13.88.7.71-2.82 2.82"/>',
        'copy' => '<rect width="14" height="14" x="8" y="8" rx="2" ry="2"/><path d="M4 16c-1.1 0-2-.9-2-2V4c0-1.1.9-2 2-2h10c1.1 0 2 .9 2 2"/>',
        'download' => '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" x2="12" y1="15" y2="3"/>',
        'edit-3' => '<path d="M12 20h9"/><path d="M16.376 3.622a1 1 0 0 1 3.002 3.002L7.368 18.635a2 2 0 0 1-.855.506l-2.872.838a.5.5 0 0 1-.62-.62l.838-2.872a2 2 0 0 1 .506-.854z"/>',
        'external-link' => '<path d="M15 3h6v6"/><path d="M10 14 21 3"/><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/>',
        'eye' => '<path d="M2.062 12.348a1 1 0 0 1 0-.696 10.75 10.75 0 0 1 19.876 0 1 1 0 0 1 0 .696 10.75 10.75 0 0 1-19.876 0"/><circle cx="12" cy="12" r="3"/>',
        'eye-off' => '<path d="M10.733 5.076a10.744 10.744 0 0 1 11.205 6.575 1 1 0 0 1 0 .696 10.747 10.747 0 0 1-1.444 2.49"/><path d="M14.084 14.158a3 3 0 0 1-4.242-4.242"/><path d="M17.479 17.499a10.75 10.75 0 0 1-15.417-5.151 1 1 0 0 1 0-.696 10.75 10.75 0 0 1 4.446-5.143"/><path d="m2 2 20 20"/>',
        'home' => '<path d="M15 21v-8a1 1 0 0 0-1-1h-4a1 1 0 0 0-1 1v8"/><path d="M3 10a2 2 0 0 1 .709-1.528l7-5.999a2 2 0 0 1 2.582 0l7 5.999A2 2 0 0 1 21 10v9a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/>',
        'layout-dashboard' => '<rect width="7" height="9" x="3" y="3" rx="1"/><rect width="7" height="5" x="14" y="3" rx="1"/><rect width="7" height="9" x="14" y="12" rx="1"/><rect width="7" height="5" x="3" y="16" rx="1"/>',
        'lightbulb' => '<path d="M15 14c.2-1 .7-1.7 1.5-2.5 1-.9 1.5-2.2 1.5-3.5A6 6 0 0 0 6 8c0 1 .2 2.2 1.5 3.5.7.7 1.3 1.5 1.5 2.5"/><path d="M9 18h6"/><path d="M10 22h4"/>',
        'list-checks' => '<path d="m3 17 2 2 4-4"/><path d="m3 7 2 2 4-4"/><path d="M13 6h8"/><path d="M13 12h8"/><path d="M13 18h8"/>',
        'lock' => '<rect width="18" height="11" x="3" y="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/>',
        'log-in' => '<path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"/><polyline points="10 17 15 12 10 7"/><line x1="15" x2="3" y1="12" y2="12"/>',
        'log-out' => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" x2="9" y1="12" y2="12"/>',
        'map-pin' => '<path d="M20 10c0 4.993-5.539 10.193-7.399 11.799a1 1 0 0 1-1.202 0C9.539 20.193 4 14.993 4 10a8 8 0 0 1 16 0"/><circle cx="12" cy="10" r="3"/>',
        'menu' => '<line x1="4" x2="20" y1="12" y2="12"/><line x1="4" x2="20" y1="6" y2="6"/><line x1="4" x2="20" y1="18" y2="18"/>',
        'message-circle' => '<path d="M7.9 20A9 9 0 1 0 4 16.1L2 22Z"/>',
        'package' => '<path d="M11 21.73a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73z"/><path d="M12 22V12"/><path d="m3.3 7 7.703 4.734a2 2 0 0 0 1.994 0L20.7 7"/><path d="m7.5 4.27 9 5.15"/>',
        'package-plus' => '<path d="M16 16h6"/><path d="M19 13v6"/><path d="M21 10V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l2-1.14"/><path d="m7.5 4.27 9 5.15"/><polyline points="3.29 7 12 12 20.71 7"/><line x1="12" x2="12" y1="22" y2="12"/>',
        'phone' => '<path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"/>',
        'pie-chart' => '<path d="M21.21 15.89A10 10 0 1 1 8 2.83"/><path d="M22 12A10 10 0 0 0 12 2v10z"/>',
        'plus' => '<path d="M5 12h14"/><path d="M12 5v14"/>',
        'receipt' => '<path d="M4 2v20l2-1 2 1 2-1 2 1 2-1 2 1 2-1 2 1V2l-2 1-2-1-2 1-2-1-2 1-2-1-2 1Z"/><path d="M16 8h-6a2 2 0 1 0 0 4h4a2 2 0 1 1 0 4H8"/><path d="M12 17.5v-11"/>',
        'refresh-cw' => '<path d="M3 12a9 9 0 0 1 9-9 9.75 9.75 0 0 1 6.74 2.74L21 8"/><path d="M21 3v5h-5"/><path d="M21 12a9 9 0 0 1-9 9 9.75 9.75 0 0 1-6.74-2.74L3 16"/><path d="M8 16H3v5"/>',
        'rotate-ccw' => '<path d="M3 12a9 9 0 1 0 9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"/><path d="M3 3v5h5"/>',
        'save' => '<path d="M15.2 3a2 2 0 0 1 1.4.6l3.8 3.8a2 2 0 0 1 .6 1.4V19a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2z"/><path d="M17 21v-7a1 1 0 0 0-1-1H8a1 1 0 0 0-1 1v7"/><path d="M7 3v4a1 1 0 0 0 1 1h7"/>',
        'search' => '<circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/>',
        'settings' => '<path d="M12.22 2h-.44a2 2 0 0 0-2 2v.18a2 2 0 0 1-1 1.73l-.43.25a2 2 0 0 1-2 0l-.15-.08a2 2 0 0 0-2.73.73l-.22.38a2 2 0 0 0 .73 2.73l.15.1a2 2 0 0 1 1 1.72v.51a2 2 0 0 1-1 1.74l-.15.09a2 2 0 0 0-.73 2.73l.22.38a2 2 0 0 0 2.73.73l.15-.08a2 2 0 0 1 2 0l.43.25a2 2 0 0 1 1 1.73V20a2 2 0 0 0 2 2h.44a2 2 0 0 0 2-2v-.18a2 2 0 0 1 1-1.73l.43-.25a2 2 0 0 1 2 0l.15.08a2 2 0 0 0 2.73-.73l.22-.39a2 2 0 0 0-.73-2.73l-.15-.08a2 2 0 0 1-1-1.74v-.5a2 2 0 0 1 1-1.74l.15-.09a2 2 0 0 0 .73-2.73l-.22-.38a2 2 0 0 0-2.73-.73l-.15.08a2 2 0 0 1-2 0l-.43-.25a2 2 0 0 1-1-1.73V4a2 2 0 0 0-2-2z"/><circle cx="12" cy="12" r="3"/>',
        'shield' => '<path d="M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 0 1-.67-.01C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.24-2.72a1.17 1.17 0 0 1 1.52 0C14.51 3.81 17 5 19 5a1 1 0 0 1 1 1z"/>',
        'shield-check' => '<path d="M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 0 1-.67-.01C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.24-2.72a1.17 1.17 0 0 1 1.52 0C14.51 3.81 17 5 19 5a1 1 0 0 1 1 1z"/><path d="m9 12 2 2 4-4"/>',
        'shirt' => '<path d="M20.38 3.46 16 2a4 4 0 0 1-8 0L3.62 3.46a2 2 0 0 0-1.34 2.23l.58 3.47a1 1 0 0 0 .99.84H6v10c0 1.1.9 2 2 2h8a2 2 0 0 0 2-2V10h2.15a1 1 0 0 0 .99-.84l.58-3.47a2 2 0 0 0-1.34-2.23z"/>',
        'shopping-basket' => '<path d="m15 11-1 9"/><path d="m19 11-4-7"/><path d="M2 11h20"/><path d="m3.5 11 1.6 7.4a2 2 0 0 0 2 1.6h9.8a2 2 0 0 0 2-1.6l1.7-7.4"/><path d="M4.5 15.5h15"/><path d="m5 11 4-7"/><path d="m9 11 1 9"/>',
        'sparkles' => '<path d="M9.937 15.5A2 2 0 0 0 8.5 14.063l-6.135-1.582a.5.5 0 0 1 0-.962L8.5 9.936A2 2 0 0 0 9.937 8.5l1.582-6.135a.5.5 0 0 1 .963 0L14.063 8.5A2 2 0 0 0 15.5 9.937l6.135 1.581a.5.5 0 0 1 0 .964L15.5 14.063a2 2 0 0 0-1.437 1.437l-1.582 6.135a.5.5 0 0 1-.963 0z"/><path d="M20 3v4"/><path d="M22 5h-4"/><path d="M4 17v2"/><path d="M5 18H3"/>',
        'trending-up' => '<polyline points="22 7 13.5 15.5 8.5 10.5 2 17"/><polyline points="16 7 22 7 22 13"/>',
        'trophy' => '<path d="M6 9H4.5a2.5 2.5 0 0 1 0-5H6"/><path d="M18 9h1.5a2.5 2.5 0 0 0 0-5H18"/><path d="M4 22h16"/><path d="M10 14.66V17c0 .55-.47.98-.97 1.21C7.85 18.75 7 20.24 7 22"/><path d="M14 14.66V17c0 .55.47.98.97 1.21C16.15 18.75 17 20.24 17 22"/><path d="M18 2H6v7a6 6 0 0 0 12 0V2Z"/>',
        'wallet' => '<path d="M19 7V4a1 1 0 0 0-1-1H5a2 2 0 0 0 0 4h15a1 1 0 0 1 1 1v4h-3a2 2 0 0 0 0 4h3a1 1 0 0 0 1-1v-2a1 1 0 0 0-1-1"/><path d="M3 5v14a2 2 0 0 0 2 2h15a1 1 0 0 0 1-1v-4"/>',
        'store' => '<path d="m2 7 4.41-4.41A2 2 0 0 1 7.83 2h8.34a2 2 0 0 1 1.42.59L22 7"/><path d="M4 12v8a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-8"/><path d="M15 22v-4a2 2 0 0 0-2-2h-2a2 2 0 0 0-2 2v4"/><path d="M2 7h20"/><path d="M22 7v3a2 2 0 0 1-2 2a2.7 2.7 0 0 1-1.59-.63.7.7 0 0 0-.82 0A2.7 2.7 0 0 1 16 12a2.7 2.7 0 0 1-1.59-.63.7.7 0 0 0-.82 0A2.7 2.7 0 0 1 12 12a2.7 2.7 0 0 1-1.59-.63.7.7 0 0 0-.82 0A2.7 2.7 0 0 1 8 12a2.7 2.7 0 0 1-1.59-.63.7.7 0 0 0-.82 0A2.7 2.7 0 0 1 4 12a2 2 0 0 1-2-2V7"/>',
        'user' => '<path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/>',
        'user-check' => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><polyline points="16 11 18 13 22 9"/>',
        'user-cog' => '<circle cx="18" cy="15" r="3"/><circle cx="9" cy="7" r="4"/><path d="M10 15H6a4 4 0 0 0-4 4v2"/><path d="m21.7 16.4-.9-.3"/><path d="m15.2 13.9-.9-.3"/><path d="m16.6 18.7.3-.9"/><path d="m19.1 12.2.3-.9"/><path d="m19.6 18.7-.4-1"/><path d="m16.8 12.3-.4-1"/><path d="m14.3 16.6 1-.4"/><path d="m20.7 13.8 1-.4"/>',
        'user-plus' => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><line x1="19" x2="19" y1="8" y2="14"/><line x1="22" x2="16" y1="11" y2="11"/>',
        'user-x' => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><line x1="17" x2="22" y1="8" y2="13"/><line x1="22" x2="17" y1="8" y2="13"/>',
        'users' => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>',
        'x' => '<path d="M18 6 6 18"/><path d="m6 6 12 12"/>',
    ];

    $inner = $paths[$name] ?? '';
    $attrs = $extraAttrs !== '' ? ' ' . $extraAttrs : '';
    return '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="' . e($class) . '" aria-hidden="true"' . $attrs . '>' . $inner . '</svg>';
}

function render_brand_mark(string $variant = 'light', bool $stacked = false): string
{
    $isDark = $variant === 'dark';
    $textColor = $isDark ? 'color:#FFFFFF;' : 'color:#1F2D4D;';
    $subColor = $isDark ? 'color:#AEBFD8;' : 'color:#4A7A99;';
    $hookColor = $isDark ? '#8EA6C6' : '#4A7A99';
    $hangerColor = $isDark ? '#FFFFFF' : '#1F2D4D';

    if ($stacked) {
        return <<<HTML
<div class="inline-flex flex-col items-center gap-1.5 select-none">
  <svg width="42" height="28" viewBox="0 0 42 28" fill="none" aria-hidden="true">
    <path d="M21 9.5C21 7.6 22.8 6.4 23.6 5.1C24.5 3.6 23.4 2 21.5 2C19.6 2 18.7 3.4 18.7 4.7" stroke="{$hookColor}" stroke-width="2.4" stroke-linecap="round" />
    <path d="M21 9.5L4.5 20.5C2.8 21.6 3.6 24.2 5.6 24.2H36.4C38.4 24.2 39.2 21.6 37.5 20.5L21 9.5Z" stroke="{$hangerColor}" stroke-width="2.5" stroke-linejoin="round" />
  </svg>
  <div class="text-center ol-brand-wordmark" style="{$textColor}">
    <span class="block text-[21px] leading-[0.88]">OMAH</span>
    <span class="block text-[13px] tracking-[0.14em]" style="{$subColor}">LAUNDRY</span>
  </div>
</div>
HTML;
    }

    return <<<HTML
<div class="inline-flex items-center gap-2.5 select-none whitespace-nowrap shrink-0">
  <svg width="34" height="24" viewBox="0 0 42 28" fill="none" aria-hidden="true">
    <path d="M21 9.5C21 7.6 22.8 6.4 23.6 5.1C24.5 3.6 23.4 2 21.5 2C19.6 2 18.7 3.4 18.7 4.7" stroke="{$hookColor}" stroke-width="2.5" stroke-linecap="round" />
    <path d="M21 9.5L4.5 20.5C2.8 21.6 3.6 24.2 5.6 24.2H36.4C38.4 24.2 39.2 21.6 37.5 20.5L21 9.5Z" stroke="{$hangerColor}" stroke-width="2.6" stroke-linejoin="round" />
  </svg>
  <div class="ol-brand-wordmark" style="{$textColor}">
    <span class="block text-[20px] leading-[0.88]">OMAH</span>
    <span class="block text-[11px] tracking-[0.16em]" style="{$subColor}">LAUNDRY</span>
  </div>
</div>
HTML;
}

function render_hero_laundry_illustration(): string
{
    return <<<'HTML'
<svg viewBox="0 0 460 360" fill="none" xmlns="http://www.w3.org/2000/svg" class="w-full max-w-[440px] h-auto mx-auto drop-shadow-sm" role="img" aria-label="Ilustrasi mesin cuci dan keranjang pakaian bersih Omah Laundry">
  <ellipse cx="242" cy="332" rx="185" ry="16" fill="#B5CADB" opacity="0.55" />
  <path d="M148 112L126 98M140 132L116 128M158 96L146 78" stroke="#1B2B44" stroke-width="3.5" stroke-linecap="round" />
  <path d="M404 96L408 106L418 110L408 114L404 124L400 114L390 110L400 106L404 96Z" fill="#FFFFFF" stroke="#1B2B44" stroke-width="2" stroke-linejoin="round" />
  <path d="M174 168L177 174L183 177L177 180L174 186L171 180L165 177L171 174L174 168Z" fill="#FFFFFF" stroke="#1B2B44" stroke-width="2" stroke-linejoin="round" />
  <circle cx="394" cy="64" r="6" fill="#8CB4CF" stroke="#1B2B44" stroke-width="2.2" />
  <circle cx="412" cy="78" r="4" fill="#FFFFFF" stroke="#1B2B44" stroke-width="2" />
  <rect x="196" y="52" width="184" height="258" rx="22" fill="#DCE7F1" stroke="#1B2B44" stroke-width="3.5" />
  <path d="M196 106H380" stroke="#1B2B44" stroke-width="3" />
  <rect x="216" y="70" width="56" height="22" rx="5" fill="#FFFFFF" stroke="#1B2B44" stroke-width="2.5" />
  <circle cx="312" cy="81" r="11" fill="#FFFFFF" stroke="#1B2B44" stroke-width="2.5" />
  <path d="M312 81L318 75" stroke="#1B2B44" stroke-width="2.5" stroke-linecap="round" />
  <circle cx="342" cy="81" r="4.5" fill="#5B829E" stroke="#1B2B44" stroke-width="2" />
  <circle cx="358" cy="81" r="4.5" fill="#9EC0D6" stroke="#1B2B44" stroke-width="2" />
  <circle cx="288" cy="204" r="68" fill="#FFFFFF" stroke="#1B2B44" stroke-width="3.5" />
  <circle cx="288" cy="204" r="50" fill="#7EA3BC" stroke="#1B2B44" stroke-width="3" />
  <path d="M242 204C254 190 274 218 292 202C308 188 322 198 335 205C334 232 313 252 288 252C263 252 243 232 242 204Z" fill="#5B829E" stroke="#1B2B44" stroke-width="2.2" />
  <path d="M254 220C264 208 286 210 296 226C304 238 280 248 264 242C254 238 249 227 254 220Z" fill="#DCEAF4" stroke="#1B2B44" stroke-width="2.2" />
  <path d="M294 218C304 210 322 212 325 224C327 234 310 245 298 240C290 237 288 223 294 218Z" fill="#3B587A" stroke="#1B2B44" stroke-width="2.2" />
  <path d="M255 178C263 168 276 164 288 164" stroke="#FFFFFF" stroke-width="3.5" stroke-linecap="round" />
  <rect x="346" y="194" width="12" height="22" rx="5" fill="#9EC0D6" stroke="#1B2B44" stroke-width="2.5" />
  <rect x="214" y="310" width="22" height="10" rx="4" fill="#1B2B44" />
  <rect x="340" y="310" width="22" height="10" rx="4" fill="#1B2B44" />
  <path d="M72 226C72 208 94 198 118 200C138 202 152 212 152 228H72V226Z" fill="#8CB4CF" stroke="#1B2B44" stroke-width="3" stroke-linejoin="round" />
  <path d="M114 202C122 184 148 176 174 184C198 191 214 208 212 228H114V202Z" fill="#DCEAF4" stroke="#1B2B44" stroke-width="3" stroke-linejoin="round" />
  <path d="M142 214C152 204 176 202 192 214C202 221 206 230 206 232H136L142 214Z" fill="#3B587A" stroke="#1B2B44" stroke-width="2.8" stroke-linejoin="round" />
  <path d="M58 228H224L208 320C206.5 326 201 330 194 330H88C81 330 75.5 326 74 320L58 228Z" fill="#EDF3F8" stroke="#1B2B44" stroke-width="3.5" stroke-linejoin="round" />
  <rect x="50" y="218" width="182" height="18" rx="9" fill="#FFFFFF" stroke="#1B2B44" stroke-width="3.5" />
  <rect x="82" y="250" width="16" height="16" rx="3" fill="#B5CADB" stroke="#1B2B44" stroke-width="2.2" />
  <rect x="110" y="250" width="16" height="16" rx="3" fill="#B5CADB" stroke="#1B2B44" stroke-width="2.2" />
  <rect x="138" y="250" width="16" height="16" rx="3" fill="#B5CADB" stroke="#1B2B44" stroke-width="2.2" />
  <rect x="166" y="250" width="16" height="16" rx="3" fill="#B5CADB" stroke="#1B2B44" stroke-width="2.2" />
  <rect x="194" y="250" width="12" height="16" rx="3" fill="#B5CADB" stroke="#1B2B44" stroke-width="2.2" />
  <rect x="86" y="278" width="16" height="16" rx="3" fill="#B5CADB" stroke="#1B2B44" stroke-width="2.2" />
  <rect x="114" y="278" width="16" height="16" rx="3" fill="#B5CADB" stroke="#1B2B44" stroke-width="2.2" />
  <rect x="142" y="278" width="16" height="16" rx="3" fill="#B5CADB" stroke="#1B2B44" stroke-width="2.2" />
  <rect x="170" y="278" width="16" height="16" rx="3" fill="#B5CADB" stroke="#1B2B44" stroke-width="2.2" />
</svg>
HTML;
}

function render_basket_illustration(): string
{
    return <<<'HTML'
<svg viewBox="0 0 220 180" fill="none" xmlns="http://www.w3.org/2000/svg" class="w-40 h-auto mx-auto" role="img" aria-label="Keranjang pakaian bersih terlipat rapi">
  <path d="M52 38L55 46L63 49L55 52L52 60L49 52L41 49L49 46L52 38Z" fill="#DCEAF4" stroke="#8CB4CF" stroke-width="2" stroke-linejoin="round" />
  <path d="M178 24L182 34L192 38L182 42L178 52L174 42L164 38L174 34L178 24Z" fill="#FFFFFF" stroke="#8CB4CF" stroke-width="2" stroke-linejoin="round" />
  <rect x="52" y="70" width="116" height="20" rx="8" fill="#5B829E" stroke="#111C2D" stroke-width="2.5" />
  <rect x="44" y="52" width="124" height="20" rx="8" fill="#DCEAF4" stroke="#111C2D" stroke-width="2.5" />
  <rect x="58" y="34" width="104" height="20" rx="8" fill="#8CB4CF" stroke="#111C2D" stroke-width="2.5" />
  <path d="M36 90H184L170 156C168.5 162 163 166 156 166H64C57 166 51.5 162 50 156L36 90Z" fill="#FFFFFF" stroke="#111C2D" stroke-width="2.8" stroke-linejoin="round" />
  <rect x="28" y="82" width="164" height="14" rx="7" fill="#E3EDF4" stroke="#111C2D" stroke-width="2.8" />
  <rect x="58" y="108" width="16" height="14" rx="3" fill="#B5CADB" stroke="#111C2D" stroke-width="1.8" />
  <rect x="86" y="108" width="16" height="14" rx="3" fill="#B5CADB" stroke="#111C2D" stroke-width="1.8" />
  <rect x="114" y="108" width="16" height="14" rx="3" fill="#B5CADB" stroke="#111C2D" stroke-width="1.8" />
  <rect x="142" y="108" width="16" height="14" rx="3" fill="#B5CADB" stroke="#111C2D" stroke-width="1.8" />
  <rect x="64" y="132" width="16" height="14" rx="3" fill="#B5CADB" stroke="#111C2D" stroke-width="1.8" />
  <rect x="92" y="132" width="16" height="14" rx="3" fill="#B5CADB" stroke="#111C2D" stroke-width="1.8" />
  <rect x="120" y="132" width="16" height="14" rx="3" fill="#B5CADB" stroke="#111C2D" stroke-width="1.8" />
  <rect x="148" y="132" width="16" height="14" rx="3" fill="#B5CADB" stroke="#111C2D" stroke-width="1.8" />
</svg>
HTML;
}
