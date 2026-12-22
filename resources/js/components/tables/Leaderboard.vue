<script setup lang="ts">
import { ref } from 'vue';
import InteractiveTable from './templates/InteractiveTable.vue';
import { GET } from '@/lib/api';
import { compared, comparedRank, link } from '@/lib/cells';
import { format } from '@/lib/format';
import { build_url_params, extract_world } from '@/lib/query';
import type { Compared, ConquerRow, Leaderboards, Paged, PlayerRow, PlayerYesterday, TribeRow, TribeYesterday } from '@/types/api';
import type { TableState } from '@/types/table';

const props = defineProps<{
    endpoint: Leaderboards;
    title: string;
    placeholder: string;
}>();

//Constant(s)
const headers = ref({
    'tribes': ['#', 'Name', 'Tag', 'Points', 'Members', 'Villages', 'OBP', 'DBP', 'TBP', 'Victory Points'],
    'players': ['#', 'Name', 'Tribe', 'Points', 'Villages', 'OBP', 'DBP', 'TBP', 'Victory Points'],
    'villages': ['#', 'Name', 'Points', 'Old Owner', 'New Owner', 'Old Tribe', 'New Tribe', 'Timestamp']
});

function Update(obj: TableState)
{
    const world = extract_world(document.location.href);
    const reqobj = {'page': obj['page'], 'items': obj['items'], 'filter': obj['filter'] };
    const url = `/api/${world}/${props.endpoint}`;
    if(props.endpoint === 'tribes')
        GET<Compared<TribeRow, TribeYesterday>>(url, reqobj, (resp) => {
            Loaded(resp.total);
            resp.data.forEach((row) => UpdateTribes(row, resp.details.find((item) => item.id === row.id)));
        });
    else if(props.endpoint === 'players')
        GET<Compared<PlayerRow, PlayerYesterday>>(url, reqobj, (resp) => {
            Loaded(resp.total);
            resp.data.forEach((row) => UpdatePlayers(row, resp.details.find((item) => item.id === row.id)));
        });
    else
        GET<Paged<ConquerRow>>(url, reqobj, (resp) => {
            Loaded(resp.total);
            const offset = (obj['page'] - 1) * obj['items']+1;
            resp.data.forEach((row, index) => UpdateVillages(row, offset+index));
        });

    function Loaded(total: number)
    {
        obj['loading'] = false;
        build_url_params(reqobj);
        obj['total'] = Math.ceil(total/obj['items']);
    }

    function UpdateVillages(row: ConquerRow, num: number)
    {
        const oldowner = row['prevpid'] === 0 ? row['old owner'] : link(`/${world}/player?id=${row['prevpid']}`, row['old owner']);
        const oldtribe = row['prevtid'] === 0 ? row['old tribe'] : link(`/${world}/tribe?id=${row['prevtid']}`, row['old tribe']);
        const newtribe = row['nexttid'] === 0 ? row['new tribe'] : link(`/${world}/tribe?id=${row['nexttid']}`, row['new tribe']);
        obj['rows'].push({
            'num': format(num),
            'name': link(`/${world}/village?id=${row['vid']}`, `${row['name']} (${row['x']}|${row['y']})`),
            'points': format(row['points']),
            'oldowner': oldowner, 'newowner': link(`/${world}/player?id=${row['nextpid']}`, row['new owner']),
            'oldtribe': oldtribe, 'newtribe': newtribe,
            'timestamp': row['timestamp']
        });
    }

    function UpdatePlayers(row: PlayerRow, old?: PlayerYesterday)
    {
        const villstr = row['villages'] === 0 ? '0' : link(`/${world}/player?id=${row['id']}&view=villages`, format(row['villages']));
        const tribestr = row['tid'] === 0 ? row['tname'] : link(`/${world}/tribe?id=${row['tid']}`, row['tname']);

        obj['rows'].push({
            'num': comparedRank(format(row['rankno']), old?.oldrank, row['rankno']),
            'name': link(`/${world}/player?id=${row['id']}`, row['name']),
            'tribe': tribestr,
            'points': compared(format(row['points']), old?.oldpoints, row['points']),
            'villages': compared(villstr, old?.oldvillages, row['villages']),
            'offbash': compared(format(row['offbash']), old?.oldoffbash, row['offbash']), 'defbash': compared(format(row['defbash']), old?.olddefbash, row['defbash']), 'totalbash': compared(format(row['totalbash']), old?.oldtotalbash, row['totalbash']),
            'vp': compared(format(row['vp']), old?.oldvp, row['vp'])
        });        
    }

    function UpdateTribes(row: TribeRow, old?: TribeYesterday)
    {
        const memberstr = row['members'] === 0 ? '0' : link(`/${world}/tribe?id=${row['id']}&view=members`, row['members']);
        
        obj['rows'].push({
            'num': comparedRank(format(row['rankno']), old?.oldrank, row['rankno']),
            'name': link(`/${world}/tribe?id=${row['id']}`, row['name']), 'tag': row['tag'],
            'points': compared(format(row['points']), old?.oldpoints, row['points']),
            'members': compared(memberstr, old?.oldmembers, row['members']),
            'villages': compared(format(row['villages']), old?.oldvillages, row['villages']),
            'offbash': compared(format(row['offbash']), old?.oldoffbash, row['offbash']), 'defbash': compared(format(row['defbash']), old?.olddefbash, row['defbash']), 'totalbash': compared(format(row['totalbash']), old?.oldtotalbash, row['totalbash']),
            'vp': compared(format(row['vp']), old?.oldvp, row['vp'])
        });
    }
}

</script>

<template>

<div class="text-center mt-2">
    <h1>{{ props.title }}</h1>
</div>

<interactive-table
    :headers="headers[props.endpoint]"
    :searchBarHint="props.placeholder"
    :hasDetails="props.endpoint!='villages'"
    @update="Update">
</interactive-table>

</template>