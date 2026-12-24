<!-- Rows with a bar and its value; negative bars grow to the left -->
<script setup lang="ts">
import { computed } from 'vue';
import SkeletonText from '../layout/SkeletonText.vue';

const props = defineProps<{
    rows: { label: string; value: number; text: string; style?: string; note?: string }[];
    scale?: number[];//Values the bars must have room for, instead of only the rows'
    loading?: boolean;//The rows have texts like the ones that load
}>();

const values = computed(() => props.scale ?? props.rows.map((row) => row.value));
const low = computed(() => Math.min(...values.value, 0));
const range = computed(() => Math.max(...values.value, 0) - low.value || 1);
const percent = (value: number) => `${value / range.value * 100}%`;
</script>

<template>
<tbody v-if="loading" class="bar-rows">
    <tr v-for="(row, index) in rows" :key="index">
        <th scope="row"><skeleton-text :text="row.label"></skeleton-text></th>
        <td><div class="track"><span class="skeleton" :style="{ 'left': 0, 'width': percent(row.value) }"></span></div></td>
        <td><skeleton-text :text="row.text"></skeleton-text></td>
        <td v-if="row.note !== undefined"><skeleton-text :text="row.note"></skeleton-text></td>
    </tr>
</tbody>
<tbody v-else class="bar-rows">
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
