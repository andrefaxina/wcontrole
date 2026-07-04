export default defineNuxtRouteMiddleware(async (to) => {
  if (!process.client) return

  const { $auth, $axios } = useNuxtApp()
  const permissaoStore = usePermissaoStore()

  if (to.path === '/login') {
    if ($auth?.loggedIn) return navigateTo('/')
    return
  }

  if (to.path === '/forbidden') return
  if (import.meta.dev && to.path === '/teste') return

  if (!$auth?.loggedIn) return navigateTo('/login')

  if (permissaoStore.permissoes.length === 0) {
    try {
      const response = await $axios.$post('/controleacesso', {
        service: 'verificarPermissaoDoUsuario'
      })
      const dados = response?.data || response
      permissaoStore.permissoes = dados?.permissoes || []
      permissaoStore.menu = dados?.menu || dados?.menus || []
      permissaoStore.notificacoes = dados?.notificacoes || 0
    } catch {
      /* backend indisponivel: segue sem restricao */
    }
  }
})
