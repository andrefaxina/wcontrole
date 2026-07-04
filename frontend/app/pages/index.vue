<template>
  <div class="page-dashboard">
    <h2 class="greeting">{{ saudacao }}, {{ userFirstName }}</h2>
    <p class="company">{{ empresaSelecionada?.nome || empresaSelecionada?.razao_social }}</p>

    <div class="shortcuts-grid">
      <div
        v-for="item in shortcuts"
        :key="item.label || item.descricao"
        class="shortcut-card"
        @click="navigateTo(item.route)"
      >
        <i :class="item.icone || 'pi pi-circle-fill'" class="shortcut-icon" />
        <span class="shortcut-label">{{ item.label || item.descricao }}</span>
      </div>
      <div v-if="!shortcuts.length" class="shortcuts-empty">
        Nenhum atalho disponível. Configure os menus de acesso.
      </div>
    </div>
  </div>
</template>

<script setup>
definePageMeta({
  layout: 'default'
})

const { userFirstName, saudacao, empresaSelecionada } = useGlobal()
const permissaoStore = usePermissaoStore()

const shortcuts = computed(() => {
  const menu = permissaoStore.menu || []
  return menu.slice(0, 6)
})
</script>

<style lang="scss" scoped>
.page-dashboard {
  .greeting {
    font-size: 1.5rem;
    font-weight: 600;
    color: var(--p-surface-0);
    margin: 0 0 0.25rem;
  }

  .company {
    color: var(--p-surface-400);
    margin: 0 0 2rem;
  }

  .shortcuts-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
    gap: 1rem;
  }

  .shortcut-card {
    background: var(--p-surface-800);
    border: 1px solid var(--p-surface-700);
    border-radius: var(--p-border-radius);
    padding: 1.5rem;
    cursor: pointer;
    transition: background 0.2s, border-color 0.2s;
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 0.75rem;

    &:hover {
      background: var(--p-surface-700);
      border-color: var(--p-primary-500);
    }
  }

  .shortcut-icon {
    font-size: 2rem;
    color: var(--p-primary-400);
  }

  .shortcut-label {
    font-size: 0.875rem;
    color: var(--p-surface-200);
    text-align: center;
  }

  .shortcuts-empty {
    grid-column: 1 / -1;
    color: var(--p-surface-500);
    text-align: center;
    padding: 2rem;
  }
}
</style>
