<!-- Picks one of a few options, like a select but with the looks of the site -->
<script setup lang="ts" generic="T extends string | number">
import DropDown from './DropDown.vue';

const props = defineProps<{
    label: string;
    options: { value: T; text: string }[];
    value: T;
}>();
defineEmits<{ change: [value: T] }>();

//The visitor may have typed any value in the url
const text = () => props.options.find(({ value }) => value === props.value)?.text ?? String(props.value);
</script>

<template>
<drop-down class="select-list" :label="`${props.label}: ${text()}`">
    <template #toggle>{{ text() }}</template>
    <button v-for="option in props.options" :key="option.value" type="button" class="dropdown-item"
        :aria-current="option.value === props.value ? 'true' : undefined" @click="$emit('change', option.value)">{{ option.text }}</button>
</drop-down>
</template>
