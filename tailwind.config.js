/** @type {import('tailwindcss').Config} */
module.exports = {
  content: [
    './public/**/*.php',
  ],
  darkMode: 'class',
  theme: {
    extend: {
      colors: {
        bdgreen: {
          50: '#ecfdf5',
          100: '#d1fae5',
          500: '#10b981',
          600: '#059669',
          700: '#047857',
          800: '#065f46',
          900: '#064e3b',
        },
        bdred: {
          500: '#ef4444',
          600: '#dc2626',
        },
        cngyellow: {
          100: '#fef9c3',
          400: '#facc15',
          500: '#eab308',
          600: '#ca8a04',
          700: '#a16207',
        },
      },
    },
  },
  plugins: [],
};
