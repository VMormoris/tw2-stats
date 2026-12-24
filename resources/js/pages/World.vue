<script setup lang="ts">
import { useRoute } from 'vue-router';
import Breadcrumb from '../components/navigation/Breadcrumb.vue';
import LastFiveConquers from '../components/tables/LastFiveConquers.vue';
import LoadingSpinner from '../components/layout/LoadingSpinner.vue';
import TopFive from '../components/world/TopFive.vue';
import WorldInfo from '../components/world/WorldInfo.vue';
import { use_world } from '@/lib/query';

const world = use_world();
const overview = useRoute().meta.answer?.world;
</script>

<template>
<breadcrumb></breadcrumb>
<loading-spinner v-if="!overview"></loading-spinner>
<template v-else>
    <h1>[{{ world }}] {{ overview.name }}</h1>
    <div class="world-summary">
        <world-info :overview="overview"></world-info>
        <last-five-conquers></last-five-conquers>
    </div>
    <div class="rankings">
        <top-five :wcond="overview.win_condition"></top-five>
    </div>
</template>
</template>
