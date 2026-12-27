<script setup lang="ts">
import { computed } from 'vue';
import TimeGraph from './TimeGraph.vue';
import SkeletonText from '../layout/SkeletonText.vue';
import { area, line, signed, steps, tickLabels, ticks, trend, type Point } from '../../charts';
import { format } from '@/lib/format';

const props = defineProps<{ points: Point[]; loading?: boolean }>();

const height = 225;
const values = computed(() => props.points.map((point) => point.y));
const data = computed(() => steps(props.points));
const axis = computed(() => ticks(values.value));
const labels = computed(() => tickLabels(axis.value));
const gutter = computed(() => props.loading ? 43 : Math.max(...labels.value.map((label) => label.length)) * 7 + 8);
/** Change since the first record */
const change = (at = values.value.length - 1) => values.value[at]! - values.value[0]!;

const lowest = computed(() => axis.value[0]!);
const bottom = height - 1;
const y = (value: number) => bottom - (value - lowest.value) / (axis.value.at(-1)! - lowest.value) * (bottom - 8);
</script>

<template>
<time-graph title="Points" :times="points.map((point) => point.x)" :values="values" :hours="72" :height="height" :gutter="gutter" :loading="loading" :lines="[8, 62, 116, 170, 224]"
    :mock="[[128, 124, 120, 122, 114, 106, 100, 102, 96, 88, 92, 100, 108, 104, 110, 118, 114, 106, 100, 104, 112, 118, 122, 126]]">
    <template #value="{ at }">
        <skeleton-text v-if="loading" text="+10,000"></skeleton-text>
        <span v-else-if="points.length > 1" :class="trend(change(at))">{{ change(at) ? signed(change(at)) : 'No change' }}</span>
    </template>
    <template #loading-legend><p class="graph-reading"><skeleton-text text="1,000,000"></skeleton-text></p></template>
    <template #legend="{ at }">
        <p class="graph-reading">{{ format(values[at ?? values.length - 1]!) }}</p>
    </template>
    <template #default="{ x, width, at }">
        <linearGradient id="points-fade" x2="0" y2="1"><stop stop-color="#9866ff" stop-opacity=".45"/><stop offset="1" stop-color="#9866ff" stop-opacity=".02"/></linearGradient>
        <g v-for="(tick, index) in axis" :key="tick">
            <path class="grid" :d="`M${gutter} ${y(tick)}H${width}`"/>
            <text :y="y(tick) + 4">{{ labels[index] }}</text>
        </g>
        <g class="drawn">
            <path fill="url(#points-fade)" :d="area(data, x, y, bottom)"/>
            <path class="line" :d="line(data, x, y)"/>
        </g>
        <path class="dot" :d="`M${x(at === undefined ? data.at(-1)!.to : points[at]!.x) - (at === undefined ? 8 : 4)} ${y(values[at ?? values.length - 1]!) - 4}h8v8h-8z`"/>
    </template>
</time-graph>
</template>
