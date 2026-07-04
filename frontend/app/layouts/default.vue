<template>
    <div class="layout-default">

        <!-- ===================== -->
        <!-- TOPBAR -->
        <!-- ===================== -->

        <header class="layout-topbar">

            <div class="topbar-left">

                <Button
                    icon="pi pi-bars"
                    text
                    rounded
                    severity="secondary"
                    class="menu-toggle"
                    @click="sidebarCollapsed = !sidebarCollapsed"
                />

                <img
                    src="/amberimob.png"
                    alt="AmberImob"
                    class="topbar-logo"
                />

                <div class="topbar-divider"></div>

                <h1 class="topbar-title">
                    {{ title }}
                </h1>

            </div>

            <div class="topbar-right">

                <Button
                    icon="pi pi-search"
                    text
                    rounded
                    severity="secondary"
                />

                <Button
                    icon="pi pi-bell"
                    text
                    rounded
                    severity="secondary"
                    :badge="notificacoes || undefined"
                    badgeSeverity="danger"
                />

                <div class="topbar-user">

                    <Avatar
                        label="A"
                        shape="circle"
                        size="large"
                    />

                    <div class="user-info">

                        <span class="user-name">
                            André Faxina
                        </span>

                        <small>
                            Administrador
                        </small>

                    </div>

                </div>

                <Button
                    icon="pi pi-sign-out"
                    text
                    rounded
                    severity="secondary"
                    @click="handleLogout"
                />

            </div>

        </header>

        <!-- ===================== -->
        <!-- BODY -->
        <!-- ===================== -->

        <div class="layout-body">

            <!-- ===================== -->
            <!-- SIDEBAR -->
            <!-- ===================== -->

            <aside
                class="layout-sidebar"
                :class="{ collapsed: sidebarCollapsed }"
            >

                <div class="sidebar-scroll">

                    <PanelMenu
                        :model="menuItems"
                        class="sidebar-menu"
                    />

                </div>

                <div class="sidebar-footer">

                    <Avatar
                        label="A"
                        shape="circle"
                    />

                    <div
                        v-if="!sidebarCollapsed"
                        class="sidebar-user"
                    >

                        <strong>
                            André Faxina
                        </strong>

                        <small>
                            Administrador
                        </small>

                    </div>

                </div>

            </aside>

            <!-- ===================== -->
            <!-- CONTENT -->
            <!-- ===================== -->

            <main class="layout-content">

                <slot />

            </main>

        </div>

    </div>

    <Toast />

    <ConfirmDialog />

</template>


<script setup>
import { computed, ref } from 'vue'

const route = useRoute()
const { doLogout } = useGlobal()

/*
|--------------------------------------------------------------------------
| Estado
|--------------------------------------------------------------------------
*/

const sidebarCollapsed = ref(false)

const notificacoes = ref(0)

/*
|--------------------------------------------------------------------------
| Título da página
|--------------------------------------------------------------------------
*/

const title = computed(() => route.meta.title || '')

/*
|--------------------------------------------------------------------------
| Menu
|--------------------------------------------------------------------------
*/

const menuItems = ref([
    {
        key: 'dashboard',
        label: 'Dashboard',
        icon: 'pi pi-home',
        command: () => navigateTo('/')
    },

    {
        key: 'cadastros',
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
                icon: 'pi pi-users',
                command: () => navigateTo('/clientes')
            },

            {
                label: 'Fornecedores',
                icon: 'pi pi-truck',
                command: () => navigateTo('/fornecedores')
            },

            {
                label: 'Produtos',
                icon: 'pi pi-box',
                command: () => navigateTo('/produtos')
            },

            {
                label: 'Serviços',
                icon: 'pi pi-wrench',
                command: () => navigateTo('/servicos')
            }

        ]
    },

    {
        key: 'financeiro',
        label: 'Financeiro',
        icon: 'pi pi-wallet',

        items: [

            {
                label: 'Contas a Receber',
                icon: 'pi pi-arrow-down',
                command: () => navigateTo('/financeiro/receber')
            },

            {
                label: 'Contas a Pagar',
                icon: 'pi pi-arrow-up',
                command: () => navigateTo('/financeiro/pagar')
            },

            {
                label: 'Fluxo de Caixa',
                icon: 'pi pi-chart-line',
                command: () => navigateTo('/financeiro/fluxo')
            }

        ]
    },

    {
        key: 'relatorios',
        label: 'Relatórios',
        icon: 'pi pi-chart-bar',

        items: [

            {
                label: 'Financeiro',
                icon: 'pi pi-wallet'
            },

            {
                label: 'Vendas',
                icon: 'pi pi-shopping-cart'
            },

            {
                label: 'Estoque',
                icon: 'pi pi-warehouse'
            }

        ]
    },

    {
        key: 'configuracoes',
        label: 'Configurações',
        icon: 'pi pi-cog',

        items: [

            {
                label: 'Usuários',
                icon: 'pi pi-users'
            },

            {
                label: 'Sistema',
                icon: 'pi pi-sliders-h'
            }

        ]
    }

])

