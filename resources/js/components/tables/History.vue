<script setup lang="ts">
import { ref } from 'vue';
import InteractiveTable from './templates/InteractiveTable.vue';
import { GET } from '@/lib/api';
import { format } from '@/lib/format';
import { build_url_params, extract_world } from '@/lib/query';
import type { Endpoint, Paged, PlayerHistoryRow, TribeHistoryRow, VillageHistoryRow } from '@/types/api';
import type { TableState } from '@/types/table';

const props = defineProps<{
    endpoint: Endpoint;
    id?: number | string;
    name: string;
}>();

//Constant(s)
const headers = ref({
    'tribe': ['#', 'Points', 'Members', 'Villages', 'OBP', 'DBP', 'TBP', 'Rank', 'Victory Points', 'Timestamp'],
    'player': ['#', 'Tribe', 'Points', 'Villages', 'OBP', 'DBP', 'TBP', 'Rank', 'Victory Points', 'Timestamp'],
    'village': ['#', 'Name', 'Owner', 'Points', 'Timestamp']
});

function Update(obj: TableState)
{
    const world = extract_world(document.location.href);
    const reqobj = { 'id': props.id, 'view': 'history', 'page': obj['page'], 'items': obj['items'] };
    const url = `/api/${world}/${props.endpoint}`;
    if(props.endpoint === 'tribe')
        GET<Paged<TribeHistoryRow>>(url, reqobj, (resp) => { Loaded(resp, UpdateTribe); });
    else if(props.endpoint === 'player')
        GET<Paged<PlayerHistoryRow>>(url, reqobj, (resp) => { Loaded(resp, UpdatePlayer); });
    else
        GET<Paged<VillageHistoryRow>>(url, reqobj, (resp) => { Loaded(resp, UpdateVillage); });

    function Loaded<T>(resp: Paged<T>, update: (row: T, nextrow: T | undefined, num: number) => void)
    {
        obj['loading'] = false;
        build_url_params(reqobj);

        obj['total'] = Math.ceil(resp['total']/obj['items']);
        const rows = resp['data'];
        const offset = (obj['page'] - 1) * obj['items'] + 1;
        //The API returns one extra (older) row, which is only used for calculating the differences
        rows.slice(0, obj['items']).forEach((row, i) => {
            const nextrow = rows[i+1];//Undefined for the oldest record, which has nothing to compare with
            update(row, nextrow, offset+i);
        });
    }

    function UpdateTribe(row: TribeHistoryRow, nextrow: TribeHistoryRow | undefined, num: number)
    {
        const pointstr = `<a>${format(row['points'])}</a>${change(row, nextrow, 'points')}`;
        const memberstr = `<a>${format(row['members'])}</a>${change(row, nextrow, 'members')}`;
        const villstr = `<a>${format(row['villages'])}</a>${change(row, nextrow, 'villages')}`;
        const offbashstr = `<a>${format(row['offbash'])}</a>${change(row, nextrow, 'offbash')}`;
        const defbashstr = `<a>${format(row['defbash'])}</a>${change(row, nextrow, 'defbash')}`;
        const totalbashstr = `<a>${format(row['totalbash'])}</a>${change(row, nextrow, 'totalbash')}`;
        const vpstr = `<a>${format(row['vp'])}</a>${change(row, nextrow, 'vp')}`;

        obj['rows'].push({
            'num': num,
            'points': pointstr,
            'members': memberstr,
            'villages': villstr,
            'offbash': offbashstr,
            'defbash': defbashstr,
            'totalbash': totalbashstr,
            'rankno': format(row['rankno']),
            'vp': vpstr,
            'timestamp': row.timestamp
        });
    }

    function UpdatePlayer(row: PlayerHistoryRow, nextrow: PlayerHistoryRow | undefined, num: number)
    {
        const pointstr = `<a>${format(row['points'])}</a>${change(row, nextrow, 'points')}`;
        const villstr = `<a>${format(row['villages'])}</a>${change(row, nextrow, 'villages')}`;
        const offbashstr = `<a>${format(row['offbash'])}</a>${change(row, nextrow, 'offbash')}`;
        const defbashstr = `<a>${format(row['defbash'])}</a>${change(row, nextrow, 'defbash')}`;
        const totalbashstr = `<a>${format(row['totalbash'])}</a>${change(row, nextrow, 'totalbash')}`;
        const vpstr = `<a>${format(row['vp'])}</a>${change(row, nextrow, 'vp')}`;
        const tribestr = row['tid'] === 0 ? row['new tribe'] : `<a href="/${world}/tribe?id=${row['tid']}">${row['new tribe']}</a>`;

        obj['rows'].push({
            'num': num,
            'tribe': tribestr,
            'points': pointstr,
            'villages': villstr,
            'offbash': offbashstr,
            'defbash': defbashstr,
            'totalbash': totalbashstr,
            'rankno': format(row['rankno']),
            'vp': vpstr,
            'timestamp': row.timestamp
        });
    }

    function UpdateVillage(row: VillageHistoryRow, nextrow: VillageHistoryRow | undefined, num: number)
    {
        const pointstr = `<a>${format(row['points'])}</a>${change(row, nextrow, 'points')}`;
        const owner = row['pid'] === 0 ? row['owner'] : `<a href="/${world}/player?id=${row['pid']}">${row['owner']}</a>`;
        
        obj['rows'].push({
            'num': num,
            'name': `${row['name']} (${row['x']}|${row['y']})`,
            'owmer': owner,
            'points': pointstr,
            'timestamp': row.timestamp
        });
    }
}

function change<K extends string>(row: Record<K, number | null>, nextrow: Record<K, number | null> | undefined, key: K)
{
    return nextrow ? pretify((row[key] ?? 0) - (nextrow[key] ?? 0)) : '';
}

function pretify(offset: number)
{
    let style = 'text-warning';
    let symbol = '='
    if(offset > 0)
    {
        style = 'text-success';
        symbol = '+';
    }
    else if(offset < 0)
    {
        style = 'text-danger';
        symbol = '';
    }
    return `<a class="${style}">(${symbol}${format(offset)})</a>`;
}

</script>

<template>
<div class="text-center" style="padding-top: 1rem">
    <h1>{{ props.name }}'s History</h1>
</div>
<interactive-table
    :headers="headers[props.endpoint]"
    :hasSearchbar="false"
    :isHistory="true"
    @update="Update">
</interactive-table>
</template>