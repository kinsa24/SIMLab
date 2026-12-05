import forms from "@tailwindcss/forms";

/** @type {import('tailwindcss').Config} */
export default {
    darkMode: "class",

    content: [
        "./resources/js/**/*.{vue,js,ts,jsx,tsx}",
        "./resources/views/**/*.blade.php",
    ],

    theme: {
        extend: {
            fontFamily: {
                sans: [
                    '"Roboto Variable"',
                    "Roboto",
                    "Arial",
                    "Tahoma",
                    "sans-serif",
                ],
                jakarta: [
                    '"Plus Jakarta Sans Variable"',
                    '"Plus Jakarta Sans"',
                    "Arial",
                    "sans-serif",
                ],
                nunito: [
                    '"Roboto Variable"',
                    "Roboto",
                    "Arial",
                    "Tahoma",
                    "sans-serif",
                ],
                inter: [
                    '"Inter Variable"',
                    "Inter",
                    "-apple-system",
                    "BlinkMacSystemFont",
                    '"Segoe UI"',
                    "sans-serif",
                ],
            },
            zIndex: {
                1: "1",
            },
            spacing: {
                1.1: "0.275rem",
            },
            colors: {
                brand: {
                    50: "#ECF3FF",
                    100: "#DDE9FF",
                    200: "#C2D6FF",
                    300: "#9CB9FF",
                    400: "#7592FF",
                    500: "#465FFF",
                    600: "#3641F5",
                    700: "#2A31D8",
                    800: "#252DAE",
                    900: "#262E89",
                    950: "#161950",
                },
                background: "hsl(var(--background))",
                foreground: "hsl(var(--foreground))",
                card: {
                    DEFAULT: "hsl(var(--card))",
                    foreground: "hsl(var(--card-foreground))",
                },
                popover: {
                    DEFAULT: "hsl(var(--popover))",
                    foreground: "hsl(var(--popover-foreground))",
                },
                primary: {
                    DEFAULT: "hsl(var(--primary))",
                    foreground: "hsl(var(--primary-foreground))",
                },
                secondary: {
                    DEFAULT: "hsl(var(--secondary))",
                    foreground: "hsl(var(--secondary-foreground))",
                },
                muted: {
                    DEFAULT: "hsl(var(--muted))",
                    foreground: "hsl(var(--muted-foreground))",
                },
                accent: {
                    DEFAULT: "hsl(var(--accent))",
                    foreground: "hsl(var(--accent-foreground))",
                },
                destructive: {
                    DEFAULT: "hsl(var(--destructive))",
                    foreground: "hsl(var(--destructive-foreground))",
                },
                success: {
                    DEFAULT: "hsl(var(--success))",
                    foreground: "hsl(var(--success-foreground))",
                },
                warning: {
                    DEFAULT: "hsl(var(--warning))",
                    foreground: "hsl(var(--warning-foreground))",
                },
                info: {
                    DEFAULT: "hsl(var(--info))",
                    foreground: "hsl(var(--info-foreground))",
                },
                border: "hsl(var(--border))",
                input: "hsl(var(--input))",
                ring: "hsl(var(--ring))",
                link: "hsl(var(--link))",
                chart: {
                    1: "hsl(var(--chart-1))",
                    2: "hsl(var(--chart-2))",
                    3: "hsl(var(--chart-3))",
                    4: "hsl(var(--chart-4))",
                    5: "hsl(var(--chart-5))",
                },
            },
            fontSize: {
                "theme-sm": [
                    "0.875rem",
                    {
                        lineHeight: "1.25rem",
                    },
                ],
            },
            borderRadius: {
                lg: "var(--radius)",
                md: "calc(var(--radius) - 2px)",
                sm: "calc(var(--radius) - 4px)",
            },
        },
    },

    plugins: [forms, require("tailwindcss-animate")],
};
