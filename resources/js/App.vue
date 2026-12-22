<script setup lang="ts">
import PageLayout from './components/layout/PageLayout.vue';
import NotFound from './pages/NotFound.vue';
import { missing } from '@/lib/api';
import { opened } from './router';
</script>

<template>
<not-found v-if="missing"></not-found>
<page-layout v-else-if="opened > 0" :key="opened"></page-layout>
</template>
