<script setup lang="ts">
import { ref } from 'vue';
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
<div v-if="props.loading" class="container text-center" style="height: 475px">
    <a>
        <i class="fa fa-spinner fa-pulse fa-5x fa-fw"></i>
        <span class="sr-only">Loading...</span>
    </a>
</div>
<div v-else class="row mt-4 mb-2">
    <div class="col">
        <div class="text-center">
            <h2>{{ props.subtitle }}</h2>
        </div>
        <table-component
            :headers="props.headers"
            :rows="props.rows"
            :loading="props.loading">
        </table-component>
    </div>
    <div class="col">
        <PieChart :data="graphData" :options="options"/>
    </div>
</div>
</template>