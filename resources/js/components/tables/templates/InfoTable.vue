<script setup lang="ts">
import TableCell from './TableCell.vue';
import SkeletonText from '../../layout/SkeletonText.vue';
import type { Row } from '@/types/table';

const props = defineProps<{
    info: Row[];
    loading?: boolean;//The rows have texts like the ones that load
}>();
</script>

<template>
<table class="info-table" :class="{ loading: props.loading }" :aria-busy="props.loading">
    <tbody v-for="obj, index in props.info" :key="index">
        <tr v-for="(value, prop) in obj" :key="prop"><!-- Not actual for loop only on property per object -->
            <th scope="row">{{ prop }}</th>
            <td><skeleton-text v-if="props.loading" :text="String(value)"></skeleton-text><table-cell v-else :cell="value"></table-cell></td>
        </tr>
    </tbody>
</table>
</template>
