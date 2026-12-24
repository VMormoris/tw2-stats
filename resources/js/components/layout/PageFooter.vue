<script setup lang="ts">
import { useRoute } from 'vue-router';
import PageLink from '../navigation/PageLink.vue';

const route = useRoute();
</script>

<template>
<footer>
    <strong v-if="route.path === '/'">* tw2-stats is not associated with or endorsed by InnoGames.</strong>
    <a href="https://www.apache.org/licenses/LICENSE-2.0">Copyright © 2022–2026 tw2-stats</a>
    <page-link to="/privacy">Privacy policy</page-link>
</footer>
</template>
