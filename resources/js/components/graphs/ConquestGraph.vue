<!-- The tribes or players that villages were won from or lost to, and their shares -->
<script setup lang="ts">
import { computed, ref } from 'vue';
import PageLink from '../navigation/PageLink.vue';
import SkeletonText from '../layout/SkeletonText.vue';
import { format } from '@/lib/format';

const props = defineProps<{ title: string; entries: { name: string; value: number; color: string; url?: string; note?: string }[]; loading?: boolean }>();

const selected = ref<number>();

const total = computed(() => props.entries.reduce((sum, entry) => sum + entry.value, 0));

function percentage(value: number): string
{
    const share = value / total.value * 100;
    return share < .5 ? '<1%' : `${Math.round(share)}%`;
}

const reading = computed(() => {
    const entry = props.entries[selected.value ?? -1];
    if(!entry)
        return { 'value': format(total.value), 'note': total.value === 1 ? 'village' : 'villages' };
    return { 'value': percentage(entry.value), 'note': `${format(entry.value)} of ${format(total.value)}` };
});

/** Point of the ring after the given part of it, from the top and clockwise */
function position(part: number): string
{
    const angle = part * 2 * Math.PI;
    return `${60 + 48 * Math.sin(angle)} ${60 - 48 * Math.cos(angle)}`;
}

const sections = computed(() => {
    let used = 0;
    return props.entries.map((entry) => {
        const start = used / total.value;
        used += entry.value;
        //Leave a gap before the next one, but keep the smallest ones visible
        const size = props.entries.length === 1 ? 1 : Math.max(entry.value / total.value - .005, .0035);
        //In two halves, because an arc can't be a whole circle
        return { ...entry, 'path': `M${position(start)}A48 48 0 0 1 ${position(start + size / 2)}A48 48 0 0 1 ${position(start + size)}` };
    });
});

function select(index: number) { selected.value = selected.value === index ? undefined : index; }
const faded = (index: number) => selected.value !== undefined && selected.value !== index;
</script>

<template>
<figure class="graph donut" :class="{ loading }" :aria-busy="loading">
    <h3>{{ title }}</h3>
    <div v-if="loading">
        <div class="ring"><svg viewBox="0 0 120 120"><circle cx="60" cy="60" r="48"/></svg><p><strong><skeleton-text text="10"></skeleton-text></strong><skeleton-text text="villages"></skeleton-text></p></div>
        <table>
            <tbody>
                <tr v-for="row in 7" :key="row"><td><button type="button" class="skeleton" disabled></button><skeleton-text text="Player name"></skeleton-text></td><td><skeleton-text text="10"></skeleton-text></td><td><skeleton-text text="10%"></skeleton-text></td></tr>
            </tbody>
        </table>
    </div>
    <div v-else>
        <div class="ring">
            <svg viewBox="0 0 120 120" aria-hidden="true">
                <path v-for="(section, index) in sections" :key="index" :class="{ 'faded': faded(index) }" :stroke="section.color" :d="section.path" @click="select(index)"/>
            </svg>
            <p aria-live="polite"><strong>{{ reading.value }}</strong>{{ reading.note }}</p>
        </div>
        <table>
            <tbody>
                <tr v-for="(section, index) in sections" :key="index" :class="{ 'faded': faded(index) }" @click="select(index)">
                    <td>
                        <button type="button" :style="{ 'background': section.color }" :aria-label="`Highlight ${section.name}`" :aria-pressed="selected === index"></button>
                        <page-link v-if="section.url" :to="section.url" :name="section.name" @click.stop>{{ section.name }}</page-link>
                        <template v-else>{{ section.name }}</template>
                        <small v-if="section.note">{{ section.note }}</small>
                    </td>
                    <td>{{ format(section.value) }}</td>
                    <td>{{ percentage(section.value) }}</td>
                </tr>
            </tbody>
        </table>
    </div>
</figure>
</template>
