<!-- Frame of the graphs over time: heading, days below, and the hour that is pointed at -->
<script setup lang="ts">
import { computed, onBeforeUnmount, ref, useTemplateRef, watch } from 'vue';
import SkeletonText from '../layout/SkeletonText.vue';
import { dateLabel, dayLabel, hour, hourLabel, signed, trend } from '../../charts';

const props = withDefaults(defineProps<{
    title: string;
    heading?: 'h2' | 'h3';
    times: number[];//When there are records, oldest first
    hours: number;//How many the graph covers, up to the last record
    height: number;//Without the days
    gutter?: number;//Room for the labels of the vertical axis
    values?: number[];//Of each record, to show their change under each day
    loading?: boolean;
    lines?: number[];//Heights of the grid that shows while it's loading
    mock?: number[][];//Heights of the blurred lines on it, at even distances
}>(), { 'heading': 'h2', 'gutter': 24 });

const plot = useTemplateRef('plot');
const width = ref(0);
const at = ref<number>();//Index of the record that is pointed at
const row = ref(0);//Vertical position of the pointer

const observer = new ResizeObserver((entries) => { width.value = entries[0]!.contentRect.width; });
watch(plot, (element, old) => {//Another one once it's loaded
    if(old) observer.unobserve(old);
    if(element) observer.observe(element);
});
onBeforeUnmount(() => { observer.disconnect(); });

const last = computed(() => props.times[props.times.length - 1] ?? 0);
const end = computed(() => last.value + hour);
const start = computed(() => Math.min(end.value - props.hours * hour, props.times[0] ?? 0));
const x = (time: number) => props.gutter + (time - start.value) / (end.value - start.value) * (width.value - props.gutter);

const days = computed(() => {
    const list = [];
    const midnight = new Date(start.value);
    midnight.setUTCHours(0, 0, 0, 0);
    while(midnight.getTime() < end.value)
    {
        const from = midnight.getTime();
        midnight.setUTCDate(midnight.getUTCDate() + 1);
        const to = midnight.getTime();
        const first = props.times.findIndex((time) => time >= from), next = props.times.findIndex((time) => time >= to);
        const left = x(Math.max(from, start.value)), right = x(Math.min(to, end.value));
        const change = props.values && first !== next && props.times.length > 1 ? props.values.at(next)! - props.values[first]! : undefined;
        list.push({ from, left, 'middle': Math.min((left + right) / 2, width.value - 20), 'size': right - left, change });
    }
    //Leave out days when there isn't room for all of them, and the ones that are cut short
    const room = props.values ? 62 : 44;
    const every = Math.ceil(room / Math.max(...list.map((day) => day.size)));
    return list.map((day, index) => ({ ...day, 'labelled': (list.length - 1 - index) % every === 0 && day.size * every >= room }));
});

const middle = (day: number) => props.gutter + (day - .5) * (width.value - props.gutter) / (props.hours / 24);
const box = (left: number, top: number, size: number) => ({ 'left': `${left}px`, 'top': `${top}px`, 'width': `${size}px` });

function mocked(heights: number[])
{
    const step = (width.value - props.gutter) / heights.length;
    return `M${props.gutter} ${heights[0]}` + heights.map((height, index) => `V${height}H${props.gutter + (index + 1) * step}`).join('');
}

function point(event: PointerEvent)
{
    const box = plot.value!.getBoundingClientRect();
    const time = start.value + (event.clientX - box.left - props.gutter) / (width.value - props.gutter) * (end.value - start.value);
    at.value = Math.max(props.times.filter((record) => record <= time).length - 1, 0);
    row.value = event.clientY - box.top;
}

function move(offset: number)
{
    row.value = -1;
    at.value = Math.min(Math.max((at.value ?? props.times.length) + offset, 0), props.times.length - 1);
}
</script>

<template>
<figure class="graph" :class="{ loading }" :aria-busy="loading">
    <component :is="heading" class="graph-heading">{{ title }}<span v-if="times.length || loading"><slot name="value" :at="at"></slot></span></component>
    <template v-if="loading">
        <p class="graph-time"><skeleton-text text="1 – 4 Jan 2026"></skeleton-text></p>
        <slot name="loading-legend"></slot>
        <div ref="plot" class="graph-plot" aria-hidden="true" :style="{ 'height': `${height + (values ? 46 : 26)}px` }">
            <template v-if="width">
                <svg class="mock" :width="width" :height="height + 10">
                    <path v-for="line in lines" :key="line" class="grid" :d="`M${gutter} ${line}H${width}`"/>
                    <path v-for="(heights, index) in mock" :key="index" :d="mocked(heights)"/>
                </svg>
                <template v-for="(line, index) in lines" :key="line">
                    <slot name="loading-label" :index="index" :y="line"><span class="skeleton" :style="box(0, line - 5, gutter - 10)"></span></slot>
                </template>
                <template v-for="day in hours / 24" :key="day">
                    <span class="skeleton" :style="box(middle(day) - 15, height + 11, 30)"></span>
                    <span v-if="values" class="skeleton" :style="box(middle(day) - 19, height + 29, 38)"></span>
                </template>
            </template>
        </div>
    </template>
    <p v-else-if="!times.length" class="graph-empty">No data for this period</p>
    <template v-else>
        <p class="graph-time" aria-live="polite">{{ at === undefined ? `${dateLabel(times[0]!)} – ${dateLabel(last)}` : hourLabel(times[at]!) }}</p>
        <slot name="legend" :at="at"></slot>
        <div ref="plot" class="graph-plot" tabindex="0" role="group" :aria-label="`${title}, use the arrow keys to read each hour`"
            @pointerdown="point" @pointermove="point" @pointerleave="$event.pointerType === 'mouse' && (at = undefined)"
            @keydown.left.prevent="move(-1)" @keydown.right.prevent="move(1)" @blur="at = undefined">
            <svg v-if="width" :width="width" :height="height + (values ? 46 : 26)">
                <g v-for="day in days" :key="day.from">
                    <path v-if="day.left > gutter" class="grid" :d="`M${day.left} 0V${height}`"/>
                    <text v-if="day.labelled" text-anchor="middle" :x="day.middle" :y="height + 20">{{ dayLabel(day.from) }}</text>
                    <text v-if="day.labelled && day.change !== undefined" text-anchor="middle" :class="['change', trend(day.change)]" :x="day.middle" :y="height + 38">{{ signed(day.change) }}</text>
                </g>
                <path v-if="at !== undefined" class="cursor" :d="`M${x(times[at]!)} 0V${height}`"/>
                <slot :x="x" :width="width" :at="at" :row="row"></slot>
            </svg>
        </div>
    </template>
</figure>
</template>
