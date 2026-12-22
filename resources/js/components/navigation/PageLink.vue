<!-- Link to another page of the site -->
<script setup lang="ts">
const props = defineProps<{ to: string }>();
</script>

<template>
<a :href="props.to"><slot></slot></a>
</template>
