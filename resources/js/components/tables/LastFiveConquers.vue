<script setup lang="ts">
import { ref, onMounted } from 'vue';
import PageLink from '../navigation/PageLink.vue';
import TableComponent from './templates/TableComponent.vue';
import { GET } from '@/lib/api';
import { link } from '@/lib/cells';
import { use_world } from '@/lib/query';
import type { LatestConquers } from '@/types/api';
import type { Row } from '@/types/table';

const world = use_world();
const showall = `/${world}/villages`;
const rows = ref<Row[]>([]);
const headers = ref(['#', 'Name', 'Old Owner', 'New owner', 'Old Tribe', 'New Tribe', 'Timestamp']);
const loading = ref(true);

onMounted(() => {
    GET<LatestConquers>(`/api/${world}`, {'view': 'villages'}, (resp) => {
        loading.value = false;
        resp['top5'].forEach((row, index) => {
            //Setup local variables
            const villname = row['vid'] === 0 ? row['vname'] : link(`/${world}/village?id=${row['vid']}`, row['vname']);
            const oldowner = row['prevpid'] === 0 ? row['old owner'] : link(`/${world}/player?id=${row['prevpid']}`, row['old owner']);
            const newowner = link(`/${world}/player?id=${row['nextpid']}`, row['new owner']);
            const oldtribe = row['prevtid'] === 0 ? row['old tribe'] : link(`/${world}/tribe?id=${row['prevtid']}`, row['old tribe']);
            const newtribe = row['nexttid'] === 0 ? row['new tribe'] : link(`/${world}/tribe?id=${row['nexttid']}`, row['new tribe']);

            rows.value.push({
                'num': index+1,
                'name': villname,
                'oldowner': oldowner, 'newowner': newowner,
                'oldtribe': oldtribe, 'newtribe': newtribe,
                'timestamp': row['timestamp']
            });
        });
    });
});
</script>


<template>
    <div class="container" style="width: 75%;">
        <div class="text-center mt-2">
            <strong><a style="font-size: 20px">Latest conquers </a></strong><page-link style="font-size: 20px" :to="showall">show all</page-link>
        </div>
        <div class="mt-2">
            <table-component :headers="headers" :rows="rows" :loading="loading"></table-component>
        </div>
    </div>
</template>