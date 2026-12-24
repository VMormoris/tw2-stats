<script setup lang="ts">
import SelectList from '../../navigation/SelectList.vue';

const props = defineProps<{ items: number }>();
defineEmits<{ itemsChange: [items: number] }>();

const sizes = [12, 25, 50, 100];
</script>

<template>
<div class="choices" role="group" aria-label="Rows per page">
    <template v-for="size in sizes" :key="size">
        <input type="radio" class="btn-check" name="options-outlined" :id="`ipp${size}`" autocomplete="off" @click="$emit('itemsChange', size)" :checked="props.items === size">
        <label class="btn" :for="`ipp${size}`">{{ size }}</label>
    </template>
</div>
<!-- Replaces the buttons on narrow screens -->
<select-list label="Rows per page" :value="props.items" :options="sizes.map((size) => ({ 'value': size, 'text': `${size} per page` }))" @change="$emit('itemsChange', $event)"></select-list>
</template>
