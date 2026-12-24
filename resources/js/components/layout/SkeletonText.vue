<!-- Stands where a text is loading: a bar as large as the given text, which should be like the ones that load -->
<script setup lang="ts">
const props = defineProps<{ text: string | number }>();
</script>

<template><span class="skeleton" aria-hidden="true">{{ props.text }}</span></template>
