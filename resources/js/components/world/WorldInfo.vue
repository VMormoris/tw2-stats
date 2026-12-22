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
  <div class="container" style="width: 25%">
    <div class="text-center mt-2">
      <strong><a style="font-size: 20px">General Information</a></strong>
    </div>
    <info-table :info="info"></info-table>
  </div>
</template>
