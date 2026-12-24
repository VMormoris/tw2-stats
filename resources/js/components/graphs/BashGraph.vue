<script setup lang="ts">
import { computed } from 'vue';
import BarRows from './BarRows.vue';
import TimeGraph from './TimeGraph.vue';
import { line, signed, steps, tickLabels, ticks, type Point } from '../../charts';

const props = defineProps<{ offensive: Point[]; defensive: Point[]; total: Point[]; loading?: boolean }>();

const height = 246;//Ends where the 7 days of the villages next to it do
/** Of every hour, so that the bars and the room for their numbers are the same whichever is pointed at */
const values = computed(() => [...props.offensive, ...props.defensive, ...props.total].map((point) => point.y));
const longest = computed(() => Math.max(...values.value.map((value) => signed(value).length)));
const axis = computed(() => ticks([0, ...values.value]));
const labels = computed(() => tickLabels(axis.value));
const gutter = computed(() => props.loading ? 36 : Math.max(...labels.value.map((label) => label.length)) * 7 + 8);
const y = (value: number) => height - 1 - (value - axis.value[0]!) / (axis.value.at(-1)! - axis.value[0]!) * (height - 9);

const samples = ['Defensive', 'Offensive', 'Total'].map((label, index) => ({ label, 'value': 2 + index, 'text': '+100,000' }));

function rows(at = props.total.length - 1)
{
    const row = (label: string, points: Point[]) => ({ label, 'value': points[at]!.y, 'text': signed(points[at]!.y), 'style': label.toLowerCase() });
    return [row('Defensive', props.defensive), row('Offensive', props.offensive), row('Total', props.total)];
}
</script>

<template>
<time-graph title="Bash points gained" :times="total.map((point) => point.x)" :hours="72" :height="height" :gutter="gutter" :loading="loading" :lines="[8, 87, 166, 245]"
    :mock="[[84, 76, 80, 66, 58, 64, 74, 70, 62, 72, 80, 82], [150, 146, 138, 142, 132, 126, 134, 140, 136, 144, 150, 148], [206, 210, 202, 196, 204, 212, 208, 200, 206, 212, 208, 206]]">
    <template #loading-legend><table class="graph-legend"><bar-rows :rows="samples" loading></bar-rows></table></template>
    <template #legend="{ at }"><table class="graph-legend" :style="{ '--longest': longest }"><bar-rows :rows="rows(at)" :scale="values"></bar-rows></table></template>
    <template #default="{ x, width, at }">
        <g v-for="(tick, index) in axis" :key="tick">
            <path class="grid" :d="`M${gutter} ${y(tick)}H${width}`"/>
            <text :y="y(tick) + 4">{{ labels[index] }}</text>
        </g>
        <g v-for="(points, name) in { total, offensive, defensive }" :key="name">
            <path :class="['line drawn', name]" :d="line(steps(points), x, y)"/>
            <path v-if="at !== undefined" class="dot" :d="`M${x(points[at]!.x) - 4} ${y(points[at]!.y) - 4}h8v8h-8z`"/>
        </g>
    </template>
</time-graph>
</template>
