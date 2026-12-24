<script setup lang="ts">
import { computed } from 'vue';
import BarRows from './BarRows.vue';
import { daysLabel, signed, trend, type Point } from '../../charts';
import { format } from '@/lib/format';

const props = defineProps<{ villages: Point[]; loading?: boolean }>();//At each midnight

const rows = computed(() => props.villages.slice(1).map((now, index) => {
    const before = props.villages[index]!;
    const value = now.y - before.y;
    //Midnight ends the day before it
    return { 'label': daysLabel(before.x, now.x - 1), value, 'text': signed(value), 'style': trend(value), 'note': format(now.y) };
}));
/** The last 7 days */
const samples = Array.from({ 'length': 7 }, () => ({ 'label': '10 Jan', 'value': 0, 'text': '+10', 'note': '100' }));
</script>

<template>
<figure class="graph" :class="{ loading }" :aria-busy="loading">
    <h2>Villages per day</h2>
    <p v-if="!loading && !rows.length" class="graph-empty">No data for this period</p>
    <table v-else>
        <thead><tr><th>Day</th><th></th><th>Change</th><th>Villages</th></tr></thead>
        <bar-rows :rows="loading ? samples : rows" :loading="loading"></bar-rows>
    </table>
</figure>
</template>
