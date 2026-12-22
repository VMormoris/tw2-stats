<script setup lang="ts">
import TableCell from './TableCell.vue';
import type { Row } from '@/types/table';

const props = defineProps<{ info: Row[] }>();
</script>

<template>
<table class="info-table">
    <tbody v-for="obj, index in props.info" :key="index">
        <tr v-for="(value, prop) in obj" :key="prop"><!-- Not actual for loop only on property per object -->
            <th scope="row">{{ prop }}</th>
            <td><table-cell :cell="value"></table-cell></td>
        </tr>
    </tbody>
</table>
</template>
