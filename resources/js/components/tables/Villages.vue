<script setup lang="ts">
import { ref } from 'vue';
import InteractiveTable from './templates/InteractiveTable.vue';
import { GET } from '@/lib/api';
import { link } from '@/lib/cells';
import { use_world } from '@/lib/query';
import { update_url } from '@/router';
import type { VillageRow, Paged } from '@/types/api';
import type { TableState } from '@/types/table';

const props = defineProps<{
    id?: number | string;
    name: string;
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
            const name = link(`/${world}/village?id=${row['id']}`, `${row['name']} (${row['x']}|${row['y']})`)
            obj['rows'].push({
                '#': offset + index,
                'id': row['id'],
                'name': name,
                'points': row['points'],
                'province': row['provname']
            })
        });
    });
}

</script>

<template>
<div class="text-center" style="padding-top: 1rem">
    <h1>{{ props.name }}'s Villages</h1>
</div>
<interactive-table
    :headers="headers"
    :searchBarHint="'Search village'"
    @update="Update">
</interactive-table>
</template>