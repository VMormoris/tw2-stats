<script setup lang="ts">
import { useRoute } from 'vue-router';
import LoadingSpinner from '../components/layout/LoadingSpinner.vue';
import Breadcrumb from '../components/navigation/Breadcrumb.vue';
import Tabs from '../components/navigation/Tabs.vue';
import History from '../components/tables/History.vue';
import Overview from '../components/inspection/Overview.vue';
import Conquers from '../components/tables/Conquers.vue';
import { get_params } from '@/lib/query';

const route = useRoute();
const { id, view = 'overview' } = get_params(route.fullPath);
const name = route.meta.answer?.name;
</script>

<template>
<loading-spinner v-if="name === undefined"></loading-spinner>
<div v-else class="container">
    
    <breadcrumb :name="name"></breadcrumb>
    
    <tabs :endpoint="'village'" :active="view" :id="id"></tabs>

    <div class="tab">
        <overview v-if="view==='overview'"
            :endpoint="'village'"
            :name="name"
            :id="id">
        </overview>
    </div>
    
    <div class="tab">
        <history v-if="view==='history'"
            :endpoint="'village'"
            :name="name"
            :id="id">
        </history>
    </div>

    <div class="tab">
        <conquers v-if="view==='conquers'"
            :endpoint="'village'"
            :name="name"
            :id="id">
        </conquers>
    </div>
</div>
</template>
