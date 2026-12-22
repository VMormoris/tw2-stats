<!-- Link to another page of the site -->
<script setup lang="ts">
import { RouterLink } from 'vue-router';

defineOptions({ inheritAttrs: false });
const props = defineProps<{ to: string }>();
</script>

<template>
<router-link :to="props.to" custom v-slot="{ navigate }"><a v-bind="$attrs" :href="props.to" @click="navigate"><slot></slot></a></router-link>
</template>
