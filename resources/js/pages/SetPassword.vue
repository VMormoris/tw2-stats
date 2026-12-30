<script setup lang="ts">
import { computed, ref } from 'vue';
import { csrf, form } from '@/lib/form';

//The uuid of the link follows its #, so only the form sends it to the server
const { hash } = window.location;

const password = ref('');
//The server refuses more than 72 bytes (SetPasswordRequest.php). A maxlength would cut a pasted password without a word
const tooLong = computed(() => new TextEncoder().encode(password.value).length > 72);
</script>

<template>
<section class="page login">
    <h1>Set your password</h1>
    <p v-if="form.error" class="error" role="alert">{{ form.error }}</p>
    <form method="post" :action="`/set-password${hash}`">
        <input type="hidden" name="_token" :value="csrf">
        <input type="hidden" name="token" :value="hash.slice(1)">
        <label>Password <input v-model="password" type="password" name="password" autocomplete="new-password" minlength="8" required></label>
        <p v-if="tooLong" class="error" role="alert">This password is too long: use at most 72 characters, or fewer with accents or emoji.</p>
        <label>Repeat password <input type="password" name="password_confirmation" autocomplete="new-password" minlength="8" required></label>
        <button class="submit" :disabled="tooLong">Set password</button>
    </form>
</section>
</template>
