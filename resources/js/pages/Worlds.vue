<script setup lang="ts">
import { computed, onMounted, ref, watch } from 'vue';
import SiteIcon from '../components/layout/SiteIcon.vue';
import PageLink from '../components/navigation/PageLink.vue';
import ServerPicker from '../components/world/ServerPicker.vue';
import { ask } from '@/lib/api';
import { format } from '@/lib/format';
import type { WorldDirectory } from '@/types/api';

type World = WorldDirectory['worlds'][number];

const worlds = ref<World[]>([]);
const state = ref<'loading' | 'failed' | 'ready'>('loading');
//Going back to the page shows again what was picked and typed
const server = ref<string>(history.state?.server ?? '');
const search = ref<string>(history.state?.search ?? '');

const servers = computed(() => [...new Set(worlds.value.map((world) => world.server))].sort());
const results = computed(() => worlds.value.filter((world) =>
    (!server.value || server.value === world.server) &&
    `${world.wid} ${world.name}`.toLowerCase().includes(search.value.trim().toLowerCase())
));

const status = (world: World) => world.finished ? 'Inactive' : 'Active';
/** What the bar shows, undefined for the worlds that have none */
const activity = (world: World) => world.active === null ? undefined : `${format(world.active)} of ${format(world.players)} players have points`;
/** Explains the dot and the bar */
const hint = (world: World) => [`${status(world)} world`, activity(world)].filter(Boolean).join(', ');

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
        <p v-if="state === 'loading'" role="status">Loading worlds…</p>
        <p v-else-if="state === 'failed'" role="alert">Couldn't load worlds. <button type="button" @click="load">Try again</button></p>
        <p v-else-if="!worlds.length">No worlds are available yet.</p>
        <template v-else>
            <div class="filters">
                <server-picker v-model="server" :servers="servers"></server-picker>
                <input v-model="search" type="search" aria-label="Search worlds" placeholder="Name or ID">
            </div>
            <p v-if="!results.length" role="status">No matching worlds. Try a different name or server.</p>
            <div v-else class="world-list">
                <table aria-label="Worlds by player count">
                    <thead>
                        <tr><th><span class="sr-only">Status</span></th><th>World</th><th>Players</th><th>Tribes</th><th>Villages</th><th></th></tr>
                    </thead>
                    <tbody>
                        <tr v-for="world in results" :key="world.wid" :title="hint(world)">
                            <td class="status" :class="{ active: !world.finished }"><span class="sr-only">{{ status(world) }}</span></td>
                            <th scope="row"><page-link :to="`/${world.wid}`"><b>{{ world.wid.toUpperCase() }}</b>{{ world.name }}</page-link></th>
                            <td>
                                {{ format(world.players) }}
                                <span class="meter" :class="{ unknown: world.active === null }" role="img" :aria-label="activity(world)" :aria-hidden="world.active === null"
                                    :style="{ '--size': `${(world.active ?? 0) / Math.max(world.players, 1) * 100}%` }"></span>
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
</section>
</template>
