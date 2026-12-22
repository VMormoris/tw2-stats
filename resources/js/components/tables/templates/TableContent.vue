<script setup lang="ts">
import Row from './RowComponent.vue';
import type { Row as TableRow } from '@/types/table';

const props = defineProps<{ rows: TableRow[] }>();

</script>

<template>
    <tbody>
        <row v-for="(obj, index) in props.rows"
            :key="index"
            :row="obj"
        ></row>
    </tbody>
</template>
