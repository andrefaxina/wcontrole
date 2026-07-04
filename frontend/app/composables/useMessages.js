export function useMessages() {
  const toast = useToast()
  const confirm = useConfirm()
  const errorStore = useErrorStore()

  function showToast(message, severity = 'info', summary = '') {
    toast.add({ severity, summary, detail: message, life: 5000 })
    errorStore.addMessage(message, severity)
  }

  function confirmDialog({ message, header = 'Confirmação', acceptLabel = 'Sim', rejectLabel = 'Não' } = {}) {
    return new Promise((resolve) => {
      confirm.require({
        message,
        header,
        acceptLabel,
        rejectLabel,
        accept: () => resolve(true),
        reject: () => resolve(false)
      })
    })
  }

  return { showToast, confirmDialog }
}
