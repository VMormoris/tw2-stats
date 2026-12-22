<script setup lang="ts">
import Row from './RowComponent.vue';
import type { Row as TableRow } from '@/types/table';

const props = defineProps<{ rows: TableRow[] }>();

</script>

<template>
    <tbody>
        <row v-for="obj in rows"
            :key="obj.num ?? undefined"
            :row="obj"
        ></row>
    </tbody>
</template>