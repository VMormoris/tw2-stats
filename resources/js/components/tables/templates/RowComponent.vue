<!--
Component for creating a row using a JavaScript object.
    We iterate through each property of the object creating a column for each on of them

    * Use property 'num' as the first property to indicate the number of row (we will be using th)
-->
<script setup lang="ts">

import { ref, onMounted } from 'vue';
import type { Row } from '@/types/table';

const props = defineProps<{
    row: Row;//Object to display it's properties as rows
}>();

const hflag = ref('num' in props.row);//Flag for whether header exists
const header = ref(props.row['num']);
const data = ref<Row>({});

onMounted(() => {
    for(const [prop, value] of Object.entries(props.row))
    {
        if(prop === 'num') continue;
        data.value[prop] = value;
    }
});

</script>

<template>
    <tr>
        <th v-if="hflag" scope="col" v-html="header"></th><!-- This th will make row number bold -->
        <td v-for="(value, prop) in data" :key="prop" v-html="value"></td>
    </tr>
</template>