import { nextTick, ref } from 'vue';
import { join, type QueryArgs } from '@/lib/query';

/** Requests of the open page that aren't answered yet */
const pending = new Set<XMLHttpRequest>();

/** Sends again each request of the open page that failed */
const failures: (() => void)[] = [];

/** Whether something that the open page needs couldn't be loaded, once there is nothing left to wait for */
export const failed = ref(false);

/** Whether what the open page shows doesn't exist, according to the API */
export const missing = ref(false);

/**
 * Performs a get request with the specified arguments
 * @param url The url of the endpoint that will handle the request
 * @param args Arguments for the request
 * @param callback Function to handle the response, it isn't called when the request fails
 * @warning This function is meant to be use for our API and so it assumes that the response is a json object
 *  of the type the caller asks for
 */
export function GET<T>(url: string, args: QueryArgs, callback: (response: T) => void): void
{
    const req = new XMLHttpRequest();
    req.responseType = 'json';
    req.onreadystatechange = () => {
        if(req.readyState !== 4)
            return;
        pending.delete(req);
        if(req.status === 200 || req.status === 204)
            callback(req.response);
        else if(req.status === 404)
            missing.value = true;
        else
            failures.push(() => { GET(url, args, callback); });
        failed.value = failures.length > 0 && pending.size === 0;
    };

    pending.add(req);
    req.open('get', join(url, args), true);
    req.send();
}

/**
 * Performs a get request before a page opens, so the page can't cancel it
 * @returns The response's status, 0 when there was none, and its json object when the request succeeded
 */
export async function ask<T>(url: string, args: QueryArgs): Promise<{ status: number; data?: T }>
{
    try
    {
        const resp = await fetch(join(url, args));
        return { status: resp.status, data: resp.ok ? await resp.json() : undefined };
    }
    catch
    {
        return { status: 0 };
    }
}

/**
 * Shows that the page couldn't be loaded
 * @param again What loads it when the visitor tries again
 */
export function fail(again: () => void): void
{
    failures.push(again);
    failed.value = true;
}

/** Loads again what couldn't be loaded */
export function retry(): void
{
    failed.value = false;
    failures.splice(0).forEach((again) => { again(); });
}

/** Cancels the open page's requests; their callbacks aren't called */
export function cancel_requests(): void
{
    pending.forEach((req) => {
        req.onreadystatechange = null;//An aborted request isn't a failed one
        req.abort();
    });
    pending.clear();
    failures.length = 0;
    failed.value = false;
}

/** Waits until the open page has its answers and shows them */
export async function settled(): Promise<void>
{
    while(pending.size > 0)
        await new Promise(requestAnimationFrame);
    await nextTick();
}
