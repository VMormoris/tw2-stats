<script setup lang="ts">
import { computed } from 'vue';
import { useRoute } from 'vue-router';
import LoadingSpinner from '../components/layout/LoadingSpinner.vue';
import Breadcrumb from '../components/navigation/Breadcrumb.vue';
import Tabs from '../components/navigation/Tabs.vue';
import Overview from '../components/inspection/Overview.vue';
import History from '../components/tables/History.vue';
import Conquers from '../components/tables/Conquers.vue';
import ConquerStats from '../components/inspection/ConquerStats.vue';
import Members from '../components/tables/Members.vue';
import MemberChanges from '../components/tables/MemberChanges.vue';
import { failed } from '@/lib/api';
import { get_params } from '@/lib/query';
import { answer } from '@/router';

const route = useRoute();
const { id, view = 'overview' } = get_params(route.fullPath);
const name = computed(() => answer.value?.name);
/** Without a name, the page has nothing to show */
const broken = computed(() => failed.value && name.value === undefined);
</script>

<template>
<loading-spinner v-if="broken"></loading-spinner>
<div v-show="!broken">
    
    <breadcrumb :name="name"></breadcrumb>
    
    <tabs :endpoint="'tribe'" :active="view" :id="id"></tabs>

    <div class="tab">
        <overview v-if="view==='overview'"
            :endpoint="'tribe'"
            :name="name"
            :id="id">
        </overview>
    </div>

    <div class="tab">
        <history v-if="view==='history'"
            :endpoint="'tribe'"
            :name="name"
            :id="id">
        </history>
    </div>

    <div class="tab">
        <conquers v-if="view==='conquers'"
            :endpoint="'tribe'"
            :name="name"
            :id="id">
        </conquers>
    </div>

    <div class="tab">
        <conquer-stats v-if="view==='stats'"
            :endpoint="'tribe'"
            :name="name"
            :id="id">
        </conquer-stats>
    </div>

    <div class="tab">
        <members v-if="view==='members'"
            :name="name"
            :id="id">
        </members>
    </div>

    <div class="tab">
        <member-changes v-if="view==='changes'"
            :name="name"
            :id="id">
        </member-changes>
    </div>
</div>
</template>
