<script setup lang="ts">
import { ref } from 'vue';
import { useRoute } from 'vue-router';
import PageLink from './PageLink.vue';
import type { Endpoint, View } from '@/types/api';

const props = defineProps<{
    endpoint: Endpoint;
    active?: string;
    id?: number | string;
}>();

const url = `${useRoute().path}?id=${props.id}`;
const tabs = ref<Record<Endpoint, View[]>>({
    'tribe': ['overview', 'history', 'conquers', 'stats', 'members', 'changes'],
    'player': ['overview', 'history', 'conquers', 'stats', 'villages', 'changes'],
    'village': ['overview', 'history', 'conquers']
});
const map = ref<Partial<Record<View, string>>>({
    'overview': 'Overview',
    'history': 'History',
    'conquers': 'Conquers', 'stats': 'Conquer Stats',
    'members': 'Members', 'villages': 'Villages',
    'changes': props.endpoint === 'tribe' ? 'Member Changes' : 'Tribe Changes'
});

</script>

<template>
<ul class="nav nav-tabs mt-4">
    <li v-for="tab in tabs[props.endpoint]" :key="tab" :class="tab==='conquers' ? 'nav-item dropdown' : 'nav-item'">
        <a v-if="tab==='conquers' && props.active === tab && props.endpoint==='village'" class="nav-link active" aria-current="page" href="#">Conquers</a>
        <page-link v-else-if="tab==='conquers' && props.endpoint === 'village'" class="nav-link" :to="`${url}&view=conquers`">Conquers</page-link>
        <a v-else-if="tab==='conquers' && props.active === tab"
            class="nav-link dropdown-toggle active"
            data-bs-toggle="dropdown"
            :href="`${url}&view=conquers`"
            role="button"
            aria-haspopup="true"
            aria-expanded="false">
            Conquers
        </a>
        <a v-else-if="tab==='conquers'" class="nav-link dropdown-toggle" data-bs-toggle="dropdown" :href="`${url}&view=conquers`" role="button" aria-haspopup="true" aria-expanded="false">Conquers</a>
        <a v-else-if="props.active===tab" class="nav-link active" aria-current="page" href="#">{{ map[tab] }}</a>
        <page-link v-else class="nav-link" :to="tab==='overview' ? url : `${url}&view=${tab}`">{{ map[tab] }}</page-link>
        <div v-if="tab==='conquers' && props.endpoint != 'village'" class="dropdown-menu">
            <page-link class="dropdown-item" :to="`${url}&view=conquers`">All</page-link>
            <page-link class="dropdown-item" :to="`${url}&view=conquers&show=gains`">Gains</page-link>
            <page-link class="dropdown-item" :to="`${url}&view=conquers&show=losses`">Losses</page-link>
            <page-link v-if="props.endpoint==='tribe'" class="dropdown-item" :to="`${url}&view=conquers&show=internals`">Internals</page-link>
        </div>
    </li>
</ul>
</template>
