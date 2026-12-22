<script setup lang="ts">
import { ref, onMounted } from 'vue';
import PageLink from '../navigation/PageLink.vue';
import TableComponent from '../tables/templates/TableComponent.vue';
import { ScatterChart, palette, type Point } from '../../charts';
import type { ChartData, ChartOptions } from 'chart.js';
import { GET } from '@/lib/api';
import { link } from '@/lib/cells';
import { createDateLabel, format } from '@/lib/format';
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
const graphdata = ref<Record<Ranked, ChartData<'scatter', Point[]>>>({'tribe': { 'datasets': [] }, 'player': { 'datasets': [] } });
const options = ref<ChartOptions<'scatter'>>({scales:{x:{ticks:{callback: function(val, index){ return index % 3 === 0 ? createDateLabel(Math.trunc(Number(val))) : '';}}}, y:{ reverse: true, ticks:{ stepSize: 1 } }}});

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
    const datasets: ChartData<'scatter', Point[]>['datasets'] = [];
    const points: Record<number, Point[]> = {};//Data of each dataset, by id

    //Setup table
    top5.forEach((obj) => {
        //Setup local variables
        const name = link(`/${world}/${endpoint}?id=${obj['id']}`, obj['name']);
        const villages =  endpoint === 'tribe' ? format(obj['villages']) : link(`/${world}/${endpoint}?id=${obj['id']}&view=villages`, format(obj['villages']));
        const index = obj['rankno'] - 1;

        const row: Row = {
            'num': obj['rankno'],
            'name': name,
            'points': format(obj['points'])
        };

        if(obj['members'] !== undefined)
            row['members'] = link(`/${world}/${endpoint}?id=${obj['id']}&view=members`, obj['members']);
        row['villages'] = villages;
        row['domination'] = props.wcond === 'Domination' ? format(obj['villages']/count*100) + '%' : format(obj['vp']);
        rows.value[endpoint].push(row);
        
        const data: Point[] = points[obj['id']] = [];
        datasets.push({
            'label': obj['name'] ?? '',
            'data': data,
            'backgroundColor': palette[index],
            'borderColor': palette[index],
            'showLine': true,
            'pointRadius': 0
        });
    });

    history.forEach((obj) => {
        const timestamp = new Date(obj['timestamp']).getTime();
        points[obj['id']]?.push({ 'x': timestamp, 'y': obj['rankno']});
    });

    graphdata.value[endpoint]['datasets'] = datasets;
}

</script>

<template>
    <section v-for="type in ranked" :key="type">
        <h2>Top 5 {{ type }}s <page-link :to="showall[type]">Show all</page-link></h2>
        <table-component :headers="headers[type]" :rows="rows[type]" :loading="loading[type]"></table-component>
        <ScatterChart v-if="!loading[type]" :data="graphdata[type]" :options="options"/>
    </section>
</template>
