import { defineStore } from 'pinia'

export const useRouterControlStore = defineStore('routerControl', {

  state: () => ({
    routeName: ''
  })
})
