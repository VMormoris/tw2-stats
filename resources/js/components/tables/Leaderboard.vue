<script setup lang="ts">
import { ref } from 'vue';
import InteractiveTable from './templates/InteractiveTable.vue';
import { GET } from '@/lib/api';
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
    const nochange = ' <a class="text-warning no-u"><span></span></a>';
    const increase = ' <a class="text-success no-u">&uarr;</a>';
    const decrease = ' <a class="text-danger no-u">&darr;</a>';
    //A row without a value from yesterday has nothing to be compared against
    const getChangeIndicator = (old: number | null | undefined, current: number | null, onIncrease: string, onDecrease: string) => old == null || current === null || old === current ? nochange : (old < current ? onIncrease : onDecrease);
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
        const oldowner = row['prevpid'] === 0 ? row['old owner'] : `<a href="/${world}/player?id=${row['prevpid']}">${row['old owner']}</a>`;
        const oldtribe = row['prevtid'] === 0 ? row['old tribe'] : `<a href="/${world}/tribe?id=${row['prevtid']}">${row['old tribe']}</a>`;
        const newtribe = row['nexttid'] === 0 ? row['new tribe'] : `<a href="/${world}/tribe?id=${row['nexttid']}">${row['new tribe']}</a>`;
        obj['rows'].push({
            'num': format(num),
            'name': `<a href="/${world}/village?id=${row['vid']}">${row['name']} (${row['x']}|${row['y']})</a>`,
            'points': format(row['points']),
            'oldowner': oldowner, 'newowner': `<a href="/${world}/player?id=${row['nextpid']}">${row['new owner']}</a>`,
            'oldtribe': oldtribe, 'newtribe': newtribe,
            'timestamp': row['timestamp']
        });
    }

    function UpdatePlayers(row: PlayerRow, old?: PlayerYesterday)
    {
        const villstr = row['villages'] === 0 ? row['villages'] : `<a href="/${world}/player?id=${row['id']}&view=villages">${format(row['villages'])}</a>`;
        const tribestr = row['tid'] === 0 ? row['tname'] : `<a href="/${world}/tribe?id=${row['tid']}">${row['tname']}</a>`;
        const extra = {
            'rankno': getChangeIndicator(old?.oldrank, row['rankno'], decrease, increase),
            'points': getChangeIndicator(old?.oldpoints, row['points'], increase, decrease),
            'villages': getChangeIndicator(old?.oldvillages, row['villages'], increase, decrease),
            'offbash': getChangeIndicator(old?.oldoffbash, row['offbash'], increase, decrease),
            'defbash': getChangeIndicator(old?.olddefbash, row['defbash'], increase, decrease),
            'totalbash': getChangeIndicator(old?.oldtotalbash, row['totalbash'], increase, decrease),
            'vp': getChangeIndicator(old?.oldvp, row['vp'], increase, decrease),
        };

        obj['rows'].push({
            'num': format(row['rankno']) + extra['rankno'],
            'name': `<a href="/${world}/player?id=${row['id']}">${row['name']}</a>`,
            'tribe': tribestr,
            'points': format(row['points']) + extra['points'],
            'villages': villstr + extra['villages'],
            'offbash': format(row['offbash']) + extra['offbash'], 'defbash': format(row['defbash']) + extra['defbash'], 'totalbash': format(row['totalbash']) + extra['totalbash'],
            'vp': format(row['vp']) + extra['vp']
        });        
    }

    function UpdateTribes(row: TribeRow, old?: TribeYesterday)
    {
        const memberstr = row['members'] === 0 ? row['members'] : `<a href="/${world}/tribe?id=${row['id']}&view=members">${row['members']}</a>`;
        const extra = {
            'rankno': getChangeIndicator(old?.oldrank, row['rankno'], decrease, increase),
            'points': getChangeIndicator(old?.oldpoints, row['points'], increase, decrease),
            'members': getChangeIndicator(old?.oldmembers, row['members'], increase, decrease),
            'villages': getChangeIndicator(old?.oldvillages, row['villages'], increase, decrease),
            'offbash': getChangeIndicator(old?.oldoffbash, row['offbash'], increase, decrease),
            'defbash': getChangeIndicator(old?.olddefbash, row['defbash'], increase, decrease),
            'totalbash': getChangeIndicator(old?.oldtotalbash, row['totalbash'], increase, decrease),
            'vp': getChangeIndicator(old?.oldvp, row['vp'], increase, decrease),
        };
        
        obj['rows'].push({
            'num': format(row['rankno']) + extra['rankno'],
            'name': `<a href="/${world}/tribe?id=${row['id']}">${row['name']}</a>`, 'tag': row['tag'],
            'points': format(row['points']) + extra['points'],
            'members': memberstr + extra['members'],
            'villages': format(row['villages']) + extra['villages'],
            'offbash': format(row['offbash']) + extra['offbash'], 'defbash': format(row['defbash']) + extra['defbash'], 'totalbash': format(row['totalbash']) + extra['totalbash'],
            'vp': format(row['vp']) + extra['vp']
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