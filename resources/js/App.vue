<script setup lang="ts">
import PageLayout from './components/layout/PageLayout.vue';
import { opened } from './router';
</script>

<template>
<page-layout v-if="opened > 0"></page-layout>
</template>
