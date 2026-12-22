<script setup lang="ts">
import { ref, onMounted } from 'vue';
import InfoTable from '../tables/templates/InfoTable.vue';
import { ScatterChart, BarChart, type Point } from '../../charts';
import type { ChartData, ChartOptions } from 'chart.js';
import { GET } from '@/lib/api';
import { link } from '@/lib/cells';
import { asString, createDateLabel, format } from '@/lib/format';
import { extract_world } from '@/lib/query';
import type { Endpoint, GraphsData, PlayerOverview, TribeOverview, VillageOverview } from '@/types/api';
import type { Row } from '@/types/table';

interface Graphs
{
    points: ChartData<'scatter', Point[]>;
    rank: ChartData<'scatter', Point[]>;
    bash: ChartData<'scatter', Point[]>;
    villages: ChartData<'bar', Point[], number>;
}

interface GraphsOptions
{
    points: ChartOptions<'scatter'>;
    rank?: ChartOptions<'scatter'>;
    bash: ChartOptions<'scatter'>;
    villages: ChartOptions<'bar'>;
}

const props = defineProps<{
    endpoint: Endpoint;
    name: string;
    id?: number | string;
}>();

const info = ref<Row[]>([]);
const loading = ref(true);
const graphsData = ref<Graphs>({
    'points': { 'datasets': [{ 'label': 'Points', 'backgroundColor': 'rgba(255, 99, 132, 0.2)', 'borderColor': 'rgb(225,99,132)', 'fill': true, 'showLine': true, 'pointRadius': 0, 'data': [] }] },
    'rank': { 'datasets': [{ 'label': 'Rank', 'backgroundColor': 'rgba(255, 99, 132, 0.2)', 'borderColor': 'rgb(225,99,132)', 'showLine': true, 'pointRadius': 0, 'data': [] }] },
    'bash': {
        'datasets':
        [
            { 'label': 'Offensive', 'backgroundColor': 'rgba(255, 66, 32, 0.2)', 'borderColor': 'rgb(225,66,32)', 'showLine': true, 'data': [] },
            { 'label': 'Defensive', 'backgroundColor': 'rgba(75, 192, 102, 0.2)', 'borderColor': 'rgb(75, 192, 102)', 'showLine': true, 'data': [] },
            { 'label': 'Total', 'backgroundColor': 'rgba(54, 162, 235, 0.2)', 'borderColor': 'rgb(54, 162, 235)', 'showLine': true, 'data': [] }
        ]
    },
    'villages': { 'labels': [], 'datasets':
        [
            { 'label': 'Same number of villages', 'data': [], 'backgroundColor': 'rgb(255, 205, 86)' },
            { 'label': 'Gain villages', 'data': [], 'backgroundColor': 'rgb(75, 192, 102)' },
            { 'label': 'Lost villages', 'data': [], 'backgroundColor': 'rgb(225, 66, 32)' },
        ]
    }
});
const options = ref<GraphsOptions>({
    'points': {scales:{x:{ticks:{callback: function(val, index){ return index % 3 === 0 ? createDateLabel(Math.trunc(Number(val))) : '';}}}}},
    'bash': {scales:{x:{ticks:{callback: function(val, index) { return index % 3 === 0 ? createDateLabel(Math.trunc(Number(val))) : ''; }}}}, plugins:{tooltip:{callbacks:{label: function(ctx){const label = ctx.dataset.label || ''; return label + ': ' + format(ctx.parsed.y ?? 0) + ' at ' + asString(ctx.parsed.x ?? 0);}}}}},
    'villages': {scales:{x:{ticks:{callback: function(val, index) { return createDateLabel(Number(this.getLabelForValue(Number(val)))); }}}, y:{ suggestedMin: -3, suggestedMax: 3 }},plugins:{tooltip:{callbacks:{title: function(ctx) { return ctx[0]?.dataset.label; },label: function(ctx){const timestamp = parseInt(ctx.label);return (ctx.parsed.y == 0.05 ? 0 : format(ctx.parsed.y ?? 0)) + ' villages at ' + asString(timestamp);}}}}}
});

