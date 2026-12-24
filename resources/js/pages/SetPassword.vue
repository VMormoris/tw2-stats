<script setup lang="ts">
import { csrf, form } from '@/lib/form';

//The signature in the url is checked again when the form is sent
const link = window.location.pathname + window.location.search;
</script>

<template>
<section class="page login">
    <h1>Set your password</h1>
    <p v-if="form.error" class="error" role="alert">{{ form.error }}</p>
    <form method="post" :action="link">
        <input type="hidden" name="_token" :value="csrf">
        <label>Email <input type="email" :value="form.email" autocomplete="username" readonly></label>
        <label>Password <input type="password" name="password" autocomplete="new-password" minlength="8" required></label>
        <label>Repeat password <input type="password" name="password_confirmation" autocomplete="new-password" minlength="8" required></label>
        <button class="submit">Set password</button>
    </form>
</section>
</template>
