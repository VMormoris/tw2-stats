<!-- Frame of the graphs over time: heading, days below, and the hour that is pointed at -->
<script setup lang="ts">
import { computed, onBeforeUnmount, ref, useTemplateRef, watch } from 'vue';
import SkeletonText from '../layout/SkeletonText.vue';
import { dayLabel, daysLabel, hour, hourLabel, signed, trend } from '../../charts';

const props = withDefaults(defineProps<{
    title: string;
    heading?: 'h2' | 'h3';
    times: number[];//When there are records, oldest first
    hours: number;//How many the graph covers, up to the last record
    height: number;//Without the days
    gutter?: number;//Room for the labels of the vertical axis
    values?: number[];//Of each record, to show their change under each day
    loading?: boolean;
}>(), { 'heading': 'h2', 'gutter': 24 });

const plot = useTemplateRef('plot');
const width = ref(0);
const at = ref<number>();//Index of the record that is pointed at
const row = ref(0);//Vertical position of the pointer

const observer = new ResizeObserver((entries) => { width.value = entries[0]!.contentRect.width; });
watch(plot, (element) => { if(element) observer.observe(element); });//Once it's loaded
onBeforeUnmount(() => { observer.disconnect(); });

const last = computed(() => props.times[props.times.length - 1] ?? 0);
const end = computed(() => last.value + hour);
const start = computed(() => Math.min(end.value - props.hours * hour, props.times[0] ?? 0));
const x = (time: number) => props.gutter + (time - start.value) / (end.value - start.value) * (width.value - props.gutter);

const days = computed(() => {
    const list = [];
    const midnight = new Date(start.value);
    midnight.setHours(0, 0, 0, 0);
    while(midnight.getTime() < end.value)
    {
        const from = midnight.getTime();
        midnight.setDate(midnight.getDate() + 1);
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
        <div class="graph-plot skeleton" :style="{ 'height': `${height + (values ? 46 : 26)}px`, 'border-bottom-width': values ? '46px' : '26px' }"></div>
    </template>
    <p v-else-if="!times.length" class="graph-empty">No data for this period</p>
    <template v-else>
        <p class="graph-time" aria-live="polite">{{ at === undefined ? daysLabel(times[0]!, last, 'numeric') : hourLabel(times[at]!) }}</p>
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
