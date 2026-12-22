<script setup lang="ts">
import { ref, onMounted } from 'vue';
import StatsComponent from './templates/StatsComponent.vue';
import { GET } from '@/lib/api';
import { link } from '@/lib/cells';
import { format } from '@/lib/format';
import { build_url_params, extract_world } from '@/lib/query';
import type { ChartData } from 'chart.js';
import type { Endpoint, Spec, StatsBySpec, StatsRow } from '@/types/api';
import type { Row } from '@/types/table';

type PieData = ChartData<'pie', number[], string>;

const props = defineProps<{
    endpoint: Endpoint;
    id?: number | string;
    name: string;
}>();

const headers = ref({
    'gvt': ['#', 'Tribe', 'Gains', 'Percentage'],
    'lvt': ['#', 'Tribe', 'Losses', 'Percentage'],
    'gvp': ['#', 'Player', 'Gains', 'Percentage'],
    'lvp': ['#', 'Player', 'Losses', 'Percentage'],
});

const loadingFlags = ref({
    'gvt': true,
    'lvt': true,
    'gvp': true,
    'lvp': true
});

const rows = ref<Record<Spec, Row[]>>({
    'gvt': [],
    'lvt': [],
    'gvp': [],
    'lvp': []
});

const subtitles = ref({
    'gvt': 'Gains from Tribes',
    'lvt': 'Losses from Tribes',
    'gvp': 'Gains from Players',
    'lvp': 'Losses from Players'
});

const graphData = ref<Record<Spec, PieData>>({ 'gvt': emptyPie(), 'lvt': emptyPie(), 'gvp': emptyPie(), 'lvp': emptyPie() });

function emptyPie(): PieData { return { 'labels': [], 'datasets': [{ 'data': [], 'backgroundColor': [] }] }; }

onMounted(() => {
    const world = extract_world(document.location.href);
    const url = `/api/${world}/${props.endpoint}`;
    build_url_params({ 'id': props.id , 'view': 'stats' });
    GET<StatsBySpec>(url, { 'id': props.id, 'view': 'stats', 'spec': 'gvt' }, (resp) => { updateStats(resp, 'gvt'); });
    GET<StatsBySpec>(url, { 'id': props.id, 'view': 'stats', 'spec': 'lvt' }, (resp) => { updateStats(resp, 'lvt'); });
    GET<StatsBySpec>(url, { 'id': props.id, 'view': 'stats', 'spec': 'gvp' }, (resp) => { updateStats(resp, 'gvp'); });
    GET<StatsBySpec>(url, { 'id': props.id, 'view': 'stats', 'spec': 'lvp' }, (resp) => { updateStats(resp, 'lvp'); });
});

function updateStats(resp: StatsBySpec, key: Spec)
{
    loadingFlags.value[key] = false;
    //Constant pie color palette
    const colorpalette = ['rgb(255, 99, 132)', 'rgb(255, 159, 64)', 'rgb(255, 205, 86)', 'rgb(75, 192, 192)', 'rgb(54, 162, 235)', 'rgb(153, 102, 255)', 'rgb(201, 203, 207)'];
    const amount = (row: StatsRow) => (key === 'gvp' || key === 'gvt' ? row.gains : row.losses) ?? 0;
    const page = key === 'gvt' || key === 'lvt' ? 'tribe' : 'player';
    const world = extract_world(document.location.href);

    const tdata = resp[key] ?? [];
    let total = 0;
    tdata.forEach((row) => { total += amount(row); });
    subtitles.value[key] += ` (${total})`;

    const labels: string[] = [];
    const datapoints: number[] = [];
    const colors: (string | undefined)[] = [];
    tdata.forEach((row, index) => {
        const name = row['id'] === 0 ? row['name'] : link(`/${world}/${page}?id=${row['id']}`, row['name']);
        rows.value[key].push({
            'num': index + 1,
            'name': name,
            'prop': amount(row),
            'percentage': format(amount(row) / total * 100) + '%'
        });

        //Fill data to use in pie later
        labels.push(row['name'] ?? '');
        
        datapoints.push(amount(row));
        colors.push(colorpalette[index]);
    });

    graphData.value[key] = { 'labels': labels, 'datasets': [{ 'data': datapoints, 'backgroundColor': colors }] };
}
</script>

<template>
<div class="text-center" style="padding-top: 1rem">
    <h1>{{ props.name }}'s Conquer Stats</h1>
</div>
<stats-component
    :subtitle="subtitles.gvt"
    :headers="headers.gvt"
    :rows="rows.gvt"
    :loading="loadingFlags.gvt"
    :graphData="graphData.gvt">
</stats-component>
<stats-component
    :subtitle="subtitles.lvt"
    :headers="headers.lvt"
    :rows="rows.lvt"
    :loading="loadingFlags.lvt"
    :graphData="graphData.lvt">
</stats-component>
<stats-component
    :subtitle="subtitles.gvp"
    :headers="headers.gvp"
    :rows="rows.gvp"
    :loading="loadingFlags.gvp"
    :graphData="graphData.gvp">
</stats-component>
<stats-component
    :subtitle="subtitles.lvp"
    :headers="headers.lvp"
    :rows="rows.lvp"
    :loading="loadingFlags.lvp"
    :graphData="graphData.lvp">
</stats-component>
</template>