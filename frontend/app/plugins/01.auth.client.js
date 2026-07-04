export default defineNuxtPlugin((nuxtApp) => {
  const authStore = useAuthStore()

  const storage = {
    getUniversal(key) {
      try {
        const raw = localStorage.getItem(key)
        return raw ? JSON.parse(raw) : null
      } catch {
        return localStorage.getItem(key)
      }
    },
    setUniversal(key, value) {
      localStorage.setItem(key, JSON.stringify(value))
    },
    removeUniversal(key) {
      localStorage.removeItem(key)
    }
  }

  const $auth = {
    get loggedIn() {
      return authStore.loggedIn
    },

    get user() {
      return authStore.user
    },

    setUserToken(token, user) {
      storage.setUniversal('token', token)
      storage.setUniversal('user', user)
      authStore.token = token
      authStore.user = user
    },

    setUser(user) {
      storage.setUniversal('user', user)
      authStore.user = user
    },

    logout() {
      authStore.token = ''
      authStore.user = null
      storage.removeUniversal('token')
      storage.removeUniversal('user')
      storage.removeUniversal('empresaCorrente')
      navigateTo('/login')
    },

    $storage: storage
  }

  nuxtApp.provide('auth', $auth)
})
