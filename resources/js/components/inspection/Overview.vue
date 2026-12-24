<script setup lang="ts">
import { computed, ref, onMounted } from 'vue';
import EntityTitle from '../layout/EntityTitle.vue';
import LoadingSpinner from '../layout/LoadingSpinner.vue';
import InfoTable from '../tables/templates/InfoTable.vue';
import BashGraph from '../graphs/BashGraph.vue';
import PointsGraph from '../graphs/PointsGraph.vue';
import RankGraph from '../graphs/RankGraph.vue';
import VillagesGraph from '../graphs/VillagesGraph.vue';
import { time, type Point } from '../../charts';
import { failed, GET } from '@/lib/api';
import { link, named } from '@/lib/cells';
import { format } from '@/lib/format';
import { use_world } from '@/lib/query';
import type { Endpoint, GraphsData, PlayerOverview, TribeOverview, VillageOverview } from '@/types/api';
import type { Row } from '@/types/table';

const props = defineProps<{
    endpoint: Endpoint;
    name?: string;//Undefined while it's loading
    id?: number | string;
}>();

/** What is loading, with texts like the ones that load */
const samples: Record<Endpoint, Row> = {
    'tribe': {
        'Rank': '10', 'Name': 'Tribe name', 'Points': '1,000,000', 'Members': '10', 'Average Points per Member': '10,000',
        'Villages': '100', 'Average Points per Village': '1,000', 'Member Changes': '10', 'Conquers': '100(+100,-100) Internally: 10',
        'OBP': '1,000,000', 'DBP': '1,000,000', 'TBP': '1,000,000', 'Victory Points': '100'
    },
    'player': {
        'Rank': '10', 'Name': 'Player name', 'Tribe': 'Tribe name', 'Points': '100,000', 'Villages': '10', 'Average Points per Village': '1,000',
        'Tribe Changes': '1', 'Conquers': '10(+10,-10)', 'OBP': '100,000', 'DBP': '100,000', 'TBP': '100,000', 'Victory Points': '10'
    },
    'village': {
        'ID': '1000', 'Name': 'Barbarian village', 'Coordinates': '(500|500)', 'Owner': 'Player name', 'Points': '1,000', 'Conquers': '1', 'Province': 'Province name'
    }
};
const info = ref<Row[]>([]);
const loading = ref(true);
const shown = computed(() => loading.value ? [{ ...samples[props.endpoint], ...(props.name && { 'Name': props.name }) }] : info.value);
const graphs = ref<Record<'points' | 'rank' | 'offensive' | 'defensive' | 'total' | 'villages', Point[]>>({ 'points': [], 'rank': [], 'offensive': [], 'defensive': [], 'total': [], 'villages': [] });

const world = use_world();

onMounted(() => {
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
            graphs.value.points = series(resp.graphs_data, (obj) => obj['points']);
        });

    /** Takes a value of each record */
    function series<T extends { timestamp: string }>(records: T[], value: (record: T) => number): Point[]
    {
        return records.map((record) => ({ 'x': time(record['timestamp']), 'y': value(record) }));
    }

    function UpdateGraphs({ general, villages }: GraphsData)
    {
        const first = general[0];
        graphs.value = {
            'points': series(general, (obj) => obj['points']),
            'rank': series(general, (obj) => obj['rankno']),
            'offensive': series(general, (obj) => obj['offbash'] - first!['offbash']),
            'defensive': series(general, (obj) => obj['defbash'] - first!['defbash']),
            'total': series(general, (obj) => obj['totalbash'] - first!['totalbash']),
            'villages': series(villages, (obj) => obj['villages'])
        };
    }

    function TribeInfo(details: TribeOverview['details'])
    {
        const all = details['conquers']['gains'] + details['conquers']['losses'] - details['conquers']['internals'];
        const conquersendpoint = `/${world}/tribe?id=${props.id}&view=conquers`
        const conquers = [
            link(conquersendpoint, format(all)), '(',
            link(`${conquersendpoint}&show=gains`, `+${format(details['conquers']['gains'])}`), ',',
            link(`${conquersendpoint}&show=losses`, `-${format(details['conquers']['losses'])}`), ') Internally: ',
            link(`${conquersendpoint}&show=internals`, format(details['conquers']['internals']))
        ];
        const members = details['members'] === 0 ? 0 : link(`/${world}/tribe?id=${props.id}&view=members`, format(details['members']));
        const changes = details['tchanges'] === 0 ? 0 : link(`/${world}/tribe?id=${props.id}&view=changes`, format(details['tchanges']));
        info.value.push({ 'Rank': format(details['rankno']) });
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
            link(conquersendpoint, format(all)), '(',
            link(`${conquersendpoint}&show=gains`, `+${format(details['conquers']['gains'])}`), ',',
            link(`${conquersendpoint}&show=losses`, `-${format(details['conquers']['losses'])}`), ')'
        ];
        const tribe = details['tid'] === 0 ? details['tname'] : named(`/${world}/tribe?id=${details['tid']}`, details['tname']);
        const villages = details['villages'] === 0 ? 0 : link(`/${world}/player?id=${props.id}&view=villages`, format(details['villages']));
        const changes = details['tchanges'] === 0 ? 0 : link(`/${world}/player?id=${props.id}&view=changes`, format(details['tchanges']));
        info.value.push({ 'Rank': format(details['rankno']) });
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
        info.value.push({ 'Owner': details['pid'] === 0 ? details['owner'] : named(`/${world}/player?id=${details['pid']}`, details['owner']) });
        info.value.push({ 'Points': format(details['points']) });
        info.value.push({ 'Conquers': conquers });
        info.value.push({ 'Province': details['provname'] });
    }
});

</script>

<template>
<entity-title :name="props.name" page="Overview"></entity-title>
<loading-spinner v-if="loading && failed"></loading-spinner>
<template v-else>
    <div class="overview">
        <info-table :info="shown" :loading="loading"></info-table>
        <div class="graphs">
            <points-graph data-graph="points" :points="graphs.points" :loading="loading"></points-graph>
            <rank-graph v-if="props.endpoint!='village'" data-graph="rank" :ranks="graphs.rank" :loading="loading"></rank-graph>
        </div>
    </div>

    <div v-if="props.endpoint!='village'" class="overview">
        <villages-graph data-graph="villages" :villages="graphs.villages" :loading="loading"></villages-graph>
        <bash-graph data-graph="bash" :offensive="graphs.offensive" :defensive="graphs.defensive" :total="graphs.total" :loading="loading"></bash-graph>
    </div>
</template>
</template>
