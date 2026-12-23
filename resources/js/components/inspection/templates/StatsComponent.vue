<script setup lang="ts">
import LoadingSpinner from '../../layout/LoadingSpinner.vue';
import TableComponent from '../../tables/templates/TableComponent.vue';
import ConquestGraph from '../../graphs/ConquestGraph.vue';
import type { Row } from '@/types/table';

const props = defineProps<{
    subtitle: string;
    headers: string[];
    rows: Row[];
    graphData: { name: string; value: number; neutral: boolean }[];
    graph: string;
    loading: boolean;
}>();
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
    <conquest-graph :data-graph="graph" :entries="graphData"></conquest-graph>
</div>
</template>
