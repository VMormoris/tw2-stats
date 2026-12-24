import { nextTick, ref } from 'vue';
import { join, type QueryArgs } from '@/lib/query';

/** Requests of the open page that aren't answered yet, and whether each one is about the page itself */
const pending = new Map<XMLHttpRequest, boolean>();

/** Requests of the open page that failed: what sends each one again, and whether it's about the page itself */
let failures: { again: () => void; about: boolean }[] = [];

/** Whether something that the open page needs couldn't be loaded, once there is nothing left to wait for */
export const failed = ref(false);

/** Whether what the open page shows doesn't exist, according to the API */
export const missing = ref(false);

/**
 * Performs a get request with the specified arguments
 * @param url The url of the endpoint that will handle the request
 * @param args Arguments for the request
 * @param callback Function to handle the response, it isn't called when the request fails
 * @param about Whether it asks what the page is about: only leaving the page cancels it, and a 422 is an id that
 *  nothing can have
 * @warning This function is meant to be use for our API and so it assumes that the response is a json object
 *  of the type the caller asks for
 */
export function GET<T>(url: string, args: QueryArgs, callback: (response: T) => void, about = false): void
{
    const req = new XMLHttpRequest();
    req.responseType = 'json';
    req.onreadystatechange = () => {
        if(req.readyState !== 4)
            return;
        pending.delete(req);
        if(req.status === 200 || req.status === 204)
            callback(req.response);
        else if(req.status === 404 || (about && req.status === 422))
            missing.value = true;
        else
            failures.push({ 'again': () => { GET(url, args, callback, about); }, about });
        failed.value = failures.length > 0 && pending.size === 0;
    };

    pending.set(req, about);
    req.open('get', join(url, args), true);
    req.send();
}

/** Requests of ask() that are on their way */
const asked = new Set<AbortController>();

/**
 * Performs a get request that the page handles on its own, failures included
 * @returns The response's status, 0 when there was none, and its json object when the request succeeded
 */
export async function ask<T>(url: string, args: QueryArgs): Promise<{ status: number; data?: T }>
{
    const controller = new AbortController();
    asked.add(controller);
    try
    {
        const resp = await fetch(join(url, args), { 'signal': controller.signal });
        return { status: resp.status, data: resp.ok ? await resp.json() : undefined };
    }
    catch
    {
        return { status: 0 };
    }
    finally
    {
        asked.delete(controller);
    }
}

/** Loads again what couldn't be loaded */
export function retry(): void
{
    failed.value = false;
    failures.splice(0).forEach(({ again }) => { again(); });
}

/**
 * Cancels the open page's requests; their callbacks aren't called
 * @param leaving Whether the visitor leaves the page, instead of asking for other rows
 */
export function cancel_requests(leaving = false): void
{
    pending.forEach((about, req) => {
        if(about && !leaving)
            return;
        req.onreadystatechange = null;//An aborted request isn't a failed one
        req.abort();
        pending.delete(req);
    });
    if(leaving)
    {
        asked.forEach((controller) => { controller.abort(); });
        asked.clear();
    }
    failures = failures.filter(({ about }) => about && !leaving);
    failed.value = false;
}

/** Waits until the open page has its answers and shows them */
export async function settled(): Promise<void>
{
    while(pending.size > 0 || asked.size > 0)
        await new Promise(requestAnimationFrame);
    await nextTick();
}
