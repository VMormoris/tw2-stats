<script setup lang="ts">
import { ref, onMounted } from 'vue';
import PageLink from '../navigation/PageLink.vue';
import TableComponent from '../tables/templates/TableComponent.vue';
import TopRanks from '../graphs/TopRanks.vue';
import type { Point } from '../../charts';
import { GET } from '@/lib/api';
import { link } from '@/lib/cells';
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
const headers = ref({
    'tribe': ['#', 'Name', 'Points', 'Members', 'Villages', 'Domination/VP'],
    'player': ['#', 'Name', 'Points', 'Villages', 'Domination/VP']
});

const loading = ref<Record<Ranked, boolean>>({ 'tribe': true, 'player': true });
const top = ref<Record<Ranked, { name: string; ranks: Point[] }[]>>({ 'tribe': [], 'player': [] });

onMounted(() => {
    GET<TopPlayers>(`/api/${world}`, {'view': 'players'}, (resp) => { updateRankAndGraph('player', resp); });
    GET<TopTribes>(`/api/${world}`, {'view': 'tribes'}, (resp) => { updateRankAndGraph('tribe', resp); });

});

function updateRankAndGraph(endpoint: Ranked, obj: TopTribes | TopPlayers)
{
    if(props.wcond === 'Domination')
    {
        headers.value['tribe'][5] = 'Domination';
        headers.value['player'][4] = 'Domination';
    }
    else
    {
        headers.value['tribe'][5] = 'Victory Points';
        headers.value['player'][4] = 'Victory Points';
    }

    loading.value[endpoint] = false;

    //Setup local variables
    const top5: (TopPlayers['top5'][number] & { members?: number })[] = obj['top5'];//Only tribes have members
    const history = obj['history'];
    const count = obj['count'];
    const ranks: Record<number, Point[]> = {};//By id

    //Setup table
    top5.forEach((obj) => {
        //Setup local variables
        const name = link(`/${world}/${endpoint}?id=${obj['id']}`, obj['name']);
        const villages =  endpoint === 'tribe' ? format(obj['villages']) : link(`/${world}/${endpoint}?id=${obj['id']}&view=villages`, format(obj['villages']));

        const row: Row = {
            'num': obj['rankno'],
            'name': name,
            'points': format(obj['points'])
        };

        if(obj['members'] !== undefined)
            row['members'] = link(`/${world}/${endpoint}?id=${obj['id']}&view=members`, format(obj['members']));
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
        <top-ranks v-if="top[type].length" :data-graph="`top-${type}s`" :top="top[type]"></top-ranks>
    </section>
</template>
