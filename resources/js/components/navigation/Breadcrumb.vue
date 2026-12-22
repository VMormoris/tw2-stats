<script setup lang="ts">
import { ref, onMounted } from 'vue';
import { formalize } from '@/lib/format';
import { get_params } from '@/lib/query';
import type { View } from '@/types/api';

interface Crumb { name: string | undefined; url: string; }

const props = withDefaults(defineProps<{ name?: string }>(), { name: '' });

const crumbs = ref<Crumb[]>([{ 'name': 'Home', 'url': '/' }]);
const lastcrumb = ref<Crumb>({'name': '', 'url': '#' });

onMounted(() => {
    const toFormalize = ['tribes', 'tribe', 'players', 'player', 'villages', 'village'];
    const path = document.location.pathname.substring(1);
    if(path === '/privacy')
    {
        lastcrumb.value = { 'name': 'privacy', 'url': '/privacy' };
        return;
    }

    //TODO(Vasilis): Add Worlds Crump pointing to World Selection when it's ready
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
    
    const params = get_params(document.location.search);
    if(params.id !== undefined)
    {
        lastcrumb.value['name'] += 's';
        lastcrumb.value['url'] += 's';
        crumbs.value.push(lastcrumb.value);
        url += `?id=${encodeURIComponent(params.id)}`;
        lastcrumb.value = { 'name': props.name, 'url': url };

        if(params.view !== undefined)
            addview(params.view, params.show);
        else
            addview('overview');
    }
    
    function addview(view: View, show: string = '')
    {
        if(view != 'overview')
            url += `&view=${encodeURIComponent(view)}`;
        if(show === '')
            show = 'all';

        crumbs.value.push(lastcrumb.value);
        if(lastpage === 'player')
        {
            const map: Partial<Record<View, string>> = { 'overview': 'Overview', 'history': 'History', 'conquers': 'Conquers', 'stats': 'Conquers Stats', 'villages': 'Villages', 'changes': 'Tribe Changes' };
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
            const map: Partial<Record<View, string>> = { 'overview': 'Overview', 'history': 'History', 'conquers': 'Conquers', 'stats': 'Conquers Stats', 'members': 'Members', 'changes': 'Member Changes' };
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
            const map: Partial<Record<View, string>> = { 'overview': 'Overview', 'history': 'History', 'conquers': 'Conquers', 'stats': 'Conquers Stats' };
            lastcrumb.value = { 'name': map[view], 'url': url };
        }
    }

});
</script>

<template>
<div class="mt-4 ml-breadcrumb">
    <nav style="--bs-breadcrumb-divider: '>';" aria-label="breadcrumb">
    <ol class="breadcrumb">
        <li class="breadcrumb-item" v-for="crumb in crumbs" :key="crumb.name">
            <a :href="crumb.url">{{crumb.name}}</a>
        </li>
        <li class="breadcrumb-item active" aria-current="page">{{lastcrumb.name}}</li>
    </ol>
    </nav>
</div>
</template>
