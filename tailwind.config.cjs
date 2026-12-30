/** @type {import('tailwindcss').Config} */
globalThis.tailwind = globalThis.tailwind || {};
globalThis.tailwind.config = {
  darkMode: 'class',
  theme: {
    extend: {
      colors: {
        'primary': '#4B533E',
        'on-primary': '#FFFFFF',
        'primary-dark': '#2B3320',
        'on-primary-dark': '#FFFFFF',
        'footer-bg': '#22261E',
        'on-footer': '#F0EFEA',
        'on-footer-muted': '#C4C3BC',
        'surface': '#F7F5F0',
        'surface-card': '#FAF9F6',
        'surface-beige': '#EFECE6',
        'surface-topbar': '#ECEAE4',
        'on-surface': '#1E1F1C',
        'on-surface-muted': '#555652',
        'outline-subtle': '#E2DFD7',
        'outline-strong': '#2B2D28',
      },
      borderRadius: {
        'none': '0px',
        'xs': '2px',
        'sm': '4px',
        'full': '9999px',
      },
      spacing: {
        'gutter-xs': '4px',
        'gutter-sm': '8px',
        'gutter-md': '16px',
        'gutter-lg': '24px',
        'gutter-xl': '32px',
        'section-sm': '40px',
        'section-md': '56px',
        'section-lg': '72px',
        'page-margin': '32px',
      },
      fontFamily: {
        'display': ['"Playfair Display"', 'sans-serif'],
        'headline': ['"Playfair Display"', 'sans-serif'],
        'title': ['"Inter"', 'sans-serif'],
        'body': ['"Inter"', 'sans-serif'],
        'label': ['"Inter"', 'sans-serif'],
      },
      fontSize: {
        'display-lg': ['48px', { lineHeight: '54px', letterSpacing: '-0.5px', fontWeight: '500' }],
        'display-lg-mobile': ['32px', { lineHeight: '38px', letterSpacing: '-0.25px', fontWeight: '500' }],
        'headline-lg': ['34px', { lineHeight: '42px', letterSpacing: '-0.25px', fontWeight: '500' }],
        'headline-lg-mobile': ['28px', { lineHeight: '34px', letterSpacing: '-0.2px', fontWeight: '500' }],
        'headline-md': ['28px', { lineHeight: '34px', letterSpacing: '-0.15px', fontWeight: '500' }],
        'headline-sm': ['20px', { lineHeight: '26px', letterSpacing: '0px', fontWeight: '500' }],
        'title-md': ['15px', { lineHeight: '22px', letterSpacing: '0px', fontWeight: '600' }],
        'body-lg': ['15px', { lineHeight: '24px', letterSpacing: '0px', fontWeight: '400' }],
        'body-md': ['13px', { lineHeight: '20px', letterSpacing: '0px', fontWeight: '400' }],
        'body-sm': ['12px', { lineHeight: '18px', letterSpacing: '0px', fontWeight: '400' }],
        'label-lg': ['12px', { lineHeight: '14px', letterSpacing: '0.8px', fontWeight: '600' }],
        'label-sm': ['12px', { lineHeight: '14px', letterSpacing: '1.2px', fontWeight: '500' }],
      },
      transitionDuration: {
        'state-change': '150ms',
      },
      transitionDelay: {
        'state-change': '0ms',
      },
      transitionTimingFunction: {
        'state-change': 'ease-out',
      },
    },
  },
};
if (typeof module !== 'undefined') module.exports = globalThis.tailwind.config;

module.exports.content=["./*.html","./site-enhancements.js","./gallery.js"];
module.exports.plugins=[require("@tailwindcss/forms"),require("@tailwindcss/container-queries")];
