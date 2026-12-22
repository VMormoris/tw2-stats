<script setup lang="ts">
import { useRoute } from 'vue-router';
import Breadcrumb from '../components/navigation/Breadcrumb.vue';
import LastFiveConquers from '../components/tables/LastFiveConquers.vue';
import TopFive from '../components/world/TopFive.vue';
import WorldInfo from '../components/world/WorldInfo.vue';
import { use_world } from '@/lib/query';

const world = use_world();
const overview = useRoute().meta.answer?.world;
</script>

<template>
<!-- Page content-->
<div class="container">

    <breadcrumb></breadcrumb>

    <div class="text-center mt-2">
        <h1>[{{ world }}] {{ overview?.name }}</h1>
    </div>

    <div class="d-flex flex-row mt-5">
        <world-info :overview="overview"></world-info>
        <last-five-conquers></last-five-conquers>
    </div>

    <div class="d-flex flex-row mt-5">
        <top-five :wcond="overview?.win_condition"></top-five>
    </div>

</div>
</template>
