<script setup lang="ts">
import { ref, onMounted } from 'vue';
import { useRoute } from 'vue-router';
import PageLink from './PageLink.vue';
import SkeletonText from '../layout/SkeletonText.vue';
import { formalize } from '@/lib/format';
import { get_params } from '@/lib/query';

interface Crumb { name: string | undefined; url: string; entity?: boolean; }

const props = defineProps<{ name?: string }>();//Of the page's entity, undefined while it's loading

const route = useRoute();
const crumbs = ref<Crumb[]>([{ 'name': 'Home', 'url': '/' }]);
const lastcrumb = ref<Crumb>({'name': '', 'url': '#' });

onMounted(() => {
    const toFormalize = ['tribes', 'tribe', 'players', 'player', 'villages', 'village', 'privacy'];
    const path = route.path.substring(1);

    if(route.params.world !== undefined)
        crumbs.value.push({ 'name': 'Worlds', 'url': '/worlds' });
    let url = '';
    const pages = path.split('/');
    const lastpage = pages.pop() ?? '';
    for(const page of pages)
    {
        url += `/${page}`;
        crumbs.value.push({ 'name': toFormalize.includes(page) ? formalize(page) : page, 'url': url });
    }
    url += `/${lastpage}`;
    lastcrumb.value = { 'name': toFormalize.includes(lastpage) ? formalize(lastpage) : lastpage, 'url': url };
    
    const params = get_params(route.fullPath);
    if(params.id !== undefined)
    {
        lastcrumb.value['name'] += 's';
        lastcrumb.value['url'] += 's';
        crumbs.value.push(lastcrumb.value);
        url += `?id=${encodeURIComponent(params.id)}`;
        lastcrumb.value = { 'name': '', 'url': url, 'entity': true };

        if(params.view !== undefined)
            addview(params.view, params.show);
        else
            addview('overview');
    }
    
    function addview(view: string, show: string = '')
    {
        if(view != 'overview')
            url += `&view=${encodeURIComponent(view)}`;
        if(show === '')
            show = 'all';

        crumbs.value.push(lastcrumb.value);
        if(lastpage === 'player')
        {
            const map: Record<string, string> = { 'overview': 'Overview', 'history': 'History', 'conquers': 'Conquers', 'stats': 'Conquer Stats', 'villages': 'Villages', 'changes': 'Tribe Changes' };
            lastcrumb.value = { 'name': map[view], 'url': url };
            if(view === 'conquers')
            {
                url += show === 'all' ? '' : `&show=${encodeURIComponent(show)}`;
                crumbs.value.push(lastcrumb.value);
                lastcrumb.value = { 'name': formalize(show), 'url': url };
            }
        }
        else if(lastpage === 'tribe')
        {
            const map: Record<string, string> = { 'overview': 'Overview', 'history': 'History', 'conquers': 'Conquers', 'stats': 'Conquer Stats', 'members': 'Members', 'changes': 'Member Changes' };
            lastcrumb.value = { 'name': map[view], 'url': url };
            if(view === 'conquers')
            {
                url += show === 'all' ? '' : `&show=${encodeURIComponent(show)}`;
                crumbs.value.push(lastcrumb.value);
                lastcrumb.value = { 'name': formalize(show), 'url': url };
            }
        }
        else//(aka lastpage == village)
        {
            const map: Record<string, string> = { 'overview': 'Overview', 'history': 'History', 'conquers': 'Conquers', 'stats': 'Conquer Stats' };
            lastcrumb.value = { 'name': map[view], 'url': url };
        }
    }

});
</script>

<template>
<nav aria-label="breadcrumb">
    <ol class="breadcrumb">
        <li class="breadcrumb-item" v-for="crumb in crumbs" :key="crumb.url">
            <span v-if="crumb.entity && props.name === undefined" class="loading"><skeleton-text text="A name"></skeleton-text></span>
            <page-link v-else :to="crumb.url">{{ crumb.entity ? props.name : crumb.name }}</page-link>
        </li>
        <li class="breadcrumb-item active" aria-current="page">{{lastcrumb.name}}</li>
    </ol>
</nav>
</template>
