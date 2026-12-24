<script setup lang="ts">
import { computed } from 'vue';
import InfoTable from '../tables/templates/InfoTable.vue';
import { format } from '@/lib/format';
import type { WorldOverview } from '@/types/api';
import type { Row } from '@/types/table';

const props = defineProps<{ overview?: WorldOverview['world'] }>();

//A date without a time is read as UTC
const date = (text: string) => new Date(Date.parse(text)).toLocaleDateString('en-uk', { 'timeZone': 'UTC' });

const info = computed<Row[]>(() => {
    const obj = props.overview;
    if(!obj)//Texts like the ones that load
        return [{ 'Players': '1,000', 'Tribes': '100', 'Villages': '1,000', 'Win Condition': '1,000 VP', 'Starting Date': '01/01/2026', 'Ending Date': '01/01/2026' }];
    return [{
        'Players': format(obj['players']),
        'Tribes': format(obj['tribes']),
        'Villages': format(obj['villages']),
        'Win Condition': obj['win_condition'] === 'Domination' ? `${obj['win_ammount']}% Domination` : `${format(obj['win_ammount'])} VP`,
        'Starting Date': date(obj['start']),
        'Ending Date': obj['end'] === null ? 'TBA' : date(obj['end'])
    }];
});
</script>

<template>
  <section>
    <h2>General Information</h2>
    <info-table :info="info" :loading="!props.overview"></info-table>
  </section>
</template>
