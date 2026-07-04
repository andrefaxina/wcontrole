<template>
  <div class="page-empresa">
    <div v-if="loading" class="loader">
      <i class="pi pi-spin pi-spinner" />
      <span>Carregando dados da empresa...</span>
    </div>

    <div v-else-if="erro" class="erro">
      <i class="pi pi-exclamation-triangle" />
      <span>{{ erro }}</span>
    </div>

    <form v-else @submit.prevent="salvar">
      <Card class="card-section">
        <template #title>Dados da Empresa</template>
        <template #content>
          <div class="form-grid">
            <div class="field">
              <label>Nome <span class="required">*</span></label>
              <InputText v-model="form.nome" variant="filled" class="w-full" :invalid="!!formErrors.nome" />
              <small v-if="formErrors.nome" class="field-error">{{ formErrors.nome }}</small>
            </div>
            <div class="field">
              <label>Razao Social</label>
              <InputText v-model="form.razao_social" variant="filled" class="w-full" />
            </div>
            <div class="field">
              <label>Nome Fantasia</label>
              <InputText v-model="form.fantasia" variant="filled" class="w-full" />
            </div>
            <div class="field">
              <label>CNPJ</label>
              <InputMask v-model="form.cnpj" mask="99.999.999/9999-99" variant="filled" class="w-full" />
            </div>
            <div class="field">
              <label>Insc. Estadual</label>
              <InputText v-model="form.ie" variant="filled" class="w-full" />
            </div>
            <div class="field">
              <label>Insc. Municipal</label>
              <InputText v-model="form.im" variant="filled" class="w-full" />
            </div>
            <div class="field">
              <label>CRECI</label>
              <InputText v-model="form.creci" variant="filled" class="w-full" />
            </div>
            <div class="field field-switch">
              <label>Ativo</label>
              <ToggleSwitch v-model="formAtivo" />
            </div>
          </div>
        </template>
      </Card>

      <Card class="card-section">
        <template #title>Contato</template>
        <template #content>
          <div class="form-grid">
            <div class="field">
              <label>E-mail</label>
              <InputText v-model="form.email" variant="filled" class="w-full" />
            </div>
            <div class="field">
              <label>Site</label>
              <InputText v-model="form.site" variant="filled" class="w-full" />
            </div>
            <div class="field">
              <label>Telefone 1</label>
              <InputMask v-model="form.fone1" mask="(99) 99999-9999" variant="filled" class="w-full" />
            </div>
            <div class="field">
              <label>Telefone 2</label>
              <InputMask v-model="form.fone2" mask="(99) 99999-9999" variant="filled" class="w-full" />
            </div>
            <div class="field">
              <label>WhatsApp</label>
              <InputMask v-model="form.whatsapp" mask="(99) 99999-9999" variant="filled" class="w-full" />
            </div>
          </div>
        </template>
      </Card>

      <Card class="card-section">
        <template #title>Endereco</template>
        <template #content>
          <div class="form-grid">
            <div class="field">
              <label>CEP</label>
              <InputMask v-model="form.cep" mask="99999-999" variant="filled" class="w-full" />
            </div>
            <div class="field field-span-2">
              <label>Logradouro</label>
              <InputText v-model="form.endereco" variant="filled" class="w-full" />
            </div>
            <div class="field">
              <label>Numero</label>
              <InputText v-model="form.end_numero" variant="filled" class="w-full" />
            </div>
            <div class="field">
              <label>Complemento</label>
              <InputText v-model="form.complemento" variant="filled" class="w-full" />
            </div>
            <div class="field">
              <label>Bairro</label>
              <InputText v-model="form.bairro" variant="filled" class="w-full" />
            </div>
            <div class="field">
              <label>Cidade</label>
              <InputText v-model="form.cidade" variant="filled" class="w-full" />
            </div>
          </div>
        </template>
      </Card>

      <div class="form-actions">
        <Button label="Salvar" type="submit" icon="pi pi-check" :loading="saving" size="large" />
      </div>
    </form>
  </div>
