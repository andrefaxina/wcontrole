import { defineStore } from 'pinia'

export const useAuthStore = defineStore('auth', {
  state: () => ({
    token: '',
    user: null
  }),

  getters: {
    loggedIn: (state) => !!state.token
  }
})
