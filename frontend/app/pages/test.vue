<template>
  <div style="color: white; padding: 2rem; font-family: sans-serif;">
    <h1>WImob - OK!</h1>
    <p v-if="$auth?.loggedIn">Logado como: {{ $auth?.user?.nome }}</p>
    <p v-else>Não logado — redirecionando para login...</p>
  </div>
</template>
