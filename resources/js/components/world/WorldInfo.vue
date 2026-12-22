<script setup lang="ts">
import InfoTable from '../tables/templates/InfoTable.vue';
import { format } from '@/lib/format';
import type { WorldOverview } from '@/types/api';
import type { Row } from '@/types/table';

const props = defineProps<{ overview?: WorldOverview['world'] }>();

const info: Row[] = [];
if(props.overview)
{
  //Setup local variables
  const obj = props.overview;
  const wcond = obj['win_condition'] === 'Domination' ? '' + obj['win_ammount'] + '% Domination' : '' + format(obj['win_ammount']) + ' VP';
  const start = new Date(Date.parse(obj['start'])).toLocaleDateString('en-uk');
  const end = obj['end'] === null ? 'TBA' : new Date(Date.parse(obj['end'])).toLocaleDateString('en-uk');

  info.push({ 'Players': format(obj['players']) });
  info.push({ 'Tribes': format(obj['tribes']) });
  info.push({ 'Villages': format(obj['villages']) });
  info.push({ 'Win Condition': wcond });
  info.push({ 'Starting Date': start });
  info.push({ 'Ending Date': end });
}
</script>

<template>
  <section>
    <h2>General Information</h2>
    <info-table :info="info"></info-table>
  </section>
</template>
