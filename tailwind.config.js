import forms from '@tailwindcss/forms';

/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './resources/**/*.blade.php',
        './resources/**/*.js',
        './app/Services/**/*.php',
        './app/Http/Controllers/**/*.php',
    ],
    darkMode: 'class',
    theme: {
        extend: {
            colors: {
                ninja: {
                    dark: '#060812',
                    surface: '#0b0f1d',
                    card: '#101628',
                    cardHover: '#161e36',
                    border: 'rgba(255, 255, 255, 0.08)',
                    orange: '#ff5a1f',
                    cyan: '#06b6d4',
                    gold: '#fbbf24',
                    sharingan: '#f43f5e',
                },
                grade: {
                    UR: '#ec4899',
                    SSS: '#f97316',
                    SS: '#eab308',
                    S: '#ef4444',
                    A: '#8b5cf6',
                    B: '#3b82f6',
                    C: '#10b981',
                    D: '#64748b',
                },
            },
            fontFamily: {
                ninja: ['"Plus Jakarta Sans"', 'Inter', 'system-ui', 'sans-serif'],
                title: ['"Space Grotesk"', '"Plus Jakarta Sans"', 'sans-serif'],
                display: ['"Cinzel"', 'serif'],
                mono: ['"JetBrains Mono"', 'ui-monospace', 'monospace'],
            },
            boxShadow: {
                'glow-orange': '0 0 28px -4px rgba(255, 90, 31, 0.45)',
                'glow-cyan': '0 0 28px -4px rgba(6, 182, 212, 0.45)',
                'glow-gold': '0 0 28px -4px rgba(251, 191, 36, 0.45)',
                'glow-ur': '0 0 32px -4px rgba(236, 72, 153, 0.55)',
                'glass': '0 20px 50px -12px rgba(0, 0, 0, 0.65), inset 0 1px 0 0 rgba(255, 255, 255, 0.07)',
            },
            keyframes: {
                'fade-in': {
                    '0%': { opacity: '0', transform: 'translateY(8px)' },
                    '100%': { opacity: '1', transform: 'translateY(0)' },
                },
                'scale-up': {
                    '0%': { opacity: '0', transform: 'scale(0.96)' },
                    '100%': { opacity: '1', transform: 'scale(1)' },
                },
                'float-slow': {
                    '0%, 100%': { transform: 'translateY(0px)' },
                    '50%': { transform: 'translateY(-6px)' },
                },
            },
            animation: {
                'fade-in': 'fade-in 0.28s cubic-bezier(0.16, 1, 0.3, 1)',
                'scale-up': 'scale-up 0.24s cubic-bezier(0.16, 1, 0.3, 1)',
                'float-slow': 'float-slow 5s ease-in-out infinite',
            },
        },
    },
    plugins: [forms],
};