</template>

<script setup>
definePageMeta({
  meta: { title: 'Empresa' }
})

const { $axios } = useNuxtApp()
const { showToast } = useMessages()
const authStore = useAuthStore()

const loading = ref(true)
const saving  = ref(false)
const erro    = ref('')

const form = ref({
  nome: '',
  razao_social: '',
  fantasia: '',
  cnpj: '',
  ie: '',
  im: '',
  creci: '',
  ativo: 'S',
  email: '',
  site: '',
  fone1: '',
  fone2: '',
  whatsapp: '',
  cep: '',
  endereco: '',
  end_numero: '',
  complemento: '',
  bairro: '',
  cidade: ''
})

const formErrors = ref({
  nome: ''
})

const formAtivo = computed({
  get: () => form.value.ativo === 'S',
  set: (val) => { form.value.ativo = val ? 'S' : 'N' }
})

onMounted(async () => {
  const idconta = authStore.user?.idconta
  if (!idconta) {
    erro.value = 'Empresa nao identificada. Faca login novamente.'
    loading.value = false
    return
  }

  try {
    const { data } = await $axios.$post('/empresa', {
      service: 'find',
      idconta
    })

    if (!data.success) {
      erro.value = data.message || data.details || 'Erro ao carregar dados da empresa'
      return
    }

    const record = data.Data
    if (record) {
      Object.keys(form.value).forEach(key => {
        if (record[key] !== undefined && record[key] !== null) {
          form.value[key] = record[key]
        }
      })
    }
  } catch {
    erro.value = 'Erro de conexao ao carregar dados da empresa'
  } finally {
    loading.value = false
  }
})

function validar() {
  formErrors.value = { nome: '' }

  if (!form.value.nome?.trim()) {
    formErrors.value.nome = 'Nome e obrigatorio'
    return false
  }
  return true
}

async function salvar() {
  if (!validar()) return

  saving.value = true
  try {
    const idconta = authStore.user.idconta
    const campos = { ...form.value, nome: form.value.nome?.trim() }
    delete campos.created
    delete campos.updated

    const { data } = await $axios.$post('/empresa', {
      service: 'update',
      idconta,
      campos
    })

    if (!data.success) {
      showToast(data.message || data.details || 'Erro ao salvar', 'error', 'Erro')
      return
    }

    showToast('Dados da empresa atualizados com sucesso', 'success', 'Sucesso')
  } catch {
    showToast('Erro de conexao ao salvar', 'error', 'Erro')
  } finally {
    saving.value = false
  }
}
</script>

<style lang="scss" scoped>
.page-empresa {
  max-width: 900px;
  margin: 0 auto;
}

.loader,
.erro {
  display: flex;
  align-items: center;
  gap: 0.75rem;
  padding: 3rem;
  justify-content: center;
  color: var(--p-surface-400);
  font-size: 1rem;

  i { font-size: 1.5rem; }
}

.erro {
  color: #fca5a5;
}

.card-section {
  margin-bottom: 1.5rem;
}

.form-grid {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 1rem;

  .field-span-2 {
    grid-column: span 2;
  }

  @media (max-width: 600px) {
    grid-template-columns: 1fr;

    .field-span-2 {
      grid-column: span 1;
    }
  }
}

.field {
  label {
    display: block;
    font-size: 0.8125rem;
    font-weight: 500;
    color: var(--p-surface-300);
    margin-bottom: 0.375rem;
  }

  .w-full { width: 100%; }

  .required {
    color: var(--p-primary-300);
  }

  .field-error {
    display: block;
    color: #fca5a5;
    font-size: 0.75rem;
    margin-top: 0.25rem;
  }
}

.field-switch {
  display: flex;
  align-items: flex-end;
  gap: 0.75rem;
  padding-bottom: 0.25rem;

  label { margin-bottom: 0; }
}

.form-actions {
  margin-top: 1.5rem;
  display: flex;
  justify-content: flex-end;
}
</style>
