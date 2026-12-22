/** Arguments of a request or a page's url; an undefined one is written as 'undefined' */
export type QueryArgs = Record<string, string | number | undefined>;

/**
 * Parameters of a page's url
 * @note They're whatever the visitor typed: a numeric one is a string when it doesn't hold an integer, and the
 *  view and show can be unknown. Such values reach the API, which rejects them.
 */
export interface UrlParams
{
    id?: number | string;
    page?: number | string;
    items?: number | string;
    filter?: string;
    view?: string;
    show?: string;
}

/**
 * Builds an encoded query string from the given arguments
 * @param args Object containing the arguments to be encoded
 * @param skip Optional callback that returns true for the arguments that should be left out
 * @returns The encoded query string, prefixed with '?', or an empty string when no argument is left
 */
function query_string(args: QueryArgs, skip?: (name: string, value: string | number | undefined) => boolean): string
{
    const query = new URLSearchParams();
    for(const [name, value] of Object.entries(args))
    {
        if(skip && skip(name, value))
            continue;
        query.append(name, String(value));
    }
    const str = query.toString();
    return str === '' ? '' : '?' + str;
}

/**
 * Join the given url and arguments in new get like url
 * @param url The url of the endpoint that will handle the request
 * @param args Object containing the extra arguments to be appended on the url
 * @returns The newly created get like url with the arguments appended to it
 */
export function join(url: string, args: QueryArgs): string { return url + query_string(args, (_name, value) => value === ''); }

/**
 * Extracts get parameters from a given url
 * @param url The url (or just the query string) from which the get parameters will be extracted
 * @returns Returns an object containing the parameters
 * @note Only the id, page and items parameters are converted to numbers (when they hold an integer),
 *  every other value (e.g. filter, view, show) is kept as the string that was decoded from the url
 */
export function get_params(url: string): UrlParams
{
    const start = url.indexOf('?');
    const raw = start === -1 ? '' : url.substring(start + 1).split('#')[0];
    if(!raw)//No get params
        return { 'page': 1 };

    const numeric = ['id', 'page', 'items'];
    const obj: Record<string, string | number> = {};
    for(const [name, value] of new URLSearchParams(raw))
        obj[name] = numeric.includes(name) && /^\s*[+-]?\d+\s*$/.test(value) ? parseInt(value) : value;
    return obj;
}

/**
 * Extracts world from a given url
 * @param url The url from which the world will be extracted
 * @returns World name
 */
export function extract_world(url: string): string
{
    const start = url.indexOf('/', 9) + 1;
    const endindex = url.indexOf('/', start);
    const end = endindex === -1 ? url.length : endindex;
    return url.substring(start, end);
}

/**
 * Sets the url parameters for the given user input
 */
export function build_url_params(reqobj: QueryArgs): void
{
    const params = query_string(reqobj, (prop, value) =>
        //Ingore default values
        (prop === 'page' && value === 1 ) ||
        (prop === 'filter' && value === '') ||
        (prop === 'items' && value === 12) ||
        (prop === 'view' && value === 'overview') ||
        (prop === 'show' && value === 'all')
    );

    const fullurl = document.location.pathname + params;
    window.history.replaceState(null, '', fullurl);
}
