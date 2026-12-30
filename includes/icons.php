<?php
/** Icons from the Figma design, printed as inline SVG: icon('bell') or icon('bell', 24). */

const ICON_SHAPES = [
    'university' => '<path d="m3 10 9-6 9 6M4 20h16M6 10v7m6-7v7m6-7v7"/><path d="M3 10h18"/>',
    'external'   => '<path d="M7 17 17 7M7 7h10v10"/>',
    'arrow'      => '<path d="M4 12h15m-6-6 6 6-6 6"/>',
    'menu'       => '<path d="M4 6h16M4 12h16M4 18h16"/>',
    'close'      => '<path d="m6 6 12 12M18 6 6 18"/>',
    'eye'        => '<path d="M2 12s4-6 10-6 10 6 10 6-4 6-10 6S2 12 2 12Z"/><circle cx="12" cy="12" r="2.5"/>',
    'mail'       => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/>',
    'pin'        => '<path d="M20 10c0 5-8 11-8 11S4 15 4 10a8 8 0 1 1 16 0Z"/><circle cx="12" cy="10" r="2.5"/>',
    'play'       => '<circle cx="12" cy="12" r="9"/><path d="m10 8 6 4-6 4Z"/>',
    'clock'      => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
    'check'      => '<circle cx="12" cy="12" r="9"/><path d="m8 12 3 3 5-6"/>',
    'grid'       => '<rect x="4" y="4" width="6" height="6" rx="1"/><rect x="14" y="4" width="6" height="6" rx="1"/><rect x="4" y="14" width="6" height="6" rx="1"/><rect x="14" y="14" width="6" height="6" rx="1"/>',
    'edit'       => '<path d="M12 4H5a1 1 0 0 0-1 1v14a1 1 0 0 0 1 1h14a1 1 0 0 0 1-1v-7M9 15l1-4 8-8 3 3-8 8Z"/>',
    'document'   => '<path d="M13 3H6a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V10Zm0 0v7h7M8 14h8m-8 3h5"/>',
    'bell'       => '<path d="M18 8a6 6 0 0 0-12 0c0 8-3 8-3 10h18c0-2-3-2-3-10m-8 13h4"/>',
    'user'       => '<circle cx="12" cy="8" r="4"/><path d="M4 21v-2a5 5 0 0 1 5-5h6a5 5 0 0 1 5 5v2"/>',
    'plus'       => '<path d="M12 5v14M5 12h14"/>',
    'back'       => '<path d="M20 12H5m6-6-6 6 6 6"/>',
    'next'       => '<path d="m9 18 6-6-6-6"/>',
    'search'     => '<circle cx="10.5" cy="10.5" r="6.5"/><path d="m16 16 4 4"/>',
    'key'        => '<circle cx="8" cy="15" r="4"/><path d="m11 12 9-9m-4 4 3 3"/>',
    'logout'     => '<path d="M10 4H5v16h5m-1-8h12m-4-4 4 4-4 4"/>',
];

function icon(string $name, int $size = 19): string
{
    return '<svg class="icon icon-' . $name . '" aria-hidden="true" width="' . $size . '" height="' . $size
        . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.65"'
        . ' stroke-linecap="round" stroke-linejoin="round">' . ICON_SHAPES[$name] . '</svg>';
}
