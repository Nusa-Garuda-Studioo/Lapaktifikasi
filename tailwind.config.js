/** @type {import('tailwindcss').Config} */
module.exports = {
    content: [
        './resources/views/**/*.blade.php',
        './resources/js/**/*.js',
        './app/View/**/*.php',
        './app/Livewire/**/*.php',
    ],
    corePlugins: {
        preflight: false,
    },
    theme: {
        extend: {
            fontFamily: {
                sans: ['"Plus Jakarta Sans"', '-apple-system', 'BlinkMacSystemFont', '"Segoe UI"', 'Roboto', 'sans-serif'],
                display: ['"Space Grotesk"', '"Plus Jakarta Sans"', 'sans-serif'],
                poppins: ['"Plus Jakarta Sans"', '-apple-system', 'BlinkMacSystemFont', 'sans-serif'],
            },
            colors: {
                brand: {
                    DEFAULT: '#5417D7',
                    dark: '#4312AD',
                    soft: '#F3EEFF',
                },
                ink: {
                    DEFAULT: '#111827',
                    secondary: '#4B5563',
                },
                surface: {
                    canvas: '#F8FAFC',
                    card: '#FFFFFF',
                },
            },
        },
    },
    plugins: [],
};
