<!-- Stands where something is loading, or couldn't be loaded -->
<script setup lang="ts">
import { failed, retry } from '@/lib/api';
</script>

<template>
<p v-if="failed" role="alert" class="load-failed">Couldn't load this. <button type="button" @click="retry">Try again</button></p>
<div v-else role="status">
    <i class="fa fa-spinner fa-pulse fa-fw" aria-hidden="true"></i>
    <span class="sr-only">Loading...</span>
</div>
</template>
