{{-- Ilustrasi slogan di panel masuk: permukaan minyaknya lengkung gelombang logo yang diperbesar, di atasnya perjalanan jelantah: mesin, truk, batch, pembeli. Garis jejak memakai kurva yang sama. --}}
<svg viewBox="0 0 700 300" aria-hidden="true" {{ $attributes->class(['jejak block h-auto w-full shrink-0']) }}>
    {{-- Titik nol tiap benda ada di tengah atasnya; dasarnya tertutup minyak. --}}
    <g transform="translate(94 51) scale(0.74)">
        <path d="M-22 0h44l-6 14h-32Z" fill="#B9CDEA" />
        <rect x="-46" y="12" width="92" height="140" rx="14" fill="#fff" />
        <rect x="-32" y="28" width="38" height="28" rx="5" fill="#183262" />
        <rect x="16" y="28" width="18" height="66" rx="9" fill="#E9B44C" /><path d="M16 50V37a9 9 0 0 1 18 0v13c-6 4-12-4-18 0Z" fill="#DCE6F5" />
    </g>
    <g transform="translate(406 134) scale(0.74)">
        <path d="M-46 0h36a7 7 0 0 1 7 7v80h-50V7a7 7 0 0 1 7-7Z" fill="#fff" /><path d="M10 0h36a7 7 0 0 1 7 7v80H3V7a7 7 0 0 1 7-7Z" fill="#B9CDEA" />
        <path d="M-53 18h50M-53 46h50M3 18h50M3 46h50" stroke="#183262" stroke-width="3" />
    </g>
    <g transform="translate(562 88) scale(0.74)">
        <rect x="-48" y="0" width="40" height="170" rx="20" fill="#fff" />
        <path d="M-8 74l28-18v18l28-18v114H-8Z" fill="#B9CDEA" />
        <path d="M4 90h12v12H4ZM26 90h12v12H26Z" fill="#183262" />
    </g>

    {{-- Kurva sama dengan gelombang di logo. --}}
    <path d="M0 160C175 113 272 124 350 160S525 207 700 160V300H0Z" fill="#E9B44C" />

    <g transform="translate(202.5 66.2) rotate(7.1) scale(0.74)">
        <rect x="0" y="4" width="98" height="50" rx="25" fill="#fff" />
        <path d="M0 29C16 17 34 20 49 29s33 12 49 0a25 25 0 0 1-25 25H25A25 25 0 0 1 0 29Z" fill="#E9B44C" />
        <path d="M104 14h22a10 10 0 0 1 9 5.500l9 18a10 10 0 0 1 1 4.500v18h-41Z" fill="#fff" />
        <path d="M113 22h12a4 4 0 0 1 3.6 2.200L134 36h-21Z" fill="#183262" />
        <rect x="4" y="56" width="142" height="8" rx="4" fill="#B9CDEA" />
        <g fill="#0B1935" stroke="#fff" stroke-width="5"><circle cx="28" cy="68" r="12" /><circle cx="122" cy="68" r="12" /></g>
    </g>

    <g class="jejak-garis" stroke="#0B1935">
        <path d="M94.0 194.9C212.2 174.2 287.2 187.0 350.0 216.0S468.5 254.1 562.0 243.5" fill="none" stroke-width="2.5" stroke-dasharray="7 9" stroke-linecap="round" />
        <g fill="#fff" stroke-width="3"><circle cx="94" cy="194.9" r="5.5" /><circle cx="250" cy="187.6" r="5.5" /><circle cx="406" cy="236.1" r="5.5" /><circle cx="562" cy="243.5" r="5.5" /></g>
    </g>
</svg>
