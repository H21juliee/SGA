import { ref, readonly } from 'vue';

const STORAGE_KEY = 'sga-theme';
const theme = ref('light');
let initialized = false;

function applyTheme(value) {
    const isDark = value === 'dark';
    const root = document.documentElement;
    root.classList.toggle('dark', isDark);

    const metaTheme = document.querySelector('meta[name="theme-color"]');
    if (metaTheme) {
        metaTheme.setAttribute('content', isDark ? '#1E2024' : '#003399');
    }
}

export function useTheme() {
    if (!initialized && typeof window !== 'undefined') {
        const saved = localStorage.getItem(STORAGE_KEY);
        if (saved === 'dark' || saved === 'light') {
            theme.value = saved;
        } else if (document.documentElement.classList.contains('dark')) {
            theme.value = 'dark';
        }
        applyTheme(theme.value);
        initialized = true;
    }

    function setTheme(value) {
        theme.value = value === 'dark' ? 'dark' : 'light';
        localStorage.setItem(STORAGE_KEY, theme.value);
        applyTheme(theme.value);
    }

    function toggleTheme() {
        setTheme(theme.value === 'dark' ? 'light' : 'dark');
    }

    return {
        theme: readonly(theme),
        isDark: () => theme.value === 'dark',
        setTheme,
        toggleTheme,
    };
}
