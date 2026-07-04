import axios from 'axios'

export default defineNuxtPlugin((nuxtApp) => {
  const config = useRuntimeConfig()
  const errorStore = useErrorStore()
  const routerControlStore = useRouterControlStore()

  function createApi(baseURL) {
    const instance = axios.create({
      baseURL,
      timeout: Number(config.public.TIMEOUT) || 60000,
      headers: { 'Content-Type': 'application/json' }
    })

    instance.interceptors.request.use((cfg) => {
      const token = getToken()
      if (token) {
        cfg.headers.Authorization = `Bearer ${token}`
      }
      cfg.headers.RouteName = routerControlStore.routeName || ''
      return cfg
    })

    instance.$get = (url, params) => instance.get(url, { params })
    instance.$post = (url, data) => instance.post(url, data)
    instance.$put = (url, data) => instance.put(url, data)
    instance.$delete = (url, params) => instance.delete(url, { params })

    return instance
  }

  function getToken() {
    try {
      const raw = localStorage.getItem('token')
      return raw ? JSON.parse(raw) : null
    } catch {
      return localStorage.getItem('token')
    }
  }

  const $axios = createApi(config.public.BASE_URL)
  const $axiosService = createApi(config.public.SERVICE_URL)
  const $axiosReports = createApi(config.public.REPORT_URL)
  const $axiosAlternative = createApi(config.public.BASE_URL)
  const $axiosNative = createApi(config.public.BASE_URL)

  $axios.interceptors.response.use(
    (response) => response,
    (error) => {
      const msg =
        error?.response?.data?.mensagem ||
        error?.response?.data?.message ||
        error?.message ||
        'Erro de conexão'
      if (error.response?.status === 401) {
        const authStore = useAuthStore()
        authStore.token = ''
        authStore.user = null
        navigateTo('/login')
      } else if (error.response?.status !== 404) {
        errorStore.addError(msg, error.response?.data)
      }
      return Promise.reject(error)
    }
  )

  nuxtApp.provide('axios', $axios)
  nuxtApp.provide('axiosService', $axiosService)
  nuxtApp.provide('axiosReports', $axiosReports)
  nuxtApp.provide('axiosAlternative', $axiosAlternative)
  nuxtApp.provide('axiosNative', $axiosNative)
})
