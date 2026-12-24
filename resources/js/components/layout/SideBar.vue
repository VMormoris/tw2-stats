<script setup lang="ts">
import { ref } from 'vue';
import { useRoute } from 'vue-router';
import BarsLogo from './BarsLogo.vue';
import SiteIcon from './SiteIcon.vue';
import PageLink from '../navigation/PageLink.vue';
import { missing } from '@/lib/api';

const expanded = defineModel<boolean>('expanded', { required: true });

const community = [
    { name: 'Discord', url: 'https://discord.gg/vxZbCrShaP', icon: 'fa-discord-alt' },
    { name: 'GitHub', url: 'https://github.com/VMormoris/tw2-stats', icon: 'fa-github' }
];

const route = useRoute();
const toggle = ref<HTMLButtonElement>();

/** Whether the open page is one of the statistics */
const statistics = () => route.path === '/worlds' || route.params.world !== undefined;
const current = (active: boolean) => active && !missing.value ? 'page' : undefined;

defineExpose({ focus: () => toggle.value?.focus() });
</script>

<template>
<aside :class="{ collapsed: !expanded }">
    <div class="sidebar">
        <div class="brand">
            <bars-logo></bars-logo>
            <strong>tw2-stats</strong>
        </div>
        <nav id="navigation" aria-label="Main">
            <page-link to="/" title="Home" :aria-current="current(route.path === '/')">
                <site-icon name="home"></site-icon><span>Home</span>
            </page-link>
            <page-link to="/worlds" title="World Statistics" :aria-current="current(statistics())">
                <site-icon name="stats"></site-icon><span>World Statistics</span>
            </page-link>
            <div class="community">
                <a v-for="link in community" :key="link.name" :href="link.url" :title="link.name">
                    <i class="fa" :class="link.icon" aria-hidden="true"></i><span>{{ link.name }}</span>
                    <site-icon name="external"></site-icon>
                </a>
            </div>
        </nav>
        <button ref="toggle" type="button" class="sidebar-toggle" aria-controls="navigation"
            :aria-expanded="expanded"
            :aria-label="expanded ? 'Collapse sidebar' : 'Expand sidebar'"
            :title="expanded ? 'Collapse sidebar' : 'Expand sidebar'"
            @click="expanded = !expanded">
            <site-icon name="panel"></site-icon>
        </button>
    </div>
</aside>
</template>
