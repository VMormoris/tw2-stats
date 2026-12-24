import { nextTick, ref, shallowRef, watch } from 'vue';
import { createRouter, createWebHistory, isNavigationFailure, NavigationFailureType, START_LOCATION, type RouteLocation, type RouteLocationNormalized } from 'vue-router';
import Home from './pages/Home.vue';
import NotFound from './pages/NotFound.vue';
import { cancel_requests, GET, missing, settled } from '@/lib/api';
import { get_params, join, page_query, type QueryArgs } from '@/lib/query';
import type { Endpoint, Named, WorldOverview } from '@/types/api';

/** What is known about the world or entity of a page */
interface Answer
{
    url: string;
    world?: WorldOverview['world'];
    name?: string;
    /** Whether the API said it, instead of the link to the page */
    sure?: boolean;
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

//Reloading the list of worlds empties its search bar and shows every server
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

/** What the open page is about, undefined until its name is known */
export const answer = shallowRef<Answer>();
/** Names of the worlds and entities that were seen so far, by the url that the API has them at */
const names = new Map<string, string>();
/** Counts the pages opened so far. Every page is built from scratch, even when only the url's parameters differ */
export const opened = ref(0);
/** How far each entry of the browser's history was scrolled when the visitor left it */
const scrolls = new Map<number, ScrollToOptions[]>();
/** Entry of the open page in the browser's history */
let entry = 0;
/** Whether the navigation that is about to start goes back or forward */
let travels = false;
/** Where the visitor is going, until the page opens */
let next: RouteLocationNormalized | undefined;
/** Url that update_url is setting */
let updating = '';

/** What scrolls on the open page: the worlds have their own box as well */
const scrollers = () => [document.documentElement, document.querySelector('.world-list')];
const without_hash = (route: RouteLocationNormalized) => route.fullPath.split('#')[0];

/** What to ask the API for the name of a page's world or entity, if it's about one */
function subject(page: RouteLocation): { url: string; args: QueryArgs } | undefined
{
    const url = `/api/${encodeURIComponent(String(page.params.world))}`;
    if(page.name === 'world')
        return { url, 'args': {} };
    if(!page.meta.entity)
        return undefined;
    //Reads the id like PHP does for the link preview: it's 0 without a number, and 1e2 is 100.
    //The page's own requests carry what the visitor typed
    const id = Math.trunc(parseFloat(String(get_params(page.fullPath).id))) || 0;
    return { 'url': `${url}/${page.meta.entity}`, 'args': { 'id': id, 'view': 'name' } };
}

/** Keeps the name that a link has for its page, to show it as soon as the page opens */
export function remember(to: string, name: string): void
{
    const about = subject(router.resolve(to));
    if(about)
        names.set(join(about.url, about.args), name);
}

/** Asks the API about the world or entity of a page, even when its name is known: it may have changed, or be missing */
function look_up(page: RouteLocation): void
{
    const about = subject(page);
    if(!about)
    {
        answer.value = undefined;
        return;
    }
    const url = join(about.url, about.args);
    //The tabs of an entity share its name
    if(page.meta.entity && answer.value?.url === url && answer.value.sure)
        return;
    const known = names.get(url);
    answer.value = known === undefined ? undefined : { url, 'name': known };
    GET<Partial<WorldOverview & Named>>(about.url, about.args, ({ world, name }) => {
        answer.value = { url, world, 'name': world?.name ?? name ?? '', 'sure': true };
        names.set(url, answer.value.name!);
    }, true);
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
    scrolls.set(left, scrollers().map((box) => ({ 'left': box?.scrollLeft, 'top': box?.scrollTop })));
    open(to);
    if(to.meta.travelled)
        scroll_back(scrolls.get(entry) ?? []);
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
async function scroll_back(places: ScrollToOptions[]): Promise<void>
{
    const page = opened.value;
    await nextTick();
    await settled();
    if(page === opened.value)
        scrollers().forEach((box, index) => { box?.scrollTo(places[index]); });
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
    //The router writes some characters of the query, e.g. the colon, in its own way: ask it for the url it will open
    const { path, query } = router.resolve(router.currentRoute.value.path + page_query(args));
    updating = router.resolve({ path, query }).fullPath;
    router.replace({ path, query });
}
