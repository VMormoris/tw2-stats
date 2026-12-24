<script setup lang="ts">
import { ref } from 'vue';
import EntityTitle from '../layout/EntityTitle.vue';
import InteractiveTable from './templates/InteractiveTable.vue';
import { GET } from '@/lib/api';
import { named } from '@/lib/cells';
import { format } from '@/lib/format';
import { use_world } from '@/lib/query';
import { update_url } from '@/router';
import type { TribeChangeRow, Paged } from '@/types/api';
import type { TableState } from '@/types/table';

const props = defineProps<{
    id?: number | string;
    name?: string;//Undefined while it's loading
}>();

//Constant(s)
const headers = ref(['#', 'Old Tribe', 'New Tribe', 'Points', 'Villages', 'OBP', 'DBP', 'TBP', 'Rank', 'Victory Points', 'Timestamp']);

const world = use_world();

function Update(obj: TableState)
{
    const reqobj = { 'id': props.id, 'view': 'changes', 'page': obj['page'], 'items': obj['items'] };
    GET<Paged<TribeChangeRow>>(`/api/${world}/player`, reqobj, (resp) => {
        obj['loading'] = false;
        update_url(reqobj);

        obj['total'] = Math.ceil(resp['total']/obj['items']);
        const rows = resp['data'];

        const offset = (obj['page'] - 1) * obj['items'] + 1;
        rows.forEach((row, index) => {
            const oldtribe = row['prevtid'] === 0 ? row['old tribe'] : named(`/${world}/tribe?id=${row['prevtid']}`, row['old tribe']);
            const newtribe = row['nexttid'] === 0 ? row['new tribe'] : named(`/${world}/tribe?id=${row['nexttid']}`, row['new tribe']);

            obj['rows'].push({
                'num': format(offset + index),
                'old tribe': oldtribe,
                'new tribe': newtribe,
                'points': format(row['points']),
                'villages': format(row['villages']),
                'offbash': format(row['offbash']),
                'defbash': format(row['defbash']),
                'totalbash': format(row['totalbash']),
                'rankno': format(row['rankno']),
                'vp': format(row['vp']),
                'timestamp': row['timestamp']
            });
        });
    });
}

</script>

<template>
<entity-title :name="props.name" page="Tribe Changes"></entity-title>
<interactive-table
    :headers="headers"
    :hasSearchbar="false"
    @update="Update">
</interactive-table>
</template>