/*
|--------------------------------------------------------------------------
| Ações
|--------------------------------------------------------------------------
*/

function handleLogout() {
    doLogout()
}

/*
|--------------------------------------------------------------------------
| Fecha automaticamente a sidebar em telas pequenas
|--------------------------------------------------------------------------
*/

if (process.client) {

    const media = window.matchMedia('(max-width: 900px)')

    sidebarCollapsed.value = media.matches

    media.addEventListener('change', e => {
        sidebarCollapsed.value = e.matches
    })

}
</script>

<style scoped lang="scss">

/* ===========================================================
   VARIÁVEIS
=========================================================== */

:root {
    --primary: #22D3EE;
    --primary-hover: #06B6D4;

    --sidebar: #111827;
    --sidebar-border: #1F2937;

    --topbar: #FFFFFF;

    --content: #F3F6FB;

    --text: #1E293B;
    --text-light: #64748B;

    --border: #E5E7EB;

    --shadow: 0 10px 30px rgba(15,23,42,.06);
}

/* ===========================================================
   LAYOUT
=========================================================== */

.layout-default{

    height:100vh;

    display:flex;

    flex-direction:column;

    overflow:hidden;

    background:var(--content);

}


/* ===========================================================
   TOPBAR
=========================================================== */

.layout-topbar{

    height:70px;

    background:var(--topbar);

    display:flex;

    align-items:center;

    justify-content:space-between;

    padding:0 24px;

    border-bottom:1px solid var(--border);

    box-shadow:0 2px 12px rgba(15,23,42,.04);

    z-index:50;

}

.topbar-left{

    display:flex;

    align-items:center;

    gap:16px;

}

.topbar-logo{

    height:40px;

    display:block;

}

.topbar-divider{

    width:1px;

    height:28px;

    background:#E2E8F0;

}

.topbar-title{

    margin:0;

    font-size:22px;

    font-weight:600;

    color:var(--text);

}

.topbar-right{

    display:flex;

    align-items:center;

    gap:12px;

}

.topbar-user{

    display:flex;

    align-items:center;

    gap:12px;

    padding-left:8px;

}

.user-info{

    display:flex;

    flex-direction:column;

}

.user-name{

    font-weight:600;

    color:var(--text);

}

.user-info small{

    color:var(--text-light);

    font-size:.75rem;

}


/* ===========================================================
   BODY
=========================================================== */

.layout-body{

    flex:1;

    display:flex;

    overflow:hidden;

}


/* ===========================================================
   SIDEBAR
=========================================================== */

.layout-sidebar{

    width:260px;

    background:var(--sidebar);

    border-right:1px solid var(--sidebar-border);

    display:flex;

    flex-direction:column;

    transition:.25s ease;

}

.layout-sidebar.collapsed{

    width:72px;

}

.sidebar-scroll{

    flex:1;

    overflow:auto;

    padding:16px 0;

}

.sidebar-footer{

    min-height:72px;

    display:flex;

    align-items:center;

    gap:12px;

    padding:16px;

    border-top:1px solid rgba(255,255,255,.08);

}

.sidebar-user{

    display:flex;

    flex-direction:column;

    overflow:hidden;

}

.sidebar-user strong{

    color:white;

    font-size:.9rem;

}

.sidebar-user small{

    color:#94A3B8;

    font-size:.75rem;

}

.layout-sidebar.collapsed .sidebar-user{

    display:none;

}


/* ===========================================================
   CONTEÚDO
=========================================================== */

.layout-content{

    flex:1;

    overflow:auto;

    padding:32px;

    background:var(--content);

}


/* ===========================================================
   SCROLLBAR
=========================================================== */

.layout-content::-webkit-scrollbar,
.sidebar-scroll::-webkit-scrollbar{

    width:8px;

}

.layout-content::-webkit-scrollbar-thumb,
.sidebar-scroll::-webkit-scrollbar-thumb{

    background:#CBD5E1;

    border-radius:20px;

}

.layout-content::-webkit-scrollbar-thumb:hover,
.sidebar-scroll::-webkit-scrollbar-thumb:hover{

    background:#94A3B8;

}


/* ===========================================================
   ANIMAÇÕES
=========================================================== */

*{

    transition:
        background-color .20s,
        color .20s,
        border-color .20s,
        box-shadow .20s;

}

.menu-toggle{

    width:42px;

    height:42px;

}


/* ===========================================================
   RESPONSIVO
=========================================================== */

@media (max-width:900px){

    .layout-sidebar{

        position:absolute;

        left:0;

        top:70px;

        bottom:0;

        z-index:100;

        box-shadow:0 20px 40px rgba(0,0,0,.25);

    }

    .layout-sidebar.collapsed{

        transform:translateX(-100%);

        width:260px;

    }

    .layout-content{

        padding:20px;

    }

    .user-info{

        display:none;

    }

}

