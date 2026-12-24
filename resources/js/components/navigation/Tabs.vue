<script setup lang="ts">
import { ref } from 'vue';
import { useRoute } from 'vue-router';
import DropDown from './DropDown.vue';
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
<ul class="nav-tabs">
    <li v-for="tab in tabs[props.endpoint]" :key="tab" class="nav-item">
        <drop-down v-if="tab==='conquers' && props.endpoint != 'village'" :toggleClass="props.active===tab ? 'nav-link active' : 'nav-link'">
            <template #toggle>Conquers</template>
            <page-link class="dropdown-item" :to="`${url}&view=conquers`">All</page-link>
            <page-link class="dropdown-item" :to="`${url}&view=conquers&show=gains`">Gains</page-link>
            <page-link class="dropdown-item" :to="`${url}&view=conquers&show=losses`">Losses</page-link>
            <page-link v-if="props.endpoint==='tribe'" class="dropdown-item" :to="`${url}&view=conquers&show=internals`">Internals</page-link>
        </drop-down>
        <a v-else-if="props.active===tab" class="nav-link active" aria-current="page" href="#">{{ map[tab] }}</a>
        <page-link v-else class="nav-link" :to="tab==='overview' ? url : `${url}&view=${tab}`">{{ map[tab] }}</page-link>
    </li>
</ul>
</template>
