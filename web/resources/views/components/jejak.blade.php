{{-- Ilustrasi slogan di panel masuk: permukaan minyaknya lengkung gelombang logo yang diperbesar, di atasnya perjalanan jelantah dari mesin sampai pembeli. --}}
<svg viewBox="0 0 700 380" aria-hidden="true" {{ $attributes->class(['jejak block h-auto w-full shrink-0']) }}>
    <defs>
        <clipPath id="jejak-jendela"><rect x="100" y="76" width="18" height="70" rx="9" /></clipPath>
        <g id="jejak-drum"><rect width="50" height="66" rx="7" /><path d="M0 21h50M0 45h50" stroke="#183262" stroke-width="3" /></g>
    </defs>

    {{-- Mesin: jelantah dituang dari atas, jendela di sampingnya menunjukkan isi. --}}
    <g transform="translate(22 0)">
        <path d="M82 2c7 8.500 13 15 13 22.500a13 13 0 0 1-26 0C69 17 75 10.500 82 2Z" fill="#E9B44C" />
        <path d="M60 48h44l-6 14H66Z" fill="#B9CDEA" />
        <rect x="38" y="60" width="92" height="150" rx="14" fill="#fff" />
        <rect x="50" y="76" width="38" height="28" rx="5" fill="#183262" />
        <path d="M57 90h16M57 97h10" stroke="#E9B44C" stroke-width="3" stroke-linecap="round" />
        <rect x="50" y="114" width="38" height="8" rx="4" fill="#B9CDEA" />
        <g clip-path="url(#jejak-jendela)"><path d="M100 76h18v70h-18Z" fill="#DCE6F5" /><path d="M100 100c6-5 12 5 18 0v46h-18Z" fill="#E9B44C" /></g>
    </g>

    {{-- Batch: drum yang digabung, satu label. --}}
    <g fill="#DCE6F5"><use href="#jejak-drum" x="408" y="152" /><use href="#jejak-drum" x="464" y="152" /></g>
    <use href="#jejak-drum" x="436" y="82" fill="#fff" />
    <rect x="446" y="106" width="30" height="18" rx="3" fill="#E9B44C" /><path d="M452 111v8M457 111v8M461 111v8M466 111v8M470 111v8" stroke="#0B1935" stroke-width="2" />

    {{-- Pembeli: tangki olah dan gedungnya. --}}
    <g transform="translate(-20 0)">
        <rect x="556" y="58" width="40" height="170" rx="20" fill="#fff" />
        <path d="M556 104h40M556 146h40" stroke="#183262" stroke-width="3" />
        <path d="M596 92h14v26" stroke="#B9CDEA" stroke-width="6" fill="none" />
        <path d="M602 122l28-18v18l28-18v124h-56Z" fill="#DCE6F5" />
        <path d="M612 140h12v12h-12ZM634 140h12v12h-12ZM612 162h12v12h-12ZM634 162h12v12h-12Z" fill="#183262" />
    </g>

    {{-- Kurva sama dengan gelombang di logo. --}}
    <path d="M0 180C175 133 272 144 350 180S525 227 700 180V380H0Z" fill="#E9B44C" />
    {{-- Truk tangki, rodanya di atas permukaan. --}}
    <g transform="translate(221 64) rotate(11.9)">
        <rect x="0" y="4" width="98" height="50" rx="25" fill="#fff" />
        <path d="M0 29C16 17 34 20 49 29s33 12 49 0a25 25 0 0 1-25 25H25A25 25 0 0 1 0 29Z" fill="#E9B44C" />
        <path d="M104 14h22a10 10 0 0 1 9 5.500l9 18a10 10 0 0 1 1 4.500v18h-41Z" fill="#fff" />
        <path d="M113 22h12a4 4 0 0 1 3.600 2.200L134 36h-21Z" fill="#183262" />
        <rect x="4" y="56" width="142" height="8" rx="4" fill="#B9CDEA" />
        <g fill="#0B1935" stroke="#fff" stroke-width="5"><circle cx="28" cy="68" r="12" /><circle cx="58" cy="68" r="12" /><circle cx="122" cy="68" r="12" /></g>
    </g>

    <g class="jejak-garis" fill="none" stroke="#0B1935">
        <path d="M106 187L124 184L142 182L160 180L178 179L196 179L214 179L232 180L250 182L268 184L286 188L304 193L322 199L340 206L358 214L376 221L394 227L412 232L430 235L448 238L466 240L484 241L502 241L520 241L538 240L556 238L574 236L592 233L592 233" stroke-width="3" stroke-dasharray="1 9" stroke-linecap="round" />
        <g fill="#fff" stroke-width="4"><circle cx="106" cy="187" r="7" /><circle cx="280" cy="187" r="7" /><circle cx="461" cy="240" r="7" /><circle cx="592" cy="233" r="7" /></g>
    </g>
    <g fill="#0B1935" font-size="17" font-weight="600" text-anchor="middle"><text x="106" y="217">{{ __('Mesin') }}</text><text x="280" y="217">{{ __('Truk') }}</text><text x="461" y="270">{{ __('Batch') }}</text><text x="592" y="263">{{ __('Pembeli') }}</text></g>
</svg>