/* ===========================================================
   PANELMENU (PrimeVue)
=========================================================== */

:deep(.p-panelmenu) {
    border: 0;
    background: transparent;
}

:deep(.p-panelmenu-panel) {
    border: 0;
    background: transparent;
    margin-bottom: .35rem;
}

:deep(.p-panelmenu-header-content) {
    background: transparent;
    border: 0;
}

:deep(.p-panelmenu-header-link) {

    display:flex;

    align-items:center;

    gap:12px;

    margin:4px 12px;

    padding:14px 16px;

    border-radius:12px;

    color:#CBD5E1;

    font-weight:500;

    transition:.2s;

}

:deep(.p-panelmenu-header-link:hover){

    background:#1E293B;

    color:#FFF;

}

:deep(.p-panelmenu-header-active > .p-panelmenu-header-content .p-panelmenu-header-link){

    background:rgba(34,211,238,.14);

    color:#22D3EE;

}


/* ===========================================================
   SUBMENU
=========================================================== */

:deep(.p-panelmenu-content){

    border:0;

    background:transparent;

}

:deep(.p-panelmenu-content .p-menuitem){

    margin:2px 0;

}

:deep(.p-menuitem-link){

    display:flex;

    align-items:center;

    gap:12px;

    margin:0 12px 0 24px;

    padding:12px 14px;

    border-radius:10px;

    color:#94A3B8;

    transition:.2s;

}

:deep(.p-menuitem-link:hover){

    background:#1E293B;

    color:#FFF;

}

:deep(.p-menuitem-icon){

    width:18px;

    font-size:1rem;

}

:deep(.p-panelmenu-icon){

    margin-left:auto;

    font-size:.85rem;

}


/* ===========================================================
   BOTÕES
=========================================================== */

:deep(.p-button){

    border-radius:10px;

}

:deep(.p-button.p-button-text){

    color:#64748B;

}

:deep(.p-button.p-button-text:hover){

    background:#F1F5F9;

    color:#22D3EE;

}


/* ===========================================================
   INPUTS
=========================================================== */

:deep(.p-inputtext),
:deep(.p-password-input),
:deep(.p-dropdown),
:deep(.p-multiselect),
:deep(.p-datepicker input){

    border-radius:10px;

    border:1px solid #D9E2EC;

    background:white;

}

:deep(.p-inputtext:focus),
:deep(.p-dropdown.p-focus),
:deep(.p-multiselect.p-focus){

    border-color:#22D3EE;

    box-shadow:0 0 0 3px rgba(34,211,238,.15);

}


/* ===========================================================
   DATA TABLE
=========================================================== */

:deep(.p-datatable){

    border-radius:16px;

    overflow:hidden;

    box-shadow:var(--shadow);

}

:deep(.p-datatable-thead > tr > th){

    background:#F8FAFC;

    color:#475569;

    border-bottom:1px solid #E2E8F0;

    font-weight:600;

}

:deep(.p-datatable-tbody > tr){

    transition:.15s;

}

:deep(.p-datatable-tbody > tr:hover){

    background:#F8FBFD;

}


/* ===========================================================
   CARD
=========================================================== */

:deep(.p-card){

    border:0;

    border-radius:18px;

    overflow:hidden;

    box-shadow:var(--shadow);

}

:deep(.p-card-title){

    color:#1E293B;

    font-size:1.2rem;

}


/* ===========================================================
   DIALOG
=========================================================== */

:deep(.p-dialog){

    border-radius:18px;

    overflow:hidden;

}

:deep(.p-dialog-header){

    background:white;

    border-bottom:1px solid #E5E7EB;

}

:deep(.p-dialog-content){

    background:white;

}


/* ===========================================================
   TAGS
=========================================================== */

:deep(.p-tag){

    border-radius:999px;

}


/* ===========================================================
   BADGES
=========================================================== */

:deep(.p-badge){

    min-width:18px;

    height:18px;

    font-size:.7rem;

}


/* ===========================================================
   AVATAR
=========================================================== */

:deep(.p-avatar){

    background:#22D3EE;

    color:white;

    font-weight:600;

}


/* ===========================================================
   FOCUS GLOBAL
=========================================================== */

:focus-visible{

    outline:none;

}


/* ===========================================================
   SELEÇÃO
=========================================================== */

::selection{

    background:rgba(34,211,238,.25);

}


/* ===========================================================
   ANIMAÇÕES
=========================================================== */

.fade-enter-active,
.fade-leave-active{

    transition:.2s;

}

.fade-enter-from,
.fade-leave-to{

    opacity:0;

    transform:translateY(8px);

}


/* ===========================================================
   UTILIDADES
=========================================================== */

.shadow-card{

    box-shadow:var(--shadow);

}

.rounded{

    border-radius:16px;

}

.bg-white{

    background:white;

}

.text-muted{

    color:#64748B;

}

.primary{

    color:#22D3EE;

}
</style>