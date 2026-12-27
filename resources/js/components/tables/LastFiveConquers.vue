<script setup lang="ts">
import { ref, onMounted } from 'vue';
import PageLink from '../navigation/PageLink.vue';
import TableComponent from './templates/TableComponent.vue';
import { GET } from '@/lib/api';
import { link, named } from '@/lib/cells';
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
            const villname = row['vid'] === 0 ? row['vname'] : link(`/${world}/village?id=${row['vid']}`, row['vname'], `${row['vname']} (${row['x']}|${row['y']})`);
            const oldowner = row['prevpid'] === 0 ? row['old owner'] : named(`/${world}/player?id=${row['prevpid']}`, row['old owner']);
            const newowner = named(`/${world}/player?id=${row['nextpid']}`, row['new owner']);
            const oldtribe = row['prevtid'] === 0 ? row['old tribe'] : named(`/${world}/tribe?id=${row['prevtid']}`, row['old tribe']);
            const newtribe = row['nexttid'] === 0 ? row['new tribe'] : named(`/${world}/tribe?id=${row['nexttid']}`, row['new tribe']);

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
    <section class="conquest-summary">
        <h2>Latest conquers <page-link :to="showall">Show all</page-link></h2>
        <table-component :headers="headers" :rows="rows" :loading="loading" :items="5" empty="No conquers yet"></table-component>
    </section>
</template>
