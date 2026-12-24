<script setup lang="ts">
import { ref } from 'vue';
import EntityTitle from '../layout/EntityTitle.vue';
import InteractiveTable from './templates/InteractiveTable.vue';
import { GET } from '@/lib/api';
import { named } from '@/lib/cells';
import { format } from '@/lib/format';
import { use_world } from '@/lib/query';
import { update_url } from '@/router';
import type { VillageRow, Paged } from '@/types/api';
import type { TableState } from '@/types/table';

const props = defineProps<{
    id?: number | string;
    name?: string;//Undefined while it's loading
}>();

//Constant(s)
const headers = ref(['#', 'ID', 'Name', 'Points', 'Province']);

const world = use_world();

function Update(obj: TableState)
{
    const reqobj = { 'id': props.id, 'view': 'villages', 'page': obj['page'], 'items': obj['items'], 'filter': obj['filter'] };
    GET<Paged<VillageRow>>(`/api/${world}/player`, reqobj, (resp) => {
        obj['loading'] = false;
        update_url(reqobj);

        obj['total'] = Math.ceil(resp['total']/obj['items']);
        const rows = resp['data'];
        const offset = (obj['page'] - 1) * obj['items'] + 1;
        rows.forEach((row, index) => {
            const name = named(`/${world}/village?id=${row['id']}`, `${row['name']} (${row['x']}|${row['y']})`)
            obj['rows'].push({
                'num': format(offset + index),
                'id': row['id'],
                'name': name,
                'points': format(row['points']),
                'province': row['provname']
            })
        });
    });
}

</script>

<template>
<entity-title :name="props.name" page="Villages"></entity-title>
<interactive-table
    :headers="headers"
    :searchBarHint="'Search village'"
    @update="Update">
</interactive-table>
</template>
