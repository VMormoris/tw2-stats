import { nextTick, ref, shallowRef, watch } from 'vue';
import { createRouter, createWebHistory, isNavigationFailure, NavigationFailureType, START_LOCATION, type RouteLocationNormalized } from 'vue-router';
import Home from './pages/Home.vue';
import NotFound from './pages/NotFound.vue';
import { cancel_requests, GET, missing, settled } from '@/lib/api';
import { get_params, page_query, type QueryArgs } from '@/lib/query';
import type { Endpoint, Named, WorldOverview } from '@/types/api';

/** What the API answered about the world or entity of a page */
interface Answer
{
    url: string;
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
        /** Whether the visitor went back or forward to the page */
        travelled?: boolean;
    }
}

//Reloading a page empties its search bar
if(history.state?.search || history.state?.server)
    history.replaceState({ ...history.state, 'search': '', 'server': '' }, '');
//scroll_back does it, once the page has its answers
history.scrollRestoration = 'manual';

const Leaderboards = () => import('./pages/Leaderboards.vue');

export const router = createRouter({
    history: createWebHistory(),
    sensitive: true,
    routes: [
        { path: '/', component: Home, meta: { page: 'Home' } },
        { path: '/worlds', component: () => import('./pages/Worlds.vue'), meta: { page: 'World Statistics' } },
        { path: '/privacy', component: () => import('./pages/Privacy.vue'), meta: { page: 'Privacy Policy' } },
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

/** What the open page is about, undefined until the API answers */
export const answer = shallowRef<Answer>();
/** Counts the pages opened so far. Every page is built from scratch, even when only the url's parameters differ */
export const opened = ref(0);
/** How far each entry of the browser's history was scrolled when the visitor left it */
const tops = new Map<number, number>();
/** Entry of the open page in the browser's history */
let entry = 0;
/** Whether the navigation that is about to start goes back or forward */
let travels = false;
/** Where the visitor is going, until the page opens */
let next: RouteLocationNormalized | undefined;
/** Url that update_url is setting */
let updating = '';

const without_hash = (route: RouteLocationNormalized) => route.fullPath.split('#')[0];

/** Asks the API about the world or entity of a page */
function look_up(page: RouteLocationNormalized): void
{
    const url = `/api/${encodeURIComponent(String(page.params.world))}`;
    if(page.name === 'world')
    {
        answer.value = undefined;
        GET<WorldOverview>(url, {}, ({ world }) => { answer.value = { url, world }; }, true);
        return;
    }
    if(!page.meta.entity)
    {
        answer.value = undefined;
        return;
    }

    //Reads the id like PHP does for the link preview: it's 0 without a number, and 1e2 is 100.
    //The page's own requests carry what the visitor typed
    const id = Math.trunc(parseFloat(String(get_params(page.fullPath).id))) || 0;
    const entity = `${url}/${page.meta.entity}?id=${id}`;
    //The tabs of an entity share its name
    if(answer.value?.url === entity)
        return;
    answer.value = undefined;
    GET<Named>(`${url}/${page.meta.entity}`, { 'id': id, 'view': 'name' }, ({ name }) => { answer.value = { 'url': entity, 'name': name ?? '' }; }, true);
}

router.options.history.listen(() => { travels = true; });
router.beforeEach((to) => {
    next = to;
    to.meta.travelled = travels;
    travels = false;
});

router.afterEach((to, from, failure) => {
    if(next === to)
        next = undefined;
    if(to.fullPath === updating)
    {
        updating = '';
        return;
    }
    if(isNavigationFailure(failure, NavigationFailureType.duplicated))
    {
        next = undefined;//The visitor stays, wherever they were going
        answer.value = undefined;
        open(router.currentRoute.value);//Again, after a click on a link to it
    }
    if(failure)
        return;

    const left = entry;
    entry = history.state.position;
    if(from !== START_LOCATION && without_hash(to) === without_hash(from))
        return;
    tops.set(left, window.scrollY);
    open(to);
    if(to.meta.travelled)
        scroll_back(tops.get(entry) ?? 0);
});

/** Shows a page from its start, or that it's missing */
function open(page: RouteLocationNormalized): void
{
    cancel_requests(true);
    missing.value = page.name === 'missing';
    if(!missing.value)
        document.title = `${page.meta.page ?? page.params.world} - tw2 stats`;
    opened.value++;
    window.scrollTo(0, 0);
    sessionStorage.removeItem('reloaded');
    look_up(page);
}

/** Scrolls a page that opened again to where the visitor left it, once it's as long as it was */
async function scroll_back(top: number): Promise<void>
{
    const page = opened.value;
    await nextTick();
    await settled();
    if(page === opened.value)
        window.scrollTo(0, top);
}

//A page's code couldn't be loaded, e.g. because a deploy replaced it: load the page from the server, with the new code
router.onError((_error, to, from) => {
    //The visitor has already gone elsewhere
    if(to !== next)
        return;
    next = undefined;
    if(from !== START_LOCATION)
        window.location.assign(to.fullPath);
    else if(!sessionStorage.getItem('reloaded'))
    {
        sessionStorage.setItem('reloaded', '1');
        window.location.reload();
    }
    else//Only the layout, instead of reloading for ever
        opened.value++;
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