onMounted(() => {
    const world = extract_world(document.location.href);
    const url = `/api/${world}/${props.endpoint}`;
    const reqobj = { 'id': props.id };
    if(props.endpoint === 'tribe')
        GET<TribeOverview>(url, reqobj, (resp) => {
            loading.value = false;
            TribeInfo(resp.details);
            if(resp.details.vp !== null)//Tribe 0, which has no history
                UpdateGraphs(resp.graphs_data);
        });
    else if(props.endpoint === 'player')
        GET<PlayerOverview>(url, reqobj, (resp) => {
            loading.value = false;
            PlayerInfo(resp.details);
            UpdateGraphs(resp.graphs_data);
        });
    else
        GET<VillageOverview>(url, reqobj, (resp) => {
            loading.value = false;
            VillageInfo(resp.details);
            setData('points', [resp.graphs_data.map((obj) => ({ 'x': new Date(obj['timestamp']).getTime(), 'y': obj['points'] }))]);
        });

    /** Sets the data of a graph's datasets, in their order */
    function setData(graph: keyof Graphs, data: Point[][])
    {
        graphsData.value[graph].datasets.forEach((dataset, index) => { dataset.data = data[index] ?? []; });
    }

    function UpdateGraphs(gd: GraphsData)
    {
        const points: Point[] = [], rank: Point[] = [];
        const offensive: Point[] = [], defensive: Point[] = [], total: Point[] = [];
        const prevbash = { 'obp': 0, 'dbp': 0, 'tbp': 0 };
        gd['general'].forEach((obj, index) => {
            const timestamp = new Date(obj['timestamp']).getTime();
            points.push({ 'x': timestamp, 'y': obj['points'] });
            rank.push({ 'x': timestamp, 'y': obj['rankno'] });
            if(index > 0)
            {
                offensive.push({ 'x': timestamp, 'y': obj['offbash'] - prevbash['obp'] });
                defensive.push({ 'x': timestamp, 'y': obj['defbash'] - prevbash['dbp'] });
                total.push({ 'x': timestamp, 'y': obj['totalbash'] - prevbash['tbp'] });
            }
            else
            {
                prevbash['obp'] = obj['offbash'];
                prevbash['dbp'] = obj['defbash'];
                prevbash['tbp'] = obj['totalbash'];
            }
        });

        const labels: number[] = [];
        const same: Point[] = [], gained: Point[] = [], lost: Point[] = [];
        gd['villages'].forEach((obj, index) => {
            const previous = gd['villages'][index-1];
            if(!previous)
                return;
            const now = obj['villages'];
            const yesterday = previous['villages'];
            const timestamp = new Date(obj['timestamp']).getTime();
            labels.push(timestamp);
            if(now === yesterday)
                same.push({ 'x': timestamp, 'y': 0.05 });
            else if(now > yesterday)
                gained.push({ 'x': timestamp, 'y': now - yesterday});
            else
                lost.push({ 'x': timestamp, 'y': now - yesterday});
        });

        setData('points', [points]);
        setData('rank', [rank]);
        setData('bash', [offensive, defensive, total]);
        setData('villages', [same, gained, lost]);
        graphsData.value.villages.labels = labels;

        //Ranking graph options
        const ranks = rank.map((point) => point.y);
        const min = Math.max(Math.min(...ranks) - 3, 1);
        const max = Math.max(Math.max(...ranks) + 2, 5);
        options.value['rank'] = {scales:{x:{ticks:{callback: function(val, index){ return index % 3 === 0 ? createDateLabel(Math.trunc(Number(val))) : '';}}}, y:{ reverse: true, suggestedMin: min, suggestedMax: max, ticks:{ stepSize: 1 } }}};
    }

    function TribeInfo(details: TribeOverview['details'])
    {
        const all = details['conquers']['gains'] + details['conquers']['losses'] - details['conquers']['internals'];
        const conquersendpoint = `/${world}/tribe?id=${props.id}&view=conquers`
        const conquers = [
            link(conquersendpoint, all), '(',
            link(`${conquersendpoint}&show=gains`, `+${details['conquers']['gains']}`), ',',
            link(`${conquersendpoint}&show=losses`, `-${details['conquers']['losses']}`), ') Internally: ',
            link(`${conquersendpoint}&show=internals`, details['conquers']['internals'])
        ];
        const members = details['members'] === 0 ? 0 : link(`/${world}/tribe?id=${props.id}&view=members`, details['members']);
        const changes = details['tchanges'] === 0 ? 0 : link(`/${world}/tribe?id=${props.id}&view=changes`, details['tchanges']);
        info.value.push({ 'Rank': details['rankno'] });
        info.value.push({ 'Name': details['name'] });
        info.value.push({ 'Points': format(details['points']) });
        info.value.push({ 'Members': members });
        info.value.push({ 'Average Points per Member': details['members'] === 0 ? 'N/A' : format(Math.trunc(details['points']/details['members'])) });
        info.value.push({ 'Villages': format(details['villages']) });
        info.value.push({ 'Average Points per Village': details['villages'] === 0 ? 'N/A' : format(Math.trunc(details['points']/details['villages'])) });
        info.value.push({ 'Member Changes': changes });
        info.value.push({ 'Conquers': conquers });
        info.value.push({ 'OBP': format(details['offbash']) });
        info.value.push({ 'DBP': format(details['defbash']) });
        info.value.push({ 'TBP': format(details['totalbash']) });
        if(details['vp'] !== null)
            info.value.push({ 'Victory Points': format(details['vp']) });
    }

    function PlayerInfo(details: PlayerOverview['details'])
    {
        const all = details['conquers']['gains'] + details['conquers']['losses'];
        const conquersendpoint = `/${world}/player?id=${props.id}&view=conquers`
        const conquers = [
            link(conquersendpoint, all), '(',
            link(`${conquersendpoint}&show=gains`, `+${details['conquers']['gains']}`), ',',
            link(`${conquersendpoint}&show=losses`, `-${details['conquers']['losses']}`), ')'
        ];
        const tribe = details['tid'] === 0 ? details['tname'] : link(`/${world}/tribe?id=${details['tid']}`, details['tname']);
        const villages = details['villages'] === 0 ? 0 : link(`/${world}/player?id=${props.id}&view=villages`, details['villages']);
        const changes = details['tchanges'] === 0 ? 0 : link(`/${world}/player?id=${props.id}&view=changes`, details['tchanges']);
        info.value.push({ 'Rank': details['rankno'] });
        info.value.push({ 'Name': details['name'] });
        info.value.push({ 'Tribe': tribe });
        info.value.push({ 'Points': format(details['points']) });
        info.value.push({ 'Villages': villages });
        info.value.push({ 'Average Points per Village': details['villages'] === 0 ? 'N/A' : format(Math.trunc(details['points']/details['villages'])) });
        info.value.push({ 'Tribe Changes': changes });
        info.value.push({ 'Conquers': conquers });
        info.value.push({ 'OBP': format(details['offbash']) });
        info.value.push({ 'DBP': format(details['defbash']) });
        info.value.push({ 'TBP': format(details['totalbash']) });
        info.value.push({ 'Victory Points': format(details['vp']) });
    }

    function VillageInfo(details: VillageOverview['details'])
    {
        const conquers = details['conquers'] === 0 ? '0' : link(`/${world}/village?id=${props.id}&view=conquers`, format(details['conquers']));
        info.value.push({ 'ID': details['id'] });
        info.value.push({ 'Name': details['name']});
        info.value.push({ 'Coordinates': `(${details['x']}|${details['y']})` });
        info.value.push({ 'Owner': link(`/${world}/player?id=${details['pid']}`, details['owner']) });
        info.value.push({ 'Points': format(details['points']) });
        info.value.push({ 'Conquers': conquers });
        info.value.push({ 'Province': details['provname'] });
    }
});

</script>

<template>
<div class="text-center" style="padding-top: 1rem">
    <h1>{{ props.name }}'s Overview</h1>
</div>
<div  v-if="loading" class="text-center mt-2">
    <a>
        <i class="fa fa-spinner fa-pulse fa-5x fa-fw"></i>
        <span class="sr-only">Loading...</span>
    </a>
</div>
<div v-else class="mt-2">
    <div class="d-flex flex-row">
        <div class="container col">
            <div class="center-content">
                <info-table :info="info"></info-table>
            </div>
        </div>
        <div class="container col">
            <ScatterChart :data="graphsData.points" :options="options.points" style="height: 320px"/>
            <ScatterChart v-if="props.endpoint!='village'" :data="graphsData.rank" :options="options.rank" style="height: 320px"/>
        </div>
    </div>

    <div class="text-center">Differnce in bash points in last 3 days</div>
    <ScatterChart :data="graphsData.bash" :options="options.bash"/>
    <div class="mt-2 mb-2">
        <BarChart :data="graphsData.villages" :options="options.villages"/>
    </div>
</div>
</template>