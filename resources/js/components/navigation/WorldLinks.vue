<!-- Links to the pages of the open world -->
<script setup lang="ts">
import { useRoute } from 'vue-router';
import PageLink from './PageLink.vue';
import { use_world } from '@/lib/query';

const route = useRoute();
const world = use_world();
const lists = ['Tribes', 'Players', 'Villages'];
</script>

<template>
<nav class="world-links" aria-label="World navigation">
    <page-link :to="`/${world}`" :aria-current="route.name === 'world' ? 'page' : undefined">{{ world.toUpperCase() }}</page-link>
    <page-link v-for="list in lists" :key="list" :to="`/${world}/${list.toLowerCase()}`"
        :aria-current="route.meta.page === list ? 'page' : undefined">{{ list }}</page-link>
</nav>
</template>
