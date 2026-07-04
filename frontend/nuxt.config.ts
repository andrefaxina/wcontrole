import Aura from '@primeuix/themes/aura'
import { definePreset } from '@primeuix/themes'

const GrafiteCiano = definePreset(Aura, {
  semantic: {
    primary: {
      50: '{cyan.50}',
      100: '{cyan.100}',
      200: '{cyan.200}',
      300: '{cyan.300}',
      400: '{cyan.400}',
      500: '{cyan.500}',
      600: '{cyan.600}',
      700: '{cyan.700}',
      800: '{cyan.800}',
      900: '{cyan.900}',
      950: '{cyan.950}'
    },
    colorScheme: {
      dark: {
        surface: {
          0: '#ffffff',
          50: '#f8f9fa',
          100: '#e9ecef',
          200: '#dee2e6',
          300: '#ced4da',
          400: '#adb5bd',
          500: '#6c757d',
          600: '#495057',
          700: '#343a40',
          800: '#262b35',
          900: '#1a1d24',
          950: '#13161c'
        }
      }
    }
  }
})

export default defineNuxtConfig({
  ssr: false,
  compatibilityDate: '2025-06-15',
  devtools: { enabled: true },

  modules: ['@pinia/nuxt', '@primevue/nuxt-module'],

  primevue: {
    options: {
      theme: {
        preset: GrafiteCiano,
        options: {
          darkModeSelector: '.poper-dark'
        }
      }
    }
  },

  css: [
    'primeicons/primeicons.css',
    '~/assets/scss/main.scss'
  ],

  runtimeConfig: {
    public: {
      BASE_URL: process.env.BASE_URL || '',
      SERVICE_URL: process.env.SERVICE_URL || '',
      REPORT_URL: process.env.REPORT_URL || '',
      PRINTER_URL: process.env.PRINTER_URL || '',
      PRINTER_MIN_VERSION: process.env.PRINTER_MIN_VERSION || '',
      PROJECT_TITLE: process.env.PROJECT_TITLE || 'wControle',
      TIMEOUT: process.env.TIMEOUT || '60000',
      DEV_BYPASS_AUTH: process.env.NUXT_PUBLIC_DEV_BYPASS_AUTH || ''
    }
  },

  app: {
    head: {
      title: process.env.PROJECT_TITLE || 'wControle',
      htmlAttrs: { lang: 'pt-BR' },
      meta: [
        { charset: 'utf-8' },
        { name: 'viewport', content: 'width=device-width, initial-scale=1' },
        { hid: 'description', name: 'description', content: '' },
        { name: 'format-detection', content: 'telephone=no' }
      ],
      link: [{ rel: 'icon', type: 'image/x-icon', href: '/favicon.ico' }]
    }
  },

  imports: {
    dirs: ['stores']
  },

  vite: {
    css: {
      preprocessorOptions: {
        scss: {
          quietDeps: true
        }
      }
    }
  }
})
