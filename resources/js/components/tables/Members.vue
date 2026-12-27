<script setup lang="ts">
import { ref } from 'vue';
import EntityTitle from '../layout/EntityTitle.vue';
import InteractiveTable from './templates/InteractiveTable.vue';
import { GET } from '@/lib/api';
import { compared, comparedRank, named } from '@/lib/cells';
import { format } from '@/lib/format';
import { use_world } from '@/lib/query';
import { update_url } from '@/router';
import type { Compared, MemberRow } from '@/types/api';
import type { TableState } from '@/types/table';

const props = defineProps<{
    id?: number | string;
    name?: string;//Undefined while it's loading
}>();

//Constant(s)
const headers = ref(['#', 'Name', 'Points', 'Villages', 'OBP', 'DBP', 'TBP', 'Rank', 'Victory Points']);

const world = use_world();

function Update(obj: TableState)
{
    const reqobj = { 'id': props.id, 'view': 'members', 'page': obj['page'], 'items': obj['items'], 'filter': obj['filter'] };
    GET<Compared<MemberRow>>(`/api/${world}/tribe`, reqobj, (resp) => {
        obj['loading'] = false;
        update_url(reqobj);

        obj['total'] = Math.ceil(resp['total']/obj['items']);
        const rows = resp['data'];
        
        const offset = (obj['page'] - 1) * obj['items'] + 1;
        rows.forEach((row, index) => {
            const old = resp.details.find((item) => item.id === row.id);

            obj['rows'].push({
                'num': format(offset+index),
                'name': named(`/${world}/player?id=${row['id']}`, row['name']),
                'points': compared(format(row['points']), old?.oldpoints, row['points']),
                'villages': compared(format(row['villages']), old?.oldvillages, row['villages']),
                'offbash': compared(format(row['offbash']), old?.oldoffbash, row['offbash']), 'defbash': compared(format(row['defbash']), old?.olddefbash, row['defbash']), 'totalbash': compared(format(row['totalbash']), old?.oldtotalbash, row['totalbash']),
                'rankno': comparedRank(format(row['rankno']), old?.oldrank, row['rankno']),
                'vp': compared(format(row['vp']), old?.oldvp, row['vp'])
            });
        });
    });
}
</script>

<template>
<entity-title :name="props.name" page="Members"></entity-title>
<interactive-table
    :headers="headers"
    :searchBarHint="'Search Member'"
    :hasDetails="true"
    @update="Update">
</interactive-table>
</template>
