<script setup lang="ts">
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
<select aria-label="Rows per page" :value="props.items" @change="$emit('itemsChange', Number(($event.target as HTMLSelectElement).value))">
    <option v-for="size in sizes" :key="size" :value="size">{{ size }} per page</option>
</select>
</template>
