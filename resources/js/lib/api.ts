import { join, type QueryArgs } from '@/lib/query';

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
        if(req.readyState === 4 && (req.status === 200 || req.status === 204))
            callback(req.response);
    };

    req.open('get', join(url, args), true);
    req.send();
}
