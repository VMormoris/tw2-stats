<!-- Title of a page about an entity, whose name may still be loading -->
<script setup lang="ts">
import SkeletonText from './SkeletonText.vue';

const props = defineProps<{ name?: string; page: string }>();
</script>

<template>
<h1><span v-if="props.name === undefined" class="loading"><skeleton-text text="A name's"></skeleton-text></span><template v-else>{{ props.name }}'s</template> {{ props.page }}</h1>
</template>
