<template>
  <div class="layout-login">
    <div class="login-left">
      <div class="brand">
        <h1 class="brand-title">wControle</h1>
        <p class="brand-subtitle">Sistema de Controle Imobiliario</p>
      </div>
    </div>
    <div class="login-right">
      <div class="login-form-wrapper">
        <slot />
      </div>
    </div>
  </div>
</template>

<style lang="scss" scoped>
.layout-login {
  display: flex;
  min-height: 100vh;

  .login-left {
    flex: 1;
    background: linear-gradient(160deg, var(--p-primary-700), var(--p-surface-800));
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 2rem;

    @media (max-width: 820px) {
      display: none;
    }
  }

  .brand {
    text-align: center;

    .brand-title {
      font-size: 3.25rem;
      font-weight: 800;
      color: var(--p-primary-300);
      margin: 0 0 0.5rem;
      letter-spacing: -1px;
    }

    .brand-subtitle {
      font-size: 1.125rem;
      color: var(--p-surface-300);
      margin: 0;
      font-weight: 400;
    }
  }

  .login-right {
    flex: 1;
    display: flex;
    align-items: center;
    justify-content: center;
    background: var(--p-surface-900);
    padding: 2rem;
  }

  .login-form-wrapper {
    width: 100%;
    max-width: 400px;
  }
}
</style>
