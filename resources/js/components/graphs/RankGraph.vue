<script setup lang="ts">
import { computed } from 'vue';
import TimeGraph from './TimeGraph.vue';
import SkeletonText from '../layout/SkeletonText.vue';
import { line, steps, tickLabels, ticks, type Point } from '../../charts';
import { format } from '@/lib/format';

const props = defineProps<{ ranks: Point[]; loading?: boolean }>();

const values = computed(() => props.ranks.map((point) => point.y));
const data = computed(() => steps(props.ranks));
const best = computed(() => Math.min(...values.value));
const worst = computed(() => Math.max(...values.value));

/** Every rank has its lane, with one more on each side of the ones that were held */
const first = computed(() => Math.max(best.value - 1, 1));
const last = computed(() => Math.max(worst.value + 1, first.value + 2));
const height = 180;
const lane = computed(() => height / (last.value - first.value + 1));
const y = (rank: number) => (rank - first.value + .5) * lane.value;

const labels = computed(() => {
    const all = Array.from({ 'length': last.value - first.value + 1 }, (_, index) => first.value + index);
    if(all.length <= 9)
        return all;
    //Both ends, and the round ones that have enough room between them
    const between = ticks([first.value, last.value]).filter((rank) => Math.min(rank - first.value, last.value - rank) * lane.value > 16);
    return [first.value, ...between, last.value];
});
const gutter = computed(() => props.loading ? 24 : Math.max(...labels.value.map((rank) => format(rank).length)) * 7 + 10);
</script>

<template>
<time-graph title="Rank" :times="ranks.map((point) => point.x)" :hours="72" :height="height" :gutter="gutter" :loading="loading" :lines="[18, 54, 90, 126, 162]"
    :mock="[[90, 90, 54, 54, 54, 90, 126, 126, 90, 54, 90, 90]]">
    <template #value="{ at }">
        <skeleton-text v-if="loading" text="Best 10, worst 12"></skeleton-text>
        <template v-else-if="at !== undefined || ranks.length === 1">{{ format(values[at ?? 0]!) }}</template>
        <template v-else-if="ranks.length">{{ best === worst ? 'No change' : `Best ${format(best)}, worst ${format(worst)}` }}</template>
    </template>
    <template #default="{ x, width, at }">
        <g v-for="rank in labels" :key="rank">
            <path class="grid" :d="`M${gutter} ${y(rank)}H${width}`"/>
            <text :y="Math.max(y(rank) + 4, 10)">{{ format(rank) }}</text>
        </g>
        <path class="line drawn" :d="line(data, x, y)"/>
        <path v-if="at !== undefined" class="dot" :d="`M${x(ranks[at]!.x) - 4} ${y(values[at]!) - 4}h8v8h-8z`"/>
    </template>
</time-graph>
</template>
