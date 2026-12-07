/** @type {import('tailwindcss').Config} */
export default {
  content: [
    "./resources/**/*.blade.php",
    "./resources/**/*.js",
  ],
  theme: {
    extend: {
      colors: {
        tealpro: {
          primary: '#0F766E',
          secondary: '#14B8A6',
          sidebar: '#073B3A',
          active: '#0D9488',
          light: '#CCFBF1',
          page: '#F4F8F8',
          card: '#FFFFFF',
          border: '#E2E8F0',
          heading: '#163A3A',
          body: '#526568',
          muted: '#94A3A8',
        },
        eg: {
          navy: '#163A3A',
          green: '#14B8A6',
          g6: '#0F766E',
          g7: '#0D9488',
          tint: '#CCFBF1',
          cool: '#F4F8F8',
          ink: '#526568',
          muted: '#94A3A8',
          border: '#E2E8F0',
          red: '#DC2626',
          yellow: '#D97706',
          sky: '#14B8A6',
        },
        app: {
          primary: '#0F766E',
          navy: '#073B3A',
          gradStart: '#073B3A',
          gradEnd: '#0F766E',
        }
      },
      fontFamily: {
        sans: ['Poppins', 'system-ui', '-apple-system', 'Segoe UI', 'sans-serif'],
        mono: ['"Azeret Mono"', 'ui-monospace', 'Menlo', 'monospace'],
        app: ['Inter', 'system-ui', '-apple-system', 'Segoe UI', 'Roboto', 'sans-serif'],
        appMono: ['"JetBrains Mono"', 'ui-monospace', 'SFMono-Regular', 'Menlo', 'monospace'],
      },
      boxShadow: {
        'eg-sm': '0 2px 6px rgba(7,59,58,.06), 0 1px 2px rgba(7,59,58,.04)',
        'eg-md': '0 8px 24px rgba(7,59,58,.08), 0 2px 6px rgba(7,59,58,.05)',
        'eg-lg': '0 18px 48px rgba(7,59,58,.12), 0 4px 12px rgba(7,59,58,.06)',
        'eg-xl': '0 32px 80px rgba(7,59,58,.16), 0 8px 24px rgba(7,59,58,.08)',
      }
    },
  },
  plugins: [],
}
