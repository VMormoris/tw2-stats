<script setup lang="ts">
import { ref, onMounted } from 'vue';
import TableComponent from '../tables/templates/TableComponent.vue';
import { ScatterChart, type Point } from '../../charts';
import type { ChartData, ChartOptions } from 'chart.js';
import { GET } from '@/lib/api';
import { createDateLabel, format } from '@/lib/format';
import { globals } from '@/lib/globals';
import { extract_world } from '@/lib/query';
import type { TopPlayers, TopTribes } from '@/types/api';
import type { Row } from '@/types/table';

type Ranked = 'tribe' | 'player';

const world = ref('');
const link = ref({ 'tribe': '', 'player': '' });
const rows = ref<Record<Ranked, Row[]>>({ 'tribe': [], 'player': []});
const headers = ref({
    'tribe': ['#', 'Name', 'Points', 'Members', 'Villages', 'Domination/VP'],
    'player': ['#', 'Name', 'Points', 'Villages', 'Domination/VP']
});

const loadingTribe = ref(true);
const loadingPlayer = ref(true);
const graphdata = ref<Record<Ranked, ChartData<'scatter', Point[]>>>({'tribe': { 'datasets': [] }, 'player': { 'datasets': [] } });
const options = ref<ChartOptions<'scatter'>>({scales:{x:{ticks:{callback: function(val, index){ return index % 3 === 0 ? createDateLabel(Math.trunc(Number(val))) : '';}}}, y:{ reverse: true, ticks:{ stepSize: 1 } }}});

onMounted(() => {
    const url = document.location.href;
    world.value = extract_world(url);

    link.value = { 'tribe': `/${world.value}/tribes`, 'player': `/${world.value}/players` };
    GET<TopPlayers>(`/api/${world.value}`, {'view': 'players'}, (resp) => { updateRankAndGraph('player', resp); });
    GET<TopTribes>(`/api/${world.value}`, {'view': 'tribes'}, (resp) => { updateRankAndGraph('tribe', resp); });

});

function updateRankAndGraph(endpoint: Ranked, obj: TopTribes | TopPlayers)
{
    if(globals.wcond === 'Domination')
    {
        headers.value['tribe'][5] = 'Domination';
        headers.value['player'][4] = 'Domination';
    }
    else
    {
        headers.value['tribe'][5] = 'Victory Points';
        headers.value['player'][4] = 'Victory Points';
    }

    if(endpoint === 'player')
        loadingPlayer.value = false;
    else if(endpoint === 'tribe')
        loadingTribe.value = false;

    const colorpalette = ['rgb(255, 99, 132)', 'rgb(255, 159, 64)', 'rgb(255, 205, 86)', 'rgb(75, 192, 192)', 'rgb(54, 162, 235)'];
    //Setup local variables
    const top5 = obj['top5'];
    const history = obj['history'];
    const count = obj['count'];
    const datasets: ChartData<'scatter', Point[]>['datasets'] = [];
    const points: Record<number, Point[]> = {};//Data of each dataset, by id

    //Setup table
    top5.forEach((obj) => {
        //Setup local variables
        const name = `<a href="/${world.value}/${endpoint}?id=${obj['id']}">${obj['name']}</a>`;
        const villages =  endpoint === 'tribe' ? format(obj['villages']) : `<a href="/${world.value}/${endpoint}?id=${obj['id']}&view=villages">${format(obj['villages'])}</a>`;
        const index = obj['rankno'] - 1;

        const row: Row = {
            'num': obj['rankno'],
            'name': name,
            'points': format(obj['points'])
        };

        if('members' in obj)
            row['members'] = `<a href="/${world.value}/${endpoint}?id=${obj['id']}&view=members">${obj['members']}</a>`;
        row['villages'] = villages;
        row['domination'] = globals.wcond === 'Domination' ? format(obj['villages']/count*100) + '%' : format(obj['vp']);
        rows.value[endpoint].push(row);
        
        const data: Point[] = points[obj['id']] = [];
        datasets.push({
            'label': String(obj['name']),
            'data': data,
            'backgroundColor': colorpalette[index],
            'borderColor': colorpalette[index],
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
    <div class="container" style="width: 50%;">
        
        <div class="text-center">
            <strong><a style="font-size: 20px">Top 5 tribes </a></strong><a style="font-size: 20px" :href="link.tribe">show all</a>
        </div>

        <div class="mt-2">
            <table-component :headers="headers.tribe" :rows="rows.tribe" :loading="loadingTribe"></table-component>
        </div>

        <div class="mt-5 mb-2" v-if="!loadingTribe">
            <ScatterChart :data="graphdata.tribe" :options="options"/>
        </div>

    </div>

    <div class="container" style="width: 50%;">
        
        <div class="text-center">
            <strong><a style="font-size: 20px">Top 5 players </a></strong><a style="font-size: 20px" :href="link.player">show all</a>
        </div>

        <div class="mt-2">
            <table-component :headers="headers.player" :rows="rows.player" :loading="loadingPlayer"></table-component>
        </div>
        <div class="mt-5 mb-2" v-if="!loadingPlayer">
            <ScatterChart :data="graphdata.player" :options="options"/>
        </div>

    </div>
</template>