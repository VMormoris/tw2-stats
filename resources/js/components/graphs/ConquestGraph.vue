<!-- Share of each tribe or player in the villages that were won or lost -->
<script setup lang="ts">
import { computed, ref } from 'vue';
import { shares } from '../../charts';
import { format } from '@/lib/format';

/** The neutral ones aren't a tribe or a player, e.g. the barbarians */
const props = defineProps<{ entries: { name: string; value: number; neutral: boolean }[] }>();

const selected = ref<number>();

const total = computed(() => props.entries.reduce((sum, entry) => sum + entry.value, 0));
const reading = computed(() => {
    const entry = props.entries[selected.value ?? -1];
    if(!entry)
        return { 'value': format(total.value), 'note': total.value === 1 ? 'village' : 'villages' };
    return { 'value': format(entry.value / total.value * 100) + '%', 'note': `${format(entry.value)} of ${format(total.value)}` };
});

/** Point of the ring after the given part of it, from the top and clockwise */
function position(part: number): string
{
    const angle = part * 2 * Math.PI;
    return `${60 + 48 * Math.sin(angle)} ${60 - 48 * Math.cos(angle)}`;
}

const sections = computed(() => {
    let used = 0;
    return props.entries.map((entry, index) => {
        const start = used / total.value;
        used += entry.value;
        //Leave a gap before the next one, but keep the smallest ones visible
        const size = props.entries.length === 1 ? 1 : Math.max(entry.value / total.value - .005, .0035);
        return {
            ...entry,
            'color': entry.neutral && entry.name === 'Other' ? '#68717d' : shares[index % shares.length]!,
            //In two halves, because an arc can't be a whole circle
            'path': `M${position(start)}A48 48 0 0 1 ${position(start + size / 2)}A48 48 0 0 1 ${position(start + size)}`
        };
    });
});

function select(index: number) { selected.value = selected.value === index ? undefined : index; }
const faded = (index: number) => selected.value !== undefined && selected.value !== index;
</script>

<template>
<figure class="graph donut">
    <p v-if="!total" class="graph-empty">No data for this period</p>
    <template v-else>
        <div class="ring">
            <svg viewBox="0 0 120 120" aria-hidden="true">
                <path v-for="(section, index) in sections" :key="index" :class="{ 'faded': faded(index) }" :stroke="section.color" :d="section.path" @click="select(index)"/>
            </svg>
            <p aria-live="polite"><strong>{{ reading.value }}</strong>{{ reading.note }}</p>
        </div>
        <button v-for="(section, index) in sections" :key="index" :class="{ 'faded': faded(index) }" :aria-pressed="selected === index" @click="select(index)">
            <i :style="{ 'background': section.color }"></i><span>{{ section.name }}</span><b>{{ format(section.value) }}</b>
        </button>
    </template>
</figure>
</template>
