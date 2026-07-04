import { defineStore } from 'pinia'

export const useErrorStore = defineStore('error', {
  state: () => ({
    listMessage: []
  }),

  actions: {
    addError(message, responseData) {
      const entry = {
        id: Date.now(),
        timestamp: new Date().toISOString(),
        message,
        severity: 'error',
        details: responseData || null
      }
      this.listMessage.unshift(entry)
      if (this.listMessage.length > 500) {
        this.listMessage.pop()
      }
    },

    addMessage(message, severity = 'info') {
      const entry = {
        id: Date.now(),
        timestamp: new Date().toISOString(),
        message,
        severity,
        details: null
      }
      this.listMessage.unshift(entry)
      if (this.listMessage.length > 500) {
        this.listMessage.pop()
      }
    }
  }
})
