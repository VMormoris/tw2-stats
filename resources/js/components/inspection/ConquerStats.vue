<script setup lang="ts">
import { computed, onMounted, ref } from 'vue';
import EntityTitle from '../layout/EntityTitle.vue';
import LoadingSpinner from '../layout/LoadingSpinner.vue';
import SkeletonText from '../layout/SkeletonText.vue';
import ConquestGraph from '../graphs/ConquestGraph.vue';
import { shares } from '../../charts';
import { failed, GET } from '@/lib/api';
import { format } from '@/lib/format';
import { use_world } from '@/lib/query';
import { update_url } from '@/router';
import type { Endpoint, StatsBySpec, StatsRow } from '@/types/api';

const props = defineProps<{
    endpoint: Endpoint;
    id?: number | string;
    name?: string;//Undefined while it's loading
}>();

const specs = ['gvt', 'lvt', 'gvp', 'lvp', 'barbarians'] as const;
const stats = ref<StatsBySpec>({});
const loading = computed(() => specs.some((spec) => stats.value[spec] === undefined));

const world = use_world();

onMounted(() => {
    update_url({ 'id': props.id , 'view': 'stats' });
    specs.forEach((spec) => {
        GET<StatsBySpec>(`/api/${world}/${props.endpoint}`, { 'id': props.id, 'view': 'stats', spec }, (resp) => { Object.assign(stats.value, resp); });
    });
});

const amount = (row: StatsRow) => row.gains ?? row.losses ?? 0;
const sum = (rows: StatsRow[]) => rows.reduce((total, row) => total + amount(row), 0);
/** The 7th row is the sum of the rest */
const isOther = (row: StatsRow) => row.num === 7;

/** What the graphs show of the gains and the losses. The ones in both have the same color */
function compare(page: 'tribe' | 'player', gains: StatsRow[] = [], losses: StatsRow[] = [])
{
    const colors = new Map<number, string>();
    [gains, losses].forEach((rows) => {
        const named = rows.filter((row) => !isOther(row));
        const free = shares.filter((color) => !named.some((row) => colors.get(row.id) === color));
        named.forEach((row) => { if(!colors.has(row.id)) colors.set(row.id, free.shift()!); });
    });

    const own = page === props.endpoint ? Number(props.id) : undefined;
    const [from, to] = [gains, losses].map((rows) => rows.map((row) => ({
        'name': row.name ?? 'Unknown',
        'value': amount(row),
        'color': isOther(row) ? '#68717d' : colors.get(row.id)!,
        'url': row.id === 0 ? undefined : `/${world}/${page}?id=${row.id}`,
        'note': row.id === own && !isOther(row) ? (page === 'tribe' ? 'own members' : 'own villages') : undefined
    })));
    return { 'gains': from!, 'losses': to! };
}

const tribes = computed(() => compare('tribe', stats.value.gvt, stats.value.lvt));
const players = computed(() => compare('player', stats.value.gvp, stats.value.lvp));

const losses = computed(() => sum(stats.value.lvp ?? []));
/** Who the gained villages belonged to */
const sources = computed(() => ({ 'Barbarians': stats.value.barbarians ?? 0, 'Players': sum(stats.value.gvp ?? []) }));
const gains = computed(() => sources.value.Barbarians + sources.value.Players);
</script>

<template>
<entity-title :name="props.name" page="Conquer Stats"></entity-title>
<loading-spinner v-if="loading && failed"></loading-spinner>
<div v-else-if="loading" class="conquest-stats" aria-busy="true">
    <section>
        <div class="loading">
            <h2>Gains <span><skeleton-text text="100"></skeleton-text></span></h2>
            <div class="sources skeleton"></div>
            <p><span v-for="source in ['Barbarians 100 50%', 'Players 100 50%']" :key="source"><skeleton-text :text="source"></skeleton-text></span></p>
        </div>
        <conquest-graph title="From tribes" :entries="[]" loading></conquest-graph>
        <conquest-graph title="From players" :entries="[]" loading></conquest-graph>
    </section>
    <section>
        <div class="loading"><h2>Losses <span><skeleton-text text="100"></skeleton-text></span></h2></div>
        <conquest-graph title="To tribes" :entries="[]" loading></conquest-graph>
        <conquest-graph title="To players" :entries="[]" loading></conquest-graph>
    </section>
</div>
<div v-else class="conquest-stats">
    <section>
        <div>
            <h2>Gains <span>{{ format(gains) }}</span></h2>
            <p v-if="!gains">No villages gained yet</p>
            <template v-else>
                <div class="sources" aria-hidden="true"><i v-for="(value, name) in sources" v-show="value" :key="name" :style="{ 'flex': `${value} 0 3px` }"></i></div>
                <p><span v-for="(value, name) in sources" :key="name"><i></i>{{ name }} <b>{{ format(value) }}</b> {{ Math.round(value / gains * 100) }}%</span></p>
            </template>
        </div>
        <template v-if="sources.Players">
            <conquest-graph data-graph="gains-tribes" title="From tribes" :entries="tribes.gains"></conquest-graph>
            <conquest-graph data-graph="gains-players" title="From players" :entries="players.gains"></conquest-graph>
        </template>
    </section>
    <section>
        <div>
            <h2>Losses <span>{{ format(losses) }}</span></h2>
            <p v-if="!losses">No villages lost yet</p>
        </div>
        <template v-if="losses">
            <conquest-graph data-graph="losses-tribes" title="To tribes" :entries="tribes.losses"></conquest-graph>
            <conquest-graph data-graph="losses-players" title="To players" :entries="players.losses"></conquest-graph>
        </template>
    </section>
</div>
</template>
