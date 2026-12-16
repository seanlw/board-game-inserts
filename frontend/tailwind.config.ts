import type { Config } from "tailwindcss";
import defaultTheme from "tailwindcss/defaultTheme";

const config: Config = {
  darkMode: ["class"],
  content: ["./index.html", "./src/**/*.{js,ts,jsx,tsx}"],
  theme: {
    extend: {
      fontFamily: {
        sans: ['"Plus Jakarta Sans Variable"', ...defaultTheme.fontFamily.sans],
      },
      colors: {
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
          ink: "hsl(var(--primary-ink))",
          soft: "hsl(var(--primary-soft))",
          50: "#eef5fd",
          100: "#d9e8fb",
          200: "#b6d3f6",
          300: "#86b6ef",
          400: "#5294e6",
          500: "#2675d9",
          600: "#1d5fb8",
          700: "#194c93",
          800: "#173f76",
          900: "#152f55",
          950: "#0d1d36",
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
        violet: {
          DEFAULT: "hsl(var(--violet))",
          soft: "hsl(var(--violet-soft))",
          ink: "hsl(var(--violet-ink))",
        },
        teal: {
          DEFAULT: "hsl(var(--teal))",
          soft: "hsl(var(--teal-soft))",
          ink: "hsl(var(--teal-ink))",
        },
        coral: {
          DEFAULT: "hsl(var(--coral))",
          soft: "hsl(var(--coral-soft))",
          ink: "hsl(var(--coral-ink))",
        },
        pink: {
          DEFAULT: "hsl(var(--pink))",
          soft: "hsl(var(--pink-soft))",
          ink: "hsl(var(--pink-ink))",
        },
        success: {
          DEFAULT: "hsl(var(--success))",
          foreground: "hsl(0, 0%, 100%)",
          soft: "hsl(var(--success-soft))",
          ink: "hsl(var(--success-ink))",
        },
        warning: {
          DEFAULT: "hsl(var(--warning))",
          foreground: "hsl(0, 0%, 100%)",
          soft: "hsl(var(--warning-soft))",
          ink: "hsl(var(--warning-ink))",
        },
        info: {
          DEFAULT: "hsl(var(--primary))",
          foreground: "hsl(var(--primary-foreground))",
        },
        // Fixed, theme-independent fills for avatar initials: all pass 4.5:1 with white text
        avatar: {
          violet: "#5b3fd9",
          coral: "#b8431a",
          teal: "#0a6f7e",
          pink: "#b5216b",
          blue: "#1d5fb8",
        },
        border: "hsl(var(--border))",
        input: "hsl(var(--input))",
        ring: "hsl(var(--ring))",
        chart: {
          "1": "hsl(var(--chart-1))",
          "2": "hsl(var(--chart-2))",
          "3": "hsl(var(--chart-3))",
          "4": "hsl(var(--chart-4))",
          "5": "hsl(var(--chart-5))",
        },
      },
      borderRadius: {
        lg: "var(--radius)",
        md: "calc(var(--radius) - 2px)",
        sm: "calc(var(--radius) - 4px)",
        xl: "1.125rem",
        "2xl": "1.375rem",
        full: "9999px",
      },
      boxShadow: {
        card: "var(--shadow-card)",
        "card-hover": "var(--shadow-card-hover)",
        primary: "var(--shadow-primary)",
        "primary-lg": "var(--shadow-primary-lg)",
        modal: "0 25px 50px -12px rgba(0, 0, 0, 0.25)",
      },
      fontSize: {
        xs: ["0.75rem", { lineHeight: "1.5" }],
        sm: ["0.875rem", { lineHeight: "1.5" }],
        base: ["1rem", { lineHeight: "1.5" }],
        lg: ["1.125rem", { lineHeight: "1.4" }],
        xl: ["1.25rem", { lineHeight: "1.3" }],
        "2xl": ["1.5rem", { lineHeight: "1.2" }],
        "3xl": ["1.875rem", { lineHeight: "1.2" }],
      },
      fontWeight: {
        normal: "500",
        semibold: "600",
        bold: "700",
        extrabold: "800",
      },
    },
  },
  plugins: [require("tailwindcss-animate")],
};

export default config;
