<script setup lang="ts">
import { ref, onMounted } from 'vue';
import Breadcrumb from './navigation/Breadcrumb.vue';
import Tabs from './navigation/Tabs.vue';
import Overview from './inspection/Overview.vue';
import History from './tables/History.vue';
import Conquers from './tables/Conquers.vue';
import ConquerStats from './inspection/ConquerStats.vue';
import Members from './tables/Members.vue';
import MemberChanges from './tables/MemberChanges.vue';
import { get_params } from '@/lib/query';
import type { View } from '@/types/api';

const props = defineProps<{
    name: string;
}>();

const id = ref<number | undefined>(0);
const view = ref<View>();

onMounted(() => {
    const paramstr = document.location.search;
    const params = get_params(paramstr);
    id.value = params.id;
    view.value = params.view ?? 'overview';
});
</script>

<template>
<div class="container">
    
    <breadcrumb :name="props.name"></breadcrumb>
    
    <tabs :endpoint="'tribe'" :active="view" :id="id"></tabs>

    <div class="tab">
        <overview v-if="view==='overview'"
            :endpoint="'tribe'"
            :name="props.name"
            :id="id">
        </overview>
    </div>

    <div class="tab">
        <history v-if="view==='history'"
            :endpoint="'tribe'"
            :name="props.name"
            :id="id">
        </history>
    </div>

    <div class="tab">
        <conquers v-if="view==='conquers'"
            :endpoint="'tribe'"
            :name="props.name"
            :id="id">
        </conquers>
    </div>

    <div class="tab">
        <conquer-stats v-if="view==='stats'"
            :endpoint="'tribe'"
            :name="props.name"
            :id="id">
        </conquer-stats>
    </div>

    <div class="tab">
        <members v-if="view==='members'"
            :name="props.name"
            :id="id">
        </members>
    </div>

    <div class="tab">
        <member-changes v-if="view==='changes'"
            :name="props.name"
            :id="id">
        </member-changes>
    </div>
</div>
</template>