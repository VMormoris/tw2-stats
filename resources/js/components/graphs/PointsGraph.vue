<script setup lang="ts">
import { computed } from 'vue';
import TimeGraph from './TimeGraph.vue';
import { area, line, signed, steps, tickLabels, ticks, trend, type Point } from '../../charts';
import { format } from '@/lib/format';

const props = defineProps<{ points: Point[] }>();

const height = 225;
const values = computed(() => props.points.map((point) => point.y));
const data = computed(() => steps(props.points));
const axis = computed(() => ticks(values.value));
const labels = computed(() => tickLabels(axis.value));
const gutter = computed(() => Math.max(...labels.value.map((label) => label.length)) * 7 + 8);
/** Change since the first record */
const change = (at = values.value.length - 1) => values.value[at]! - values.value[0]!;

const lowest = computed(() => axis.value[0]!);
const bottom = height - 1;
const y = (value: number) => bottom - (value - lowest.value) / (axis.value.at(-1)! - lowest.value) * (bottom - 8);
</script>

<template>
<time-graph title="Points" :times="points.map((point) => point.x)" :values="values" :hours="72" :height="height" :gutter="gutter">
    <template #legend="{ at }">
        <p class="graph-reading">
            <strong>{{ format(values[at ?? values.length - 1]!) }}</strong>
            <span v-if="points.length > 1" :class="trend(change(at))">{{ change(at) ? signed(change(at)) : 'No change' }}</span>
        </p>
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
        <text v-if="lowest > 0" class="note" :text-anchor="change() < 0 ? 'start' : 'end'" :x="change() < 0 ? gutter + 8 : width - 6" :y="bottom - 8">Starts at {{ labels[0] }}, not 0</text>
    </template>
</time-graph>
</template>
