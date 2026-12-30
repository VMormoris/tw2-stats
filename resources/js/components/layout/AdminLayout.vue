<script setup lang="ts">
import BarsLogo from './BarsLogo.vue';
import Admin from '@/pages/Admin.vue';
import Login from '@/pages/Login.vue';
import SetPassword from '@/pages/SetPassword.vue';

const pages = { 'admin': Admin, 'login': Login, 'set-password': SetPassword };

const props = defineProps<{ page: keyof typeof pages }>();
</script>

<template>
<main>
    <a class="brand" href="/"><bars-logo></bars-logo><strong>tw2-stats</strong></a>
    <component :is="pages[props.page]"></component>
</main>
</template>
