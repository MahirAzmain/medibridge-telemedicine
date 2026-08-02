@props(['name'])
<svg {{ $attributes->merge(['viewBox' => '0 0 24 24', 'fill' => 'none', 'stroke' => 'currentColor', 'stroke-width' => '1.8', 'stroke-linecap' => 'round', 'stroke-linejoin' => 'round', 'aria-hidden' => 'true']) }}>
    @switch($name)
        @case('video') <path d="M15 10l4.6-2.6a.9.9 0 0 1 1.4.8v7.6a.9.9 0 0 1-1.4.8L15 14"/><rect x="3" y="5" width="12" height="14" rx="3"/> @break
        @case('calendar') <rect x="3" y="5" width="18" height="16" rx="3"/><path d="M16 3v4M8 3v4M3 10h18M8 14h.01M12 14h.01M16 14h.01M8 18h.01M12 18h.01"/> @break
        @case('shield') <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="M9 12l2 2 4-4"/> @break
        @case('wallet') <path d="M4 6h14a2 2 0 0 1 2 2v10H4a2 2 0 0 1-2-2V6a3 3 0 0 1 3-3h12"/><path d="M15 11h7v4h-7a2 2 0 0 1 0-4z"/> @break
        @case('stethoscope') <path d="M6 3v5a4 4 0 0 0 8 0V3M4 3h4M12 3h4M10 14v1a5 5 0 0 0 10 0v-2"/><circle cx="20" cy="11" r="2"/> @break
        @case('search') <circle cx="11" cy="11" r="7"/><path d="M20 20l-4-4"/> @break
        @case('star') <path d="M12 2l3.1 6.3 6.9 1-5 4.9 1.2 6.8-6.2-3.2L5.8 21 7 14.2 2 9.3l6.9-1L12 2z"/> @break
        @case('arrow') <path d="M5 12h14M13 6l6 6-6 6"/> @break
        @case('heart') <path d="M20.8 4.6a5.5 5.5 0 0 0-7.8 0L12 5.7l-1.1-1.1a5.5 5.5 0 0 0-7.8 7.8l1.1 1.1L12 21l7.8-7.5 1.1-1.1a5.5 5.5 0 0 0-.1-7.8z"/> @break
        @case('clock') <circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/> @break
        @case('check') <path d="M20 6L9 17l-5-5"/> @break
        @case('user') <path d="M20 21a8 8 0 0 0-16 0"/><circle cx="12" cy="7" r="4"/> @break
        @case('menu') <path d="M4 7h16M4 12h16M4 17h16"/> @break
        @case('x') <path d="M6 6l12 12M18 6L6 18"/> @break
        @case('logout') <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4M16 17l5-5-5-5M21 12H9"/> @break
        @case('lock') <rect x="4" y="10" width="16" height="11" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/> @break
        @case('bank') <path d="M3 10h18M5 10v8M9 10v8M15 10v8M19 10v8M2 20h20M12 3l9 5H3l9-5z"/> @break
        @default <circle cx="12" cy="12" r="9"/><path d="M12 8v4M12 16h.01"/>
    @endswitch
</svg>
