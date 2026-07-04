export function useGlobal() {
  const { $auth } = useNuxtApp()
  const config = useRuntimeConfig()

  const userFirstName = computed(() => {
    const user = $auth?.user
    if (!user) return ''
    const name = user.nome || user.name || user.login || ''
    return name.split(' ')[0]
  })

  const empresaSelecionada = computed(() => {
    try {
      const raw = localStorage.getItem('empresaCorrente')
      return raw ? JSON.parse(raw) : null
    } catch {
      return null
    }
  })

  const saudacao = computed(() => {
    const hour = new Date().getHours()
    if (hour < 12) return 'Bom dia'
    if (hour < 18) return 'Boa tarde'
    return 'Boa noite'
  })

  function doLogout() {
    $auth?.logout()
  }

  return {
    userFirstName,
    empresaSelecionada,
    saudacao,
    doLogout,
    config
  }
}
