<!--
Component for creating a row using a JavaScript object.
    We iterate through each property of the object creating a column for each on of them

    * Use property 'num' as the first property to indicate the number of row (we will be using th)
-->
<script setup lang="ts">
import TableCell from './TableCell.vue';
import type { Row } from '@/types/table';

const props = defineProps<{
    row: Row;//Object to display it's properties as rows
}>();
</script>

<template>
    <tr>
        <template v-for="(cell, prop) in props.row" :key="prop">
            <th v-if="prop === 'num'" scope="col"><table-cell :cell="cell"></table-cell></th><!-- This th will make row number bold -->
            <td v-else><table-cell :cell="cell"></table-cell></td>
        </template>
    </tr>
</template>
