<script setup lang="ts">
import LoadingSpinner from '../../layout/LoadingSpinner.vue';
import SkeletonText from '../../layout/SkeletonText.vue';
import TableContent from './TableContent.vue';
import { failed } from '@/lib/api';
import type { Row } from '@/types/table';

const props = withDefaults(defineProps<{
    headers: (string | undefined)[];//Undefined while it's loading
    rows: Row[];
    loading: boolean;
    items: number;//How many rows are loading
    empty?: string;//Shown when there are no rows
}>(), { empty: 'No data yet' });

/** Texts like the ones of each column, the rest have numbers */
const samples: Record<string, string> = {
    '#': '10', 'ID': '10000', 'Name': 'Barbarian village', 'Tag': 'ABC', 'Tribe': 'Tribe name', 'Action': 'joined', 'Province': 'Province name',
    'Owner': 'Player name', 'Old Owner': 'Player name', 'New Owner': 'Player name', 'New owner': 'Player name',
    'Old Tribe': 'Tribe name', 'New Tribe': 'Tribe name', 'Timestamp': '2026-01-01 00:00:00'
};
</script>

<template>
    <div class="table-scroll">
        <table class="table">
            <thead>
                <tr>
                    <th v-for="header in props.headers" :key="header" scope="col"><template v-if="header">{{ header }}</template><skeleton-text v-else text="Victory Points"></skeleton-text></th>
                </tr>
            </thead>
            <tbody v-if="props.loading && failed"><tr><td :colspan="props.headers.length"><loading-spinner></loading-spinner></td></tr></tbody>
            <tbody v-else-if="props.loading" class="loading" aria-busy="true">
                <tr v-for="row in props.items" :key="row">
                    <td v-for="header in props.headers" :key="header"><skeleton-text :text="samples[header ?? ''] ?? '10,000'"></skeleton-text></td>
                </tr>
            </tbody>
            <table-content :rows="props.rows" v-if="!props.loading"></table-content>
        </table>
        <p v-if="!props.loading && !props.rows.length" class="table-empty">{{ props.empty }}</p>
    </div>
</template>
