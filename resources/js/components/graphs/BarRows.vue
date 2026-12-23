<!-- Rows with a bar and its value; negative bars grow to the left -->
<script setup lang="ts">
import { computed } from 'vue';

const props = defineProps<{ rows: { label: string; value: number; text: string; style?: string; note?: string }[] }>();

const low = computed(() => Math.min(...props.rows.map((row) => row.value), 0));
const range = computed(() => Math.max(...props.rows.map((row) => row.value), 0) - low.value || 1);
const percent = (value: number) => `${value / range.value * 100}%`;
</script>

<template>
<tbody class="bar-rows">
    <tr v-for="row in rows" :key="row.label">
        <th scope="row">{{ row.label }}</th>
        <td>
            <div class="track">
                <span :class="row.style" :style="{ 'left': percent(Math.min(row.value, 0) - low), 'width': percent(Math.abs(row.value)) }"></span>
                <i :style="{ 'left': percent(-low) }"></i>
            </div>
        </td>
        <td :class="row.style">{{ row.text }}</td>
        <td v-if="row.note !== undefined">{{ row.note }}</td>
    </tr>
</tbody>
</template>
