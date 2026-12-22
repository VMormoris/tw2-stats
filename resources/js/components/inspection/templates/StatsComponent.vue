<script setup lang="ts">
import { ref } from 'vue';
import LoadingSpinner from '../../layout/LoadingSpinner.vue';
import TableComponent from '../../tables/templates/TableComponent.vue';
import { PieChart } from '../../../charts';
import type { ChartData, ChartOptions } from 'chart.js';
import type { Row } from '@/types/table';

const props = defineProps<{
    subtitle: string;
    headers: string[];
    rows: Row[];
    graphData: ChartData<'pie', number[], string>;
    loading: boolean;
}>();
const options = ref<ChartOptions<'pie'>>({ 'responsive': true, 'plugins': { 'legend': { 'position': 'top' } } });
</script>

<template>
<loading-spinner v-if="props.loading"></loading-spinner>
<div v-else class="conquest-stats">
    <div>
        <h2>{{ props.subtitle }}</h2>
        <table-component
            :headers="props.headers"
            :rows="props.rows"
            :loading="props.loading">
        </table-component>
    </div>
    <PieChart :data="graphData" :options="options"/>
</div>
</template>
