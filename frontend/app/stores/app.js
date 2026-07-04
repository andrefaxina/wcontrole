import { defineStore } from 'pinia'

export const useAppStore = defineStore('app', {
  state: () => ({
    nuxtReady: false
  })
})
