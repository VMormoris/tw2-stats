<script setup lang="ts">
import { ref } from 'vue';
import TableContent from './TableContent.vue';
import LoadingRow from './LoadingRow.vue';
import type { Row } from '@/types/table';

const props = withDefaults(defineProps<{
    headers: string[];
    rows: Row[];
    loading: boolean;
    empty?: string;//Shown when there are no rows
}>(), { empty: 'No data yet' });

const columns = ref(props.headers.length);
</script>

<template>
    <div class="table-scroll">
        <table class="table">
            <thead>
                <tr>
                    <th v-for="header in props.headers" :key="header" scope="col"> {{ header }} </th>
                </tr>
            </thead>
            <loading-row v-if="props.loading" :columns="columns"></loading-row>
            <table-content :rows="props.rows" v-if="!props.loading"></table-content>
        </table>
        <p v-if="!props.loading && !props.rows.length" class="table-empty">{{ props.empty }}</p>
    </div>
</template>
