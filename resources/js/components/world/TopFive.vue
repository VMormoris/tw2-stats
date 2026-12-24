<script setup lang="ts">
import { computed, onMounted, ref, watchEffect } from 'vue';
import PageLink from '../navigation/PageLink.vue';
import TableComponent from '../tables/templates/TableComponent.vue';
import TopRanks from '../graphs/TopRanks.vue';
import type { Point } from '../../charts';
import { failed, GET } from '@/lib/api';
import { link, named } from '@/lib/cells';
import { format } from '@/lib/format';
import { use_world } from '@/lib/query';
import type { TopPlayers, TopTribes, WinCondition } from '@/types/api';
import type { Row } from '@/types/table';

const ranked = ['tribe', 'player'] as const;
type Ranked = typeof ranked[number];

const props = defineProps<{ wcond?: WinCondition }>();

const world = use_world();
const showall = { 'tribe': `/${world}/tribes`, 'player': `/${world}/players` };
const rows = ref<Record<Ranked, Row[]>>({ 'tribe': [], 'player': []});
const headers = computed(() => {
    const score = props.wcond && (props.wcond === 'Domination' ? 'Domination' : 'Victory Points');
    return {
        'tribe': ['#', 'Name', 'Points', 'Members', 'Villages', score],
        'player': ['#', 'Name', 'Points', 'Villages', score]
    };
});

const loading = ref<Record<Ranked, boolean>>({ 'tribe': true, 'player': true });
const top = ref<Record<Ranked, { name: string; ranks: Point[] }[]>>({ 'tribe': [], 'player': [] });

const answers = ref<{ player?: TopPlayers; tribe?: TopTribes }>({});

onMounted(() => {
    GET<TopPlayers>(`/api/${world}`, {'view': 'players'}, (resp) => { answers.value.player = resp; });
    GET<TopTribes>(`/api/${world}`, {'view': 'tribes'}, (resp) => { answers.value.tribe = resp; });
});

//The last column depends on the world's win condition, which may load after the rows
watchEffect(() => {
    if(!props.wcond)
        return;
    ranked.forEach((type) => {
        const resp = answers.value[type];
        if(resp && loading.value[type])
            updateRankAndGraph(type, resp);
    });
});

function updateRankAndGraph(endpoint: Ranked, obj: TopTribes | TopPlayers)
{
    loading.value[endpoint] = false;

    //Setup local variables
    const top5: (TopPlayers['top5'][number] & { members?: number })[] = obj['top5'];//Only tribes have members
    const history = obj['history'];
    const count = obj['count'];
    const ranks: Record<number, Point[]> = {};//By id

    //Setup table
    top5.forEach((obj) => {
        //Setup local variables
        const name = named(`/${world}/${endpoint}?id=${obj['id']}`, obj['name']);
        const villages =  endpoint === 'tribe' ? format(obj['villages']) : link(`/${world}/${endpoint}?id=${obj['id']}&view=villages`, format(obj['villages']), obj['name']);

        const row: Row = {
            'num': obj['rankno'],
            'name': name,
            'points': format(obj['points'])
        };

        if(obj['members'] !== undefined)
            row['members'] = link(`/${world}/${endpoint}?id=${obj['id']}&view=members`, format(obj['members']), obj['name']);
        row['villages'] = villages;
        row['domination'] = props.wcond === 'Domination' ? format(obj['villages']/count*100) + '%' : format(obj['vp']);
        rows.value[endpoint].push(row);
        ranks[obj['id']] = [];
    });

    history.forEach((obj) => {
        const timestamp = new Date(obj['timestamp']).getTime();
        ranks[obj['id']]?.push({ 'x': timestamp, 'y': obj['rankno']});
    });

    top.value[endpoint] = top5.map((obj) => ({ 'name': obj['name'] ?? 'Unknown', 'ranks': ranks[obj['id']]! }));
}

</script>

<template>
    <section v-for="type in ranked" :key="type">
        <h2>Top 5 {{ type }}s <page-link :to="showall[type]">Show all</page-link></h2>
        <table-component :headers="headers[type]" :rows="rows[type]" :loading="loading[type]" :items="5" :empty="`No ${type}s yet`"></table-component>
        <top-ranks v-if="loading[type] ? !failed : top[type].length" :data-graph="`top-${type}s`" :top="top[type]" :loading="loading[type]"></top-ranks>
    </section>
</template>
