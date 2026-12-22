<script setup lang="ts">
import { ref } from 'vue';
import InteractiveTable from './templates/InteractiveTable.vue';
import { GET } from '@/lib/api';
import { link } from '@/lib/cells';
import { format } from '@/lib/format';
import { use_world } from '@/lib/query';
import { update_url } from '@/router';
import type { ConquerRow, ConquersByShow, Endpoint, Paged } from '@/types/api';
import type { Piece, TableState } from '@/types/table';

const props = defineProps<{
    endpoint: Endpoint;
    id?: number | string;
    name: string;
}>();

const headers = ref(['#', 'Name', 'Points', 'Old Owner', 'New Owner', 'Old Tribe', 'New Tribe', 'Timestamp']);

const world = use_world();

function Update(obj: TableState)
{
    const reqobj = {'id': props.id, 'view': 'conquers', 'page': obj['page'], 'items': obj['items'], 'show': obj['show'], 'filter': obj['filter'] };
    GET<ConquersByShow | Paged<ConquerRow>>(`/api/${world}/${props.endpoint}`, reqobj, (resp) => {
        obj['loading'] = false;
        update_url(reqobj);

        //Only the conquers of a village come without their kind
        const conquers = props.endpoint === 'village' ? resp as Paged<ConquerRow> : (resp as ConquersByShow)[obj['show']];
        if(!conquers)
            return;

        obj['total'] = Math.ceil(conquers.total/obj['items']);
        const rows = conquers.data;
        const offset = (obj['page'] - 1) * obj['items']+1;
        const own: Piece = { 'text': props.name, 'bold': true };
        rows.forEach((row, index) => {
            const oldowner = row['prevpid'] === 0 ? row['old owner'] : (row['prevpid'] === props.id && props.endpoint === 'player' ? own : link(`/${world}/player?id=${row['prevpid']}`, row['old owner']));
            const newowner = row['nextpid'] === props.id && props.endpoint === 'player' ? own : link(`/${world}/player?id=${row['nextpid']}`, row['new owner']);
            const oldtribe = row['prevtid'] === 0 ? row['old tribe'] : (row['prevtid'] === props.id && props.endpoint === 'tribe' ? own : link(`/${world}/tribe?id=${row['prevtid']}`, row['old tribe']));
            const newtribe = row['nexttid'] === 0 ? row['new tribe'] : (row['nexttid'] === props.id && props.endpoint === 'tribe' ? own : link(`/${world}/tribe?id=${row['nexttid']}`, row['new tribe']));
            const name = link(`/${world}/village?id=${row['vid']}`, `${row['name']} (${row['x']}|${row['y']})`);

            obj['rows'].push({
                'num': format(offset+index),
                'name': name,
                'points': format(row['points']),
                'oldowner': oldowner, 'newowner': newowner,
                'oldtribe': oldtribe, 'newtribe': newtribe,
                'timestamp': row['timestamp']
            });
        });
    });
}

</script>

<template>
<div class="text-center" style="padding-top: 1rem">
    <h1>{{ props.name }}'s Conquers</h1>
</div>
<interactive-table
    :headers="headers"
    :searchBarHint="'Search Village, Player or Tribe'"
    :hasShow="props.endpoint != 'village'"
    :hasInternals="props.endpoint === 'tribe'"
    @update="Update">
</interactive-table>
</template>
