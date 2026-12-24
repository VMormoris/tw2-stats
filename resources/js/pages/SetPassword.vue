<script setup lang="ts">
import { csrf, form } from '@/lib/form';

//What proves that the link is real follows its #, so only the form sends it to the server
const { hash } = window.location;
const link = new URLSearchParams(hash.slice(1));
</script>

<template>
<section class="page login">
    <h1>Set your password</h1>
    <p v-if="form.error" class="error" role="alert">{{ form.error }}</p>
    <form method="post" :action="`/set-password${hash}`">
        <input type="hidden" name="_token" :value="csrf">
        <input type="hidden" name="expires" :value="link.get('expires')">
        <input type="hidden" name="signature" :value="link.get('signature')">
        <label>Email <input type="email" name="email" :value="link.get('email')" autocomplete="username" readonly></label>
        <label>Password <input type="password" name="password" autocomplete="new-password" minlength="8" required></label>
        <label>Repeat password <input type="password" name="password_confirmation" autocomplete="new-password" minlength="8" required></label>
        <button class="submit">Set password</button>
    </form>
</section>
</template>
