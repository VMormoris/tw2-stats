<script setup lang="ts">
import { computed, nextTick, onMounted, ref, useTemplateRef, watch } from 'vue';
import SiteIcon from '../components/layout/SiteIcon.vue';
import SkeletonText from '../components/layout/SkeletonText.vue';
import PageLink from '../components/navigation/PageLink.vue';
import ServerPicker from '../components/world/ServerPicker.vue';
import { ask } from '@/lib/api';
import { format } from '@/lib/format';
import type { WorldDirectory } from '@/types/api';

type World = WorldDirectory['worlds'][number];
type Column = 'wid' | 'players' | 'tribes' | 'villages';

const columns: Record<Column, string> = { 'wid': 'World', 'players': 'Players', 'tribes': 'Tribes', 'villages': 'Villages' };

const worlds = ref<World[]>([]);
const state = ref<'loading' | 'failed' | 'ready'>('loading');
//Going back to the page shows again what was picked and typed
const server = ref<string>(history.state?.server ?? '');
const search = ref<string>(history.state?.search ?? '');
/** The column that was clicked, undefined for the default order */
const column = ref<Column>();
const descending = ref(false);
/** The popover over a world's dot or bar */
const popover = ref<{ text: string, x: number, y: number }>();
const box = useTemplateRef('box');

const servers = computed(() => [...new Set(worlds.value.map((world) => world.server))].sort());
const results = computed(() => worlds.value.filter((world) =>
    (!server.value || server.value === world.server) &&
    `${world.wid} ${world.name}`.toLowerCase().includes(search.value.trim().toLowerCase())
).sort(compare));

const status = (world: World) => world.finished ? 'Inactive' : 'Active';
/** What the bar shows */
const activity = (world: World) => `${format(world.active)} of ${format(world.players)} players active`;

/** By id, with the numbers compared as numbers: en69 is before en100 */
const byId = (a: World, b: World) => a.wid.localeCompare(b.wid, 'en', { numeric: true });

/** By the clicked column, or the active worlds first. Equal ones are ordered by id */
function compare(a: World, b: World): number
{
    if(!column.value)
        return Number(a.finished) - Number(b.finished) || byId(a, b);
    const order = column.value === 'wid' ? byId(a, b) : a[column.value] - b[column.value];
    return (descending.value ? -order : order) || byId(a, b);
}

/** Orders by a column, the largest numbers first, or reverses it when it already is the order */
function sortBy(picked: Column)
{
    descending.value = picked === column.value ? !descending.value : picked !== 'wid';
    column.value = picked;
}

async function explain(event: MouseEvent, text: string)
{
    const { left, top, width } = (event.currentTarget as HTMLElement).getBoundingClientRect();
    popover.value = { text, 'x': left + width / 2, 'y': top };
    await nextTick();
    if(!box.value || !popover.value)
        return;
    const half = box.value.offsetWidth / 2 + 8;//It stays on the screen
    popover.value.x = Math.max(Math.min(popover.value.x, document.documentElement.clientWidth - half), half);
}

async function load()
{
    state.value = 'loading';
    const { data } = await ask<WorldDirectory>('/api/worlds/directory', {});
    worlds.value = data?.worlds ?? [];
    state.value = data ? 'ready' : 'failed';
}

onMounted(load);
watch([server, search], () => {
    history.replaceState({ ...history.state, 'server': server.value, 'search': search.value }, '');
});
</script>

<template>
<section class="browser" aria-labelledby="worlds-heading">
    <h1 id="worlds-heading">World Statistics</h1>
    <div id="directory">
        <p v-if="state === 'failed'" role="alert">Couldn't load worlds. <button type="button" @click="load">Try again</button></p>
        <p v-else-if="state === 'ready' && !worlds.length">No worlds are available yet.</p>
        <template v-else>
            <div class="filters">
                <server-picker v-model="server" :servers="servers"></server-picker>
                <input v-model="search" type="search" aria-label="Search worlds" placeholder="Name or ID">
            </div>
            <p v-if="state === 'ready' && !results.length" role="status">No matching worlds. Try a different name or server.</p>
            <div v-else class="world-list" @scroll="popover = undefined">
                <table aria-label="Worlds">
                    <thead>
                        <tr>
                            <th><span class="sr-only">Status</span></th>
                            <th v-for="(name, key) in columns" :key="key" :aria-sort="key !== column ? undefined : descending ? 'descending' : 'ascending'">
                                <button type="button" @click="sortBy(key)">{{ name }}</button>
                            </th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody v-if="state === 'loading'" class="loading" aria-busy="true">
                        <tr v-for="row in 20" :key="row">
                            <td class="status"></td>
                            <th scope="row"><b><skeleton-text text="EN100"></skeleton-text></b><skeleton-text text="World name"></skeleton-text></th>
                            <td><skeleton-text text="1,000"></skeleton-text><span class="meter unknown"></span></td>
                            <td><skeleton-text text="100"></skeleton-text></td>
                            <td><skeleton-text text="1,000"></skeleton-text></td>
                            <td><site-icon name="arrow"></site-icon></td>
                        </tr>
                    </tbody>
                    <tbody v-else>
                        <tr v-for="world in results" :key="world.wid">
                            <td class="status" :class="{ active: !world.finished }">
                                <span class="sr-only">{{ status(world) }}</span>
                                <page-link :to="`/${world.wid}`" :name="world.name" tabindex="-1" aria-hidden="true" @mouseenter="explain($event, `${status(world)} world`)" @mouseleave="popover = undefined"></page-link>
                            </td>
                            <th scope="row"><page-link :to="`/${world.wid}`" :name="world.name"><b>{{ world.wid.toUpperCase() }}</b>{{ world.name }}</page-link></th>
                            <td>
                                {{ format(world.players) }}
                                <span v-if="world.active !== null" class="sr-only">{{ activity(world) }}</span>
                                <page-link :to="`/${world.wid}`" :name="world.name" class="meter" :class="{ unknown: world.active === null }" tabindex="-1" aria-hidden="true"
                                    :style="{ '--size': `${(world.active ?? 0) / Math.max(world.players, 1) * 100}%` }"
                                    @mouseenter="explain($event, activity(world))" @mouseleave="popover = undefined"></page-link>
                            </td>
                            <td>{{ format(world.tribes) }}</td>
                            <td>{{ format(world.villages) }}</td>
                            <td><site-icon name="arrow"></site-icon></td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </template>
    </div>
    <div v-if="popover" ref="box" class="popover" aria-hidden="true" :style="{ left: `${popover.x}px`, top: `${popover.y}px` }">{{ popover.text }}</div>
</section>
</template>
