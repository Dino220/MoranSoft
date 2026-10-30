import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
    ],

    safelist: [
        { pattern: /^insignia-/ },
    ],

    theme: {
        extend: {
            colors: {
                // Paleta «Azul cielo», elegida por el cliente (variante 4), con grises plomo de apoyo.
                marca: { DEFAULT: '#0C4A6E', claro: '#0F5B83', oscuro: '#082F49', suave: '#E0F2FE' },
                acento: { DEFAULT: '#0369A1', oscuro: '#075985', suave: '#E0F2FE' },
                cielo: { DEFAULT: '#0EA5E9', claro: '#38BDF8', suave: '#E0F2FE', palido: '#F0F9FF' },
                plomo: {
                    50: '#F8FAFC', 100: '#F1F5F9', 200: '#E2E8F0', 300: '#CBD5E1',
                    400: '#94A3B8', 600: '#475569', 700: '#334155', 800: '#1E293B', 900: '#0F172A',
                },
                fondo: '#F0F9FF',
                tinta: { DEFAULT: '#0F172A', suave: '#475569' },
                borde: '#CBD5E1',
                exito: '#2E7D32',
                alerta: '#F2A900',
                peligro: '#C62828',
            },
            fontFamily: {
                // Pareja «Dashboard Data» recomendada por ui-ux-pro-max: Fira Code para titulares y datos, Fira Sans para el texto.
                sans: ['"Fira Sans"', ...defaultTheme.fontFamily.sans],
                display: ['"Fira Code"', ...defaultTheme.fontFamily.mono],
                mono: ['"Fira Code"', ...defaultTheme.fontFamily.mono],
            },
        },
    },

    plugins: [forms],
};
