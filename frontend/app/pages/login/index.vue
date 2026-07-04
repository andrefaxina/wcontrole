<template>
  <div class="page-login">
    <div class="login-card">
      <div class="card-header">
        <h2 class="card-title">wControle</h2>
        <p class="card-subtitle">Sistema de Controle Imobiliario</p>
      </div>

      <div class="card-body">
        <div class="field">
          <IconField>
            <InputIcon class="pi pi-building" />
            <InputText v-model="conta" placeholder="Conta" autocomplete="off" variant="filled" class="w-full" />
          </IconField>
        </div>

        <div class="field">
          <IconField>
            <InputIcon class="pi pi-user" />
            <InputText v-model="usuario" placeholder="Usuario" autocomplete="off" variant="filled" class="w-full" />
          </IconField>
        </div>

        <div class="field">
          <IconField>
            <InputIcon class="pi pi-lock" />
            <Password v-model="senha" placeholder="Senha" :feedback="false" toggleMask variant="filled" class="w-full" input-class="w-full" />
          </IconField>
        </div>

        <div v-if="msg" class="login-error">
          <i class="pi pi-exclamation-triangle" /> {{ msg }}
        </div>

        <Button label="Entrar" icon="pi pi-sign-in" class="w-full" :loading="loading" size="large" @click="login" />
      </div>
    </div>
  </div>
</template>

<script setup>
definePageMeta({ layout: 'login' })

const { $axios, $auth } = useNuxtApp()

const conta   = ref('')
const usuario = ref('')
const senha   = ref('')
const loading = ref(false)
const msg     = ref('')

async function login() {
  msg.value = ''
  if (!conta.value.trim())   { msg.value = 'Conta nao informada';   return }
  if (!usuario.value.trim()) { msg.value = 'Usuario nao informado'; return }
  if (!senha.value.trim())   { msg.value = 'Senha nao informada';   return }

  loading.value = true
  try {
    const { data } = await $axios.$post('/autenticacao', {
      service: 'login',
      conta: conta.value.trim(),
      usuario: usuario.value.trim(),
      senha: senha.value.trim()
    })

    if (!data.success) {
      msg.value = data.details || 'Erro ao autenticar'
      return
    }

    const payload = data.Data
    $auth.setUserToken(payload.token, payload.user)
    navigateTo('/')
  } catch {
    msg.value = 'Erro de conexao com o servidor'
  } finally {
    loading.value = false
  }
}
</script>

<style lang="scss" scoped>
.login-card {
  background: var(--p-surface-800);
  border: 1px solid var(--p-surface-700);
  border-radius: 12px;
  box-shadow: 0 4px 24px rgba(0, 0, 0, 0.3);
  overflow: hidden;
}

.card-header {
  text-align: center;
  padding: 2rem 2rem 1rem;

  .card-title {
    color: var(--p-primary-300);
    font-size: 1.75rem;
    font-weight: 700;
    margin: 0 0 0.25rem;
    letter-spacing: -0.5px;
  }

  .card-subtitle {
    color: var(--p-surface-400);
    font-size: 0.875rem;
    margin: 0;
  }
}

.card-body {
  padding: 0.5rem 2rem 2rem;

  .field {
    margin-bottom: 1rem;
  }

  .w-full { width: 100%; }
}

.login-error {
  display: flex;
  align-items: center;
  gap: 0.5rem;
  padding: 0.75rem 1rem;
  background: rgba(239, 68, 68, 0.12);
  border: 1px solid rgba(239, 68, 68, 0.25);
  border-radius: 8px;
  color: #fca5a5;
  font-size: 0.875rem;
  margin-bottom: 1rem;

  i { font-size: 1rem; }
}
</style>
