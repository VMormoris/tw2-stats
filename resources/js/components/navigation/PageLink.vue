<!-- Link to another page of the site -->
<script setup lang="ts">
import { RouterLink } from 'vue-router';
import { remember } from '@/router';

defineOptions({ inheritAttrs: false });
const props = defineProps<{
    to: string;
    name?: string;//Of the world or entity that the page is about, when it's known
}>();

function open(event: MouseEvent, navigate: (event: MouseEvent) => void)
{
    if(props.name)
        remember(props.to, props.name);
    navigate(event);
}
</script>

<template>
<router-link :to="props.to" custom v-slot="{ navigate }"><a v-bind="$attrs" :href="props.to" @click="open($event, navigate)"><slot></slot></a></router-link>
</template>
