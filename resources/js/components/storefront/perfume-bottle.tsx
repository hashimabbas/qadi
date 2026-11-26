import { cn } from '@/lib/utils';

/**
 * A vector hero bottle, standing in for product photography until the
 * client's shots are available. Deep navy glass, ornate gold collar and
 * cap, lit from the upper left — matching the lighting in the brand book.
 */
export function PerfumeBottle({ className }: { className?: string }) {
    return (
        <svg
            viewBox="0 0 360 620"
            fill="none"
            aria-hidden="true"
            className={cn('h-auto w-full', className)}
        >
            <defs>
                <linearGradient
                    id="pb-glass"
                    x1="80"
                    y1="190"
                    x2="300"
                    y2="600"
                >
                    <stop offset="0" stopColor="#24408A" />
                    <stop offset="0.35" stopColor="#102A63" />
                    <stop offset="0.7" stopColor="#09173F" />
                    <stop offset="1" stopColor="#050D34" />
                </linearGradient>
                <linearGradient id="pb-gold" x1="110" y1="20" x2="260" y2="180">
                    <stop offset="0" stopColor="#8A5E24" />
                    <stop offset="0.25" stopColor="#D4A258" />
                    <stop offset="0.5" stopColor="#F4E0B5" />
                    <stop offset="0.78" stopColor="#C58F47" />
                    <stop offset="1" stopColor="#7A5120" />
                </linearGradient>
                <linearGradient
                    id="pb-sheen"
                    x1="96"
                    y1="200"
                    x2="150"
                    y2="560"
                >
                    <stop offset="0" stopColor="#DEC6AC" stopOpacity="0.5" />
                    <stop offset="0.5" stopColor="#DEC6AC" stopOpacity="0.12" />
                    <stop offset="1" stopColor="#DEC6AC" stopOpacity="0" />
                </linearGradient>
                <radialGradient id="pb-halo" cx="0.5" cy="0.5" r="0.5">
                    <stop offset="0" stopColor="#C58F47" stopOpacity="0.34" />
                    <stop
                        offset="0.55"
                        stopColor="#153A67"
                        stopOpacity="0.18"
                    />
                    <stop offset="1" stopColor="#050D34" stopOpacity="0" />
                </radialGradient>
                <linearGradient id="pb-shadow" x1="0" y1="0" x2="0" y2="1">
                    <stop offset="0" stopColor="#0A1541" stopOpacity="0.85" />
                    <stop offset="1" stopColor="#050D34" stopOpacity="0" />
                </linearGradient>
            </defs>

            {/* Ambient halo behind the bottle */}
            <ellipse cx="180" cy="330" rx="180" ry="280" fill="url(#pb-halo)" />

            {/* Cap */}
            <path
                d="M138 58c0-14 19-24 42-24s42 10 42 24v16c0 10-19 17-42 17s-42-7-42-17V58Z"
                fill="url(#pb-gold)"
            />
            <path
                d="M132 86h96c6 0 10 5 9 11l-6 40c-1 7-7 12-14 12h-74c-7 0-13-5-14-12l-6-40c-1-6 3-11 9-11Z"
                fill="url(#pb-gold)"
            />
            {/* Fluting on the cap */}
            <g stroke="#6B4418" strokeOpacity="0.45" strokeWidth="1.5">
                <path d="M152 88v60M172 88v60M192 88v60M212 88v60" />
            </g>

            {/* Collar */}
            <path
                d="M146 150h68c5 0 9 4 9 9v20c0 5-4 9-9 9h-68c-5 0-9-4-9-9v-20c0-5 4-9 9-9Z"
                fill="url(#pb-gold)"
            />

            {/* Body */}
            <path
                d="M112 196c0-6 5-11 11-11h114c6 0 11 5 11 11l14 112c7 54 7 109 0 163l-4 33c-1 9-9 16-18 16H120c-9 0-17-7-18-16l-4-33c-7-54-7-109 0-163l14-112Z"
                fill="url(#pb-glass)"
            />
            {/* Glass highlight */}
            <path
                d="M126 200h18l-12 118c-6 56-6 112 0 168l4 34h-16l-4-34c-7-56-7-112 0-168l10-118Z"
                fill="url(#pb-sheen)"
            />
            {/* Base band */}
            <path
                d="M104 486h152l-3 23c-1 9-9 16-18 16H125c-9 0-17-7-18-16l-3-23Z"
                fill="url(#pb-gold)"
                fillOpacity="0.9"
            />
            <g stroke="#6B4418" strokeOpacity="0.4" strokeWidth="1.2">
                <path d="M124 490v31M148 490v31M172 490v31M196 490v31M220 490v31" />
            </g>

            {/* Label plate */}
            <rect
                x="126"
                y="300"
                width="108"
                height="76"
                rx="3"
                fill="#050D34"
                fillOpacity="0.55"
                stroke="url(#pb-gold)"
                strokeWidth="1.2"
            />
            <text
                x="180"
                y="332"
                textAnchor="middle"
                fill="#DEC6AC"
                fontSize="19"
                letterSpacing="3"
                fontFamily="Archivo, sans-serif"
            >
                QADi
            </text>
            <text
                x="180"
                y="352"
                textAnchor="middle"
                fill="#C58F47"
                fontSize="8.5"
                letterSpacing="2.2"
                fontFamily="Archivo, sans-serif"
            >
                EAU DE PARFUM
            </text>
            <text
                x="180"
                y="366"
                textAnchor="middle"
                fill="#A89B85"
                fontSize="7"
                letterSpacing="1.6"
                fontFamily="Archivo, sans-serif"
            >
                100 ML · 3.4 FL.OZ.
            </text>

            {/* Reflection on the plinth */}
            <ellipse
                cx="180"
                cy="546"
                rx="104"
                ry="16"
                fill="url(#pb-shadow)"
            />
            <path
                d="M112 530h136l-12 44c-2 7-8 11-15 11h-82c-7 0-13-4-15-11l-12-44Z"
                fill="url(#pb-glass)"
                fillOpacity="0.28"
            />
        </svg>
    );
}
