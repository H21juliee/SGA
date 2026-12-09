<script setup>
const gradId = `lembra-bg-${Math.random().toString(36).slice(2, 9)}`;

defineProps({
    sizeClass: {
        type: String,
        default: 'w-9 h-9',
    },
});
</script>

<template>
    <svg
        :class="sizeClass"
        viewBox="0 0 64 64"
        fill="none"
        xmlns="http://www.w3.org/2000/svg"
        role="img"
        aria-label="Logo LEMBRA"
    >
        <defs>
            <linearGradient :id="gradId" x1="0" y1="0" x2="64" y2="64" gradientUnits="userSpaceOnUse">
                <stop offset="0%" stop-color="#003399" />
                <stop offset="100%" stop-color="#0044CC" />
            </linearGradient>
        </defs>

        <!-- Base institucional redondeada -->
        <rect width="64" height="64" rx="15" fill="#003399" />
        <rect width="64" height="64" rx="15" :fill="`url(#${gradId})`" />

        <!-- Barra tricolor institucional en esquina superior derecha -->
        <g>
            <rect x="40" y="10" width="5" height="2.6" rx="1.2" fill="#FCD116" />
            <rect x="45.8" y="10" width="5" height="2.6" rx="1.2" fill="#FFFFFF" />
            <rect x="51.6" y="10" width="5" height="2.6" rx="1.2" fill="#CE1126" />
        </g>

        <!-- Monograma geométrico "L" en dos pliegos -->
        <path
            d="M19 16.5C19 15.1193 20.1193 14 21.5 14H27.5C28.8807 14 30 15.1193 30 16.5V39.5L19 46.5V16.5Z"
            fill="#FFFFFF"
        />
        <path
            d="M19 46.5L30 39.5H45.5C46.8807 39.5 48 40.6193 48 42V47.5C48 48.8807 46.8807 50 45.5 50H21.5C20.1193 50 19 48.8807 19 47.5V46.5Z"
            fill="#DCE6FA"
        />
    </svg>
</template>
