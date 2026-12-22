<script setup lang="ts">
import Breadcrumb from '../components/navigation/Breadcrumb.vue';
import Leaderboard from '../components/tables/Leaderboard.vue';
import type { Leaderboards } from '@/types/api';

const props = defineProps<{ endpoint: Leaderboards }>();

const texts = {
    'tribes': { 'title': 'Tribes\' Ranking', 'placeholder': 'Search Tribe' },
    'players': { 'title': 'Players\' Ranking', 'placeholder': 'Search Player' },
    'villages': { 'title': 'Latest world\'s conquers', 'placeholder': 'Search Village, Player or Tribe' }
}[props.endpoint];
</script>

<template>
<div class="container">
    <breadcrumb></breadcrumb>
    <leaderboard :endpoint="props.endpoint" :title="texts.title" :placeholder="texts.placeholder"></leaderboard>
</div>
</template>
