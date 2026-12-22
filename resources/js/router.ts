import { nextTick, ref, watch } from 'vue';
import { createRouter, createWebHistory, isNavigationFailure, NavigationFailureType, START_LOCATION, type RouteLocationNormalized } from 'vue-router';
import Home from './pages/Home.vue';
import { ask, cancel_requests, missing, settled } from '@/lib/api';
import { get_params, page_query, type QueryArgs } from '@/lib/query';
import type { Endpoint, Named, WorldOverview } from '@/types/api';

/** What the API answered about the world or entity of a page, before the page opened */
interface Answer
{
    url: string;
    /** Status of the response, 0 when there was none */
    status: number;
    world?: WorldOverview['world'];
    name?: string;
}

declare module 'vue-router'
{
    interface RouteMeta
    {
        /** Name of the page in the title, the world's when missing */
        page?: string;
        /** Kind of entity that the page is about, if it's about one */
        entity?: Endpoint;
        answer?: Answer;
    }
}

//Reloading a page empties its search bar
if(history.state?.search)
    history.replaceState({ ...history.state, 'search': '' }, '');

const NotFound = () => import('./pages/NotFound.vue');
const Leaderboards = () => import('./pages/Leaderboards.vue');

export const router = createRouter({
    history: createWebHistory(),
    sensitive: true,
    routes: [
        { path: '/', component: Home, meta: { page: 'Home' } },
        { path: '/privacy', component: () => import('./pages/Privacy.vue'), meta: { page: 'privacy' } },
        { path: '/:world', name: 'world', component: () => import('./pages/World.vue') },
        { path: '/:world/tribes', component: Leaderboards, props: { endpoint: 'tribes' }, meta: { page: 'Tribes' } },
        { path: '/:world/players', component: Leaderboards, props: { endpoint: 'players' }, meta: { page: 'Players' } },
        { path: '/:world/villages', component: Leaderboards, props: { endpoint: 'villages' }, meta: { page: 'Villages' } },
        { path: '/:world/tribe', component: () => import('./pages/Tribe.vue'), meta: { page: 'Tribes', entity: 'tribe' } },
        { path: '/:world/player', component: () => import('./pages/Player.vue'), meta: { page: 'Players', entity: 'player' } },
        { path: '/:world/village', component: () => import('./pages/Village.vue'), meta: { page: 'Villages', entity: 'village' } },
        { path: '/:path(.*)*', name: 'missing', component: NotFound }
    ]
});

/** Counts the pages opened so far. Every page is built from scratch, even when only the url's parameters differ */
export const opened = ref(0);
/** How far each entry of the browser's history was scrolled when the visitor left it. The body scrolls, not the window */
const tops = new Map<number, number>();
/** Entry of the open page in the browser's history */
let entry = 0;
/** Whether the visitor goes back or forward */
let travels = false;
/** Where the visitor is going, until the page opens */
let next: RouteLocationNormalized | undefined;
/** Url that update_url is setting */
let updating = '';

const without_hash = (route: RouteLocationNormalized) => route.fullPath.split('#')[0];

/**
 * Asks the API about the world or entity of a page
 * @returns The answer, undefined for the pages that need none
 */
async function look_up(to: RouteLocationNormalized, from: RouteLocationNormalized): Promise<Answer | undefined>
{
    const url = `/api/${encodeURIComponent(String(to.params.world))}`;
    if(to.name === 'world')
    {
        const { status, data } = await ask<WorldOverview>(url, {});
        return { url, status, world: data?.world };
    }
    if(!to.meta.entity)
        return undefined;

    //Without a valid id the page is about 0, though its requests carry what the visitor typed
    const id = parseInt(String(get_params(to.fullPath).id)) || 0;
    const entity = `${url}/${to.meta.entity}?id=${id}`;
    //The tabs of an entity share its name
    if(from.meta.answer?.url === entity && from.meta.answer.name !== undefined)
        return from.meta.answer;
    const { status, data } = await ask<Named>(`${url}/${to.meta.entity}`, { 'id': id, 'view': 'name' });
    return { url: entity, status, name: data && (data.name ?? '') };
}

router.options.history.listen(() => { travels = true; });
router.beforeEach((to) => { next = to; });
router.beforeResolve(async (to, from) => { to.meta.answer = await look_up(to, from); });

router.afterEach((to, from, failure) => {
    const left = entry, travelled = travels;
    entry = history.state.position;
    travels = false;
    if(next === to)
        next = undefined;
    if(to.fullPath === updating)
    {
        updating = '';
        return;
    }
    //A link to the open page reloads it
    const reload = isNavigationFailure(failure, NavigationFailureType.duplicated);
    if((failure && !reload) || (!failure && from !== START_LOCATION && without_hash(to) === without_hash(from)))
        return;

    cancel_requests();
    const status = to.meta.answer?.status;
    //422: an id that no entity can have
    missing.value = to.name === 'missing' || status === 404 || status === 422;
    if(!missing.value)
        document.title = `${to.meta.page ?? to.params.world} - tw2 stats`;
    opened.value++;
    if(!reload)
        tops.set(left, document.body.scrollTop);
    document.body.scrollTop = 0;
    if(travelled)
        scroll_back(tops.get(entry) ?? 0);
});

/** Scrolls a page that opened again to where the visitor left it, once it's as long as it was */
async function scroll_back(top: number): Promise<void>
{
    const page = opened.value;
    await nextTick();
    await settled();
    if(page === opened.value)
        document.body.scrollTop = top;
}

//After a deploy the open page's chunks are gone: load the next page from the server, with the new ones
router.onError((_error, to, from) => {
    next = undefined;
    if(from !== START_LOCATION)
        window.location.assign(to.fullPath);
});

watch(missing, (value) => {
    if(value)
        document.title = 'Not Found';
}, { flush: 'sync' });

/**
 * Sets the parameters of the open page's url, without opening the page again
 */
export function update_url(args: QueryArgs): void
{
    //The visitor is leaving: a late answer must not keep them here
    if(next && updating === '')
        return;
    const url = router.currentRoute.value.path + page_query(args);
    updating = router.resolve(url).fullPath;
    router.replace(url);
}
