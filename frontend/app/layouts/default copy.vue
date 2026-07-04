<template>
  <div class="layout-default">
    <aside class="layout-sidebar">

      <div class="sidebar-header">
        <img
          src="/amberimob.png"
          class="sidebar-logo"
          alt="Amber Imob"
        />
      </div>

      <PanelMenu
        :model="menuItems"
        class="sidebar-menu"
      />

    </aside>

    <div class="layout-main">

      <header class="layout-topbar">

        <div>
          <h1 class="topbar-title">
            {{ title }}
          </h1>
        </div>

        <div class="topbar-actions">

          <Button
            icon="pi pi-bell"
            text
            rounded
            severity="secondary"
            :badge="notificacoes || undefined"
            badgeSeverity="danger"
          />

          <Button
            icon="pi pi-sign-out"
            text
            rounded
            severity="secondary"
            @click="handleLogout"
          />

        </div>

      </header>

      <main class="layout-content">
        <slot />
      </main>

    </div>

  </div>

  <Toast />
  <ConfirmDialog />
</template>

<script setup>
const route = useRoute()
const { doLogout } = useGlobal()

const title = computed(() => route.meta.title || '')

const notificacoes = ref(0)

const menuItems = [
  {
    label: 'Dashboard',
    icon: 'pi pi-home',
    command: () => navigateTo('/')
  },
  {
    label: 'Cadastros',
    icon: 'pi pi-database',
    items: [
      {
        label: 'Empresa',
        icon: 'pi pi-building',
        command: () => navigateTo('/empresa')
      },
      {
        label: 'Clientes',
        icon: 'pi pi-users'
      },
      {
        label: 'Fornecedores',
        icon: 'pi pi-truck'
      },
      {
        label: 'Produtos',
        icon: 'pi pi-box'
      },
      {
        label: 'Serviços',
        icon: 'pi pi-wrench'
      }
    ]
  },
  {
    label: 'Financeiro',
    icon: 'pi pi-dollar',
    items: [
      {
        label: 'Contas a Pagar',
        icon: 'pi pi-arrow-down'
      },
      {
        label: 'Contas a Receber',
        icon: 'pi pi-arrow-up'
      },
      {
        label: 'Fluxo de Caixa',
        icon: 'pi pi-chart-bar'
      }
    ]
  },
  {
    label: 'Relatórios',
    icon: 'pi pi-chart-line',
    items: [
      {
        label: 'Vendas',
        icon: 'pi pi-shopping-cart'
      },
      {
        label: 'Financeiro',
        icon: 'pi pi-wallet'
      },
      {
        label: 'Estoque',
        icon: 'pi pi-warehouse'
      }
    ]
  },
  {
    label: 'Configurações',
    icon: 'pi pi-cog',
    items: [
      {
        label: 'Usuários',
        icon: 'pi pi-id-card'
      },
      {
        label: 'Sistema',
        icon: 'pi pi-sliders-h'
      }
    ]
  }
]

function handleLogout() {
    doLogout()
}
</script>

<style lang="scss" scoped>

.layout-default{
    display:flex;
    height:100vh;
    overflow:hidden;
    background:#F4F7FA;
}

/* SIDEBAR */

.layout-sidebar{

    width:240px;
    background:#111827;
    border-right:1px solid #1E293B;

    display:flex;
    flex-direction:column;

}

.sidebar-header{

    padding:20px;

    border-bottom:1px solid #1F2937;

}

.sidebar-logo{

    height:40px;

}

.sidebar-menu{

    flex:1;

    overflow:auto;

    padding:12px 0;

}

/* TOPBAR */

.layout-main{

    flex:1;

    display:flex;

    flex-direction:column;

    overflow:hidden;

}

.layout-topbar{

    height:70px;

    display:flex;

    justify-content:space-between;

    align-items:center;

    padding:0 30px;

    background:#0F172A;

    border-bottom:1px solid #1F2937;

    box-shadow:0 4px 16px rgba(0,0,0,.12);

}

.topbar-title{

    color:white;

    font-size:24px;

    font-weight:600;

    margin:0;

}

.topbar-actions{

    display:flex;

    gap:.5rem;

}

/* CONTENT */

.layout-content{

    flex:1;

    overflow:auto;

    padding:32px;

    background:#F4F7FA;

}

/* PRIMEVUE */

:deep(.p-panelmenu){

    border:none;

    background:transparent;

}

:deep(.p-panelmenu-panel){

    border:none;

    background:transparent;

    margin-bottom:4px;

}

:deep(.p-panelmenu-header-content){

    background:transparent;

    border:none;

}

:deep(.p-panelmenu-header-link){

    color:#CBD5E1;

    border-radius:10px;

    margin:2px 10px;

    padding:14px 16px;

    transition:.25s;

}

:deep(.p-panelmenu-header-link:hover){

    background:rgba(34,211,238,.10);

    color:white;

}

:deep(.p-panelmenu-header-active > .p-panelmenu-header-content){

    background:transparent;

}

:deep(.p-panelmenu-header-active > .p-panelmenu-header-content .p-panelmenu-header-link){

    background:rgba(34,211,238,.15);

    color:#22D3EE;

}

:deep(.p-panelmenu-content){

    border:none;

    background:transparent;

}

:deep(.p-menuitem-link){

    padding:.8rem 1rem .8rem 2.6rem;

    color:#94A3B8;

    border-radius:8px;

    margin:2px 10px;

    transition:.25s;

}

:deep(.p-menuitem-link:hover){

    background:#1E293B;

    color:white;

}

:deep(.p-menuitem-icon){

    font-size:16px;

}

:deep(.p-button){

    color:#CBD5E1;

}

:deep(.p-button:hover){

    background:rgba(255,255,255,.05);

}

:deep(.p-card){

    border:none;

    border-radius:18px;

    box-shadow:0 8px 25px rgba(15,23,42,.06);

}

:deep(.p-inputtext){

    border-radius:10px;

    border:1px solid #D9E2EC;

}

:deep(.p-inputtext:focus){

    border-color:#22D3EE;

    box-shadow:0 0 0 4px rgba(34,211,238,.12);

}

:deep(.p-dropdown){

    border-radius:10px;

}

:deep(.p-dropdown:not(.p-disabled).p-focus){

    border-color:#22D3EE;

    box-shadow:0 0 0 4px rgba(34,211,238,.12);

}

:deep(.p-inputswitch.p-inputswitch-checked .p-inputswitch-slider){

    background:#22D3EE;

}

</style>