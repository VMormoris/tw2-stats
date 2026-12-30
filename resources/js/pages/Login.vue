<script setup lang="ts">
import { csrf, form } from '@/lib/form';
</script>

<template>
<section class="page login">
    <h1>Sign in</h1>
    <p v-if="form.error" class="error" role="alert">{{ form.error }}</p>
    <!-- Google's own button: its guidelines don't allow another logo or other colours.
         https://developers.google.com/identity/branding-guidelines -->
    <a v-if="form.method === 'google'" class="google" href="/auth/google/redirect"><img src="/images/google-sign-in.png" width="180" height="40" alt="Sign in with Google"></a>
    <form v-else method="post" action="/login">
        <input type="hidden" name="_token" :value="csrf">
        <label>Email <input type="email" name="email" :value="form.email" autocomplete="username" required></label>
        <label>Password <input type="password" name="password" autocomplete="current-password" required></label>
        <button class="submit">Sign in</button>
    </form>
</section>
</template>
