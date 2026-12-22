<script setup lang="ts">
import { onMounted, onUnmounted, ref, watch } from 'vue';
import { RouterView, useRoute } from 'vue-router';
import PageFooter from './PageFooter.vue';
import SideBar from './SideBar.vue';
import WorldLinks from '../navigation/WorldLinks.vue';
import NotFound from '@/pages/NotFound.vue';
import { missing } from '@/lib/api';
import { opened } from '@/router';

const route = useRoute();
//The open sidebar covers the page on narrow screens, and stands next to it on the others
const query = window.matchMedia('(max-width: 760px)');
const mobile = ref(query.matches);
const expanded = ref(!query.matches);
const sidebar = ref<InstanceType<typeof SideBar>>();

function onWidthChange()
{
    mobile.value = query.matches;
    expanded.value = !query.matches;
}

function onClick(event: MouseEvent)
{
    if(mobile.value && !(event.target as Element).closest('aside'))
        expanded.value = false;
}

function onKeydown(event: KeyboardEvent)
{
    if(event.key !== 'Escape' || !mobile.value || !expanded.value)
        return;
    expanded.value = false;
    sidebar.value?.focus();
}

onMounted(() => {
    query.addEventListener('change', onWidthChange);
    document.addEventListener('click', onClick);
    document.addEventListener('keydown', onKeydown);
});

onUnmounted(() => {
    query.removeEventListener('change', onWidthChange);
    document.removeEventListener('click', onClick);
    document.removeEventListener('keydown', onKeydown);
});

watch(opened, () => {
    if(mobile.value)
        expanded.value = false;
});
</script>

<template>
<side-bar ref="sidebar" v-model:expanded="expanded"></side-bar>
<main :key="opened" :inert="mobile && expanded">
    <not-found v-if="missing"></not-found>
    <section v-else-if="route.params.world" class="page">
        <world-links></world-links>
        <router-view></router-view>
    </section>
    <router-view v-else></router-view>
    <page-footer></page-footer>
</main>
</template>
