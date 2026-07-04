import { defineStore } from 'pinia'

export const usePermissaoStore = defineStore('permissao', {
  state: () => ({
    permissoes: [],
    menu: [],
    notificacoes: 0
  })
})
