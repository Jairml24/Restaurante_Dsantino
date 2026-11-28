import defaultTheme from "tailwindcss/defaultTheme";
import forms from "@tailwindcss/forms";

// Color de acento único del proyecto: se define con variables CSS en resources/css/app.css
const primary = Object.fromEntries(
    [50, 100, 200, 300, 400, 500, 600, 700, 800, 900].map((n) => [
        n,
        `rgb(var(--primary-${n}) / <alpha-value>)`,
    ]),
);

/** @type {import('tailwindcss').Config} */
export default {
    content: [
        "./vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php",
        "./storage/framework/views/*.php",
        "./resources/views/**/*.blade.php",
        "./resources/js/**/*.vue",
    ],

    theme: {
        extend: {
            fontFamily: {
                sans: ["Figtree", ...defaultTheme.fontFamily.sans],
            },
            colors: {
                primary,
            },
        },
    },

    plugins: [forms],
};
