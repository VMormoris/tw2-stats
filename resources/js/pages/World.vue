<script setup lang="ts">
import { computed } from 'vue';
import Breadcrumb from '../components/navigation/Breadcrumb.vue';
import LastFiveConquers from '../components/tables/LastFiveConquers.vue';
import LoadingSpinner from '../components/layout/LoadingSpinner.vue';
import SkeletonText from '../components/layout/SkeletonText.vue';
import TopFive from '../components/world/TopFive.vue';
import WorldInfo from '../components/world/WorldInfo.vue';
import { failed } from '@/lib/api';
import { use_world } from '@/lib/query';
import { answer } from '@/router';

const world = use_world();
const overview = computed(() => answer.value?.world);
const name = computed(() => answer.value?.name);
const broken = computed(() => failed.value && !overview.value);
</script>

<template>
<breadcrumb></breadcrumb>
<loading-spinner v-if="broken"></loading-spinner>
<div v-show="!broken">
    <h1>[{{ world }}] <template v-if="name !== undefined">{{ name }}</template><span v-else class="loading"><skeleton-text text="World"></skeleton-text></span></h1>
    <div class="world-summary">
        <world-info :overview="overview"></world-info>
        <last-five-conquers></last-five-conquers>
    </div>
    <div class="rankings">
        <top-five :wcond="overview?.win_condition"></top-five>
    </div>
</div>
</template>
