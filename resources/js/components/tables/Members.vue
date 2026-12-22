<script setup lang="ts">
import { ref } from 'vue';
import InteractiveTable from './templates/InteractiveTable.vue';
import { GET } from '@/lib/api';
import { compared, comparedRank, link } from '@/lib/cells';
import { format } from '@/lib/format';
import { build_url_params, extract_world } from '@/lib/query';
import type { Compared, MemberRow } from '@/types/api';
import type { TableState } from '@/types/table';

const props = defineProps<{
    id?: number | string;
    name: string;
}>();

//Constant(s)
const headers = ref(['#', 'Name', 'Points', 'Villages', 'OBP', 'DBP', 'TBP', 'Rank', 'Victory Points']);

function Update(obj: TableState)
{
    const url = document.location.href;
    const world = extract_world(url);

    const reqobj = { 'id': props.id, 'view': 'members', 'page': obj['page'], 'items': obj['items'], 'filter': obj['filter'] };
    GET<Compared<MemberRow>>(`/api/${world}/tribe`, reqobj, (resp) => {
        obj['loading'] = false;
        build_url_params(reqobj);

        obj['total'] = Math.ceil(resp['total']/obj['items']);
        const rows = resp['data'];
        
        const offset = (obj['page'] - 1) * obj['items'] + 1;
        rows.forEach((row, index) => {
            const old = resp.details.find((item) => item.id === row.id);

            obj['rows'].push({
                'num': format(offset+index),
                'name': link(`/${world}/player?id=${row['id']}`, row['name']),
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
<div class="text-center" style="padding-top: 1rem">
    <h1>{{ props.name }}'s Members</h1>
</div>
<interactive-table
    :headers="headers"
    :searchBarHint="'Search Member'"
    :hasDetails="true"
    @update="Update">
</interactive-table>
</template>