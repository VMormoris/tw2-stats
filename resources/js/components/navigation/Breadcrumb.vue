<script setup lang="ts">
import { computed } from 'vue';
import { useRoute } from 'vue-router';
import PageLink from './PageLink.vue';
import SkeletonText from '../layout/SkeletonText.vue';
import { formalize } from '@/lib/format';
import { get_params } from '@/lib/query';

interface Crumb { name: string | undefined; url: string; entity?: boolean; }

const props = defineProps<{ name?: string }>();//Of the page's entity, undefined while it's loading

const route = useRoute();
/** The pages above the open one, and itself at the end. It follows the url, which the tables change */
const crumbs = computed(() => {
    const crumbs: Crumb[] = [{ 'name': 'Home', 'url': '/' }];
    let lastcrumb: Crumb;
    const toFormalize = ['tribes', 'tribe', 'players', 'player', 'villages', 'village', 'privacy'];
    const path = route.path.substring(1);

    if(route.params.world !== undefined)
        crumbs.push({ 'name': 'Worlds', 'url': '/worlds' });
    let url = '';
    const pages = path.split('/');
    const lastpage = pages.pop() ?? '';
    for(const page of pages)
    {
        url += `/${page}`;
        crumbs.push({ 'name': toFormalize.includes(page) ? formalize(page) : page, 'url': url });
    }
    url += `/${lastpage}`;
    lastcrumb = { 'name': toFormalize.includes(lastpage) ? formalize(lastpage) : lastpage, 'url': url };
    
    const params = get_params(route.fullPath);
    if(params.id !== undefined)
    {
        lastcrumb['name'] += 's';
        lastcrumb['url'] += 's';
        crumbs.push(lastcrumb);
        url += `?id=${encodeURIComponent(params.id)}`;
        lastcrumb = { 'name': '', 'url': url, 'entity': true };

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

        crumbs.push(lastcrumb);
        if(lastpage === 'player')
        {
            const map: Record<string, string> = { 'overview': 'Overview', 'history': 'History', 'conquers': 'Conquers', 'stats': 'Conquer Stats', 'villages': 'Villages', 'changes': 'Tribe Changes' };
            lastcrumb = { 'name': map[view], 'url': url };
            if(view === 'conquers')
            {
                url += show === 'all' ? '' : `&show=${encodeURIComponent(show)}`;
                crumbs.push(lastcrumb);
                lastcrumb = { 'name': formalize(show), 'url': url };
            }
        }
        else if(lastpage === 'tribe')
        {
            const map: Record<string, string> = { 'overview': 'Overview', 'history': 'History', 'conquers': 'Conquers', 'stats': 'Conquer Stats', 'members': 'Members', 'changes': 'Member Changes' };
            lastcrumb = { 'name': map[view], 'url': url };
            if(view === 'conquers')
            {
                url += show === 'all' ? '' : `&show=${encodeURIComponent(show)}`;
                crumbs.push(lastcrumb);
                lastcrumb = { 'name': formalize(show), 'url': url };
            }
        }
        else//(aka lastpage == village)
        {
            const map: Record<string, string> = { 'overview': 'Overview', 'history': 'History', 'conquers': 'Conquers', 'stats': 'Conquer Stats' };
            lastcrumb = { 'name': map[view], 'url': url };
        }
    }

    return [...crumbs, lastcrumb];
});
</script>

<template>
<nav aria-label="breadcrumb">
    <ol class="breadcrumb">
        <li class="breadcrumb-item" v-for="crumb in crumbs.slice(0, -1)" :key="crumb.url">
            <span v-if="crumb.entity && props.name === undefined" class="loading"><skeleton-text text="A name"></skeleton-text></span>
            <page-link v-else :to="crumb.url">{{ crumb.entity ? props.name : crumb.name }}</page-link>
        </li>
        <li class="breadcrumb-item active" aria-current="page">{{ crumbs.at(-1)!.name }}</li>
    </ol>
</nav>
</template>
