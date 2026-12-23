<script setup lang="ts">
import { computed } from 'vue';
import BarRows from './BarRows.vue';
import { daysLabel, signed, trend, type Point } from '../../charts';
import { format } from '@/lib/format';

const props = defineProps<{ villages: Point[] }>();//At each midnight

const rows = computed(() => props.villages.slice(1).map((now, index) => {
    const before = props.villages[index]!;
    const value = now.y - before.y;
    //Midnight ends the day before it
    return { 'label': daysLabel(before.x, now.x - 1), value, 'text': signed(value), 'style': trend(value), 'note': format(now.y) };
}));
</script>

<template>
<figure class="graph">
    <h2>Villages per day</h2>
    <p v-if="!rows.length" class="graph-empty">No data for this period</p>
    <table v-else>
        <thead><tr><th>Day</th><th></th><th>Change</th><th>Villages</th></tr></thead>
        <bar-rows :rows="rows"></bar-rows>
    </table>
</figure>
</template>
