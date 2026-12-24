<script setup lang="ts">
import { ref } from 'vue';
import EntityTitle from '../layout/EntityTitle.vue';
import InteractiveTable from './templates/InteractiveTable.vue';
import { GET } from '@/lib/api';
import { changed, named } from '@/lib/cells';
import { format } from '@/lib/format';
import { use_world } from '@/lib/query';
import { update_url } from '@/router';
import type { Endpoint, Paged, PlayerHistoryRow, TribeHistoryRow, VillageHistoryRow } from '@/types/api';
import type { TableState } from '@/types/table';

const props = defineProps<{
    endpoint: Endpoint;
    id?: number | string;
    name?: string;//Undefined while it's loading
}>();

//Constant(s)
const headers = ref({
    'tribe': ['#', 'Points', 'Members', 'Villages', 'OBP', 'DBP', 'TBP', 'Rank', 'Victory Points', 'Timestamp'],
    'player': ['#', 'Tribe', 'Points', 'Villages', 'OBP', 'DBP', 'TBP', 'Rank', 'Victory Points', 'Timestamp'],
    'village': ['#', 'Name', 'Owner', 'Points', 'Timestamp']
});

const world = use_world();

function Update(obj: TableState)
{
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
        update_url(reqobj);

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

        obj['rows'].push({
            'num': format(num),
            'points': changed(row['points'], nextrow?.['points']),
            'members': changed(row['members'], nextrow?.['members']),
            'villages': changed(row['villages'], nextrow?.['villages']),
            'offbash': changed(row['offbash'], nextrow?.['offbash']),
            'defbash': changed(row['defbash'], nextrow?.['defbash']),
            'totalbash': changed(row['totalbash'], nextrow?.['totalbash']),
            'rankno': format(row['rankno']),
            'vp': changed(row['vp'], nextrow?.['vp']),
            'timestamp': row.timestamp
        });
    }

    function UpdatePlayer(row: PlayerHistoryRow, nextrow: PlayerHistoryRow | undefined, num: number)
    {
        const tribestr = row['tid'] === 0 ? row['new tribe'] : named(`/${world}/tribe?id=${row['tid']}`, row['new tribe']);

        obj['rows'].push({
            'num': format(num),
            'tribe': tribestr,
            'points': changed(row['points'], nextrow?.['points']),
            'villages': changed(row['villages'], nextrow?.['villages']),
            'offbash': changed(row['offbash'], nextrow?.['offbash']),
            'defbash': changed(row['defbash'], nextrow?.['defbash']),
            'totalbash': changed(row['totalbash'], nextrow?.['totalbash']),
            'rankno': format(row['rankno']),
            'vp': changed(row['vp'], nextrow?.['vp']),
            'timestamp': row.timestamp
        });
    }

    function UpdateVillage(row: VillageHistoryRow, nextrow: VillageHistoryRow | undefined, num: number)
    {
        const owner = row['pid'] === 0 ? row['owner'] : named(`/${world}/player?id=${row['pid']}`, row['owner']);
        
        obj['rows'].push({
            'num': format(num),
            'name': `${row['name']} (${row['x']}|${row['y']})`,
            'owmer': owner,
            'points': changed(row['points'], nextrow?.['points']),
            'timestamp': row.timestamp
        });
    }
}

</script>

<template>
<entity-title :name="props.name" page="History"></entity-title>
<interactive-table
    :headers="headers[props.endpoint]"
    :hasSearchbar="false"
    :isHistory="true"
    @update="Update">
</interactive-table>
</template>
