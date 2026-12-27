<!-- Ranks of the current top 5: a line for each one of them, or a bar for each rank that shows who held it -->
<script setup lang="ts">
import { computed, ref } from 'vue';
import TimeGraph from './TimeGraph.vue';
import SkeletonText from '../layout/SkeletonText.vue';
import { format } from '@/lib/format';
import { flats, line, palette, steps, type Point } from '../../charts';

const props = defineProps<{ top: { name: string; ranks: Point[] }[]; loading?: boolean }>();

const bars = ref(false);//Easier to read than the lines when the ranks change a lot
const focus = ref<string>();//Who was selected from the names

const lane = computed(() => bars.value ? 44 : 32);
const series = computed(() => props.top.map(({ name, ranks }, index) => ({
    name,
    'color': palette[index]!,
    'steps': steps(ranks),
    'rankAt': new Map(ranks.map((point) => [point.x, point.y]))
})));
const times = computed(() => [...new Set(props.top.flatMap(({ ranks }) => ranks.map((point) => point.x)))].sort((a, b) => a - b));
/** Ranks after the last of the top share a lane, where each one of the top has its own thinner bar */
const below = computed(() => props.top.length + 1);
const lanes = computed(() => below.value - (props.top.some(({ ranks }) => ranks.some((point) => point.y >= below.value)) ? 0 : 1));

const center = (rank: number) => rank * lane.value - (bars.value ? 12 : 16);
const y = (rank: number, index: number) => rank < below.value ? center(rank) : center(below.value) + (index - (props.top.length - 1) / 2) * 3;

function holders(rank: number, at: number)
{
    const held = series.value.map((one) => ({ ...one, 'rank': one.rankAt.get(times.value[at]!) ?? 0 }));
    return rank < below.value ? held.filter((one) => one.rank === rank) : held.filter((one) => one.rank >= rank);
}

function names(rank: number, at: number)
{
    const list = holders(rank, at);
    if(rank < below.value)
        return [{ 'name': list[0]?.name ?? 'Other', 'rank': '' }];//Someone who isn't in the top anymore
    return list.map((one) => ({ 'name': one.name, 'rank': ` ${format(one.rank)}` }));
}

/** The one that stands out: selected or pointed at, when there is one */
function active(at: number | undefined, row: number)
{
    return focus.value ?? (at === undefined || row < 0 ? undefined : holders(Math.ceil(row / lane.value), at)[0]?.name);
}
</script>

<template>
<time-graph title="Rank in the last 7 days" heading="h3" :times="times" :hours="168" :height="(loading ? 5 : lanes) * lane" :loading="loading" :lines="[1, 2, 3, 4, 5].map(center)"
    :mock="[[1, 1, 2, 2, 2, 1, 1], [4, 3, 3, 3, 4, 5, 4]].map((ranks) => ranks.map(center))">
    <template #loading-legend><div class="graph-keys"><span v-for="key in 5" :key="key"><i class="skeleton"></i><skeleton-text text="Tribe name"></skeleton-text></span></div></template>
    <template #loading-label="{ index, y }"><span :style="{ 'top': `${y - 9}px` }">{{ index + 1 }}</span></template>
    <template #value>
        <span class="graph-switch" role="group" aria-label="Type of graph">
            <button :aria-pressed="!bars" @click="bars = false">Lines</button>
            <button :aria-pressed="bars" @click="bars = true">Bars</button>
        </span>
    </template>
    <template #legend="{ at }">
        <div class="graph-keys">
            <button v-for="one in series" :key="one.name" :aria-pressed="focus === one.name" @click="focus = focus === one.name ? undefined : one.name">
                <i :style="{ 'background': one.color }"></i><span>{{ one.name }}</span> <b>{{ format(one.rankAt.get(times[at ?? times.length - 1]!) ?? null) || '-' }}</b>
            </button>
        </div>
    </template>
    <template #default="{ x, width, at, row }">
        <g v-for="rank in lanes" :key="rank">
            <path :class="bars ? 'bar track' : 'grid'" :stroke-width="bars ? (rank === below ? 15 : 12) : 1" :d="`M24 ${center(rank)}H${width}`"/>
            <text :y="center(rank) + 4">{{ rank }}{{ rank === below ? '+' : '' }}</text>
            <foreignObject v-if="bars" x="24" :y="center(rank) - 28" :width="width - 24" height="20">
                <div class="graph-names">
                    <template v-if="at === undefined && names(rank, 0)[0]?.name !== names(rank, times.length - 1)[0]?.name">
                        <span v-for="one in names(rank, 0)" :key="one.name"><i>{{ one.name }}</i>{{ one.rank }}</span>
                    </template>
                    <strong v-for="one in names(rank, at ?? times.length - 1)" :key="one.name"><i>{{ one.name }}</i>{{ one.rank }}</strong>
                </div>
            </foreignObject>
        </g>
        <g v-if="bars" class="drawn">
            <template v-for="(one, index) in series" :key="index">
                <path v-for="low in lanes === below ? [false, true] : [false]" :key="String(low)" class="bar" :stroke="one.color" :stroke-width="low ? 3 : 12"
                    :opacity="[undefined, one.name].includes(active(at, row)) ? 1 : .25"
                    :d="flats(one.steps.filter((step) => step.y >= below === low), x, (rank) => y(rank, index))"/>
            </template>
        </g>
        <g v-else class="drawn">
            <path v-for="(one, index) in series" :key="index" class="line" :style="{ 'stroke': one.color }"
                :opacity="[undefined, one.name].includes(active(at, row)) ? 1 : .2" :d="line(one.steps, x, (rank) => y(rank, index))"/>
        </g>
        <path v-if="at !== undefined" class="cursor" :d="`M${x(times[at]!)} 0V${lanes * lane}`"/>
    </template>
</time-graph>
</template>
