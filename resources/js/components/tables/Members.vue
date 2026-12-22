<script setup lang="ts">
import { ref } from 'vue';
import InteractiveTable from './templates/InteractiveTable.vue';
import { GET } from '@/lib/api';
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
    const nochange = ' <a class="text-warning no-u"><span></span></a>';
    const increase = ' <a class="text-success no-u">&uarr;</a>';
    const decrease = ' <a class="text-danger no-u">&darr;</a>';
    //A row without a value from yesterday has nothing to be compared against
    const getChangeIndicator = (old: number | null | undefined, current: number | null, onIncrease: string, onDecrease: string) => old == null || current === null || old === current ? nochange : (old < current ? onIncrease : onDecrease);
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
                'num': format(offset+index),
                'name': `<a href="/${world}/player?id=${row['id']}">${row['name']}</a>`,
                'points': format(row['points']) + extra['points'],
                'villages': format(row['villages']) + extra['villages'],
                'offbash': format(row['offbash']) + extra['offbash'], 'defbash': format(row['defbash']) + extra['defbash'], 'totalbash': format(row['totalbash']) + extra['totalbash'],
                'rankno': format(row['rankno']) + extra['rankno'],
                'vp': format(row['vp']) + extra['vp']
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