import { format } from '@/lib/format';
import type { Piece } from '@/types/table';

const same: Piece = { 'text': '', 'style': 'text-warning no-u', 'dash': true };
const increase: Piece = { 'text': '\u2191', 'style': 'text-success no-u' };
const decrease: Piece = { 'text': '\u2193', 'style': 'text-danger no-u' };

/**
 * Creates a link to a page of the site
 * @param to The page's url
 * @param text What the link says
 * @param name Name of the tribe, player or village that the page is about, when it's known
 */
export function link(to: string, text: string | number | null | undefined, name?: string | null): Piece { return { 'text': String(text), 'to': to, 'name': name ?? undefined }; }

/** Creates a link to the page of a tribe, player or village, that says its name */
export function named(to: string, name: string | null | undefined): Piece { return link(to, name, name); }

/**
 * Creates a cell that shows how a value compares with yesterday's best
 * @param text The value as it's shown
 * @param old Yesterday's best, missing when there is nothing to be compared against
 * @param current The value
 */
export function compared(text: string | Piece, old: number | null | undefined, current: number | null): (string | Piece)[]
{
    const mark = old == null || current === null || old === current ? same : (old < current ? increase : decrease);
    return typeof text === 'string' ? [text + ' ', mark] : [text, ' ', mark];
}

/** Like compared, for ranks: a smaller one is an increase */
export function comparedRank(text: string, old: number | null | undefined, current: number): (string | Piece)[]
{
    return old == null ? compared(text, old, current) : compared(text, -old, -current);
}

/**
 * Creates a cell with a value of a history record and its difference from the previous (older) one
 * @param value The record's value
 * @param previous The older record's value, undefined when there is no older record
 */
export function changed(value: number | null, previous: number | null | undefined): Piece[]
{
    const text: Piece = { 'text': format(value) };
    if(previous === undefined)
        return [text];
    const offset = (value ?? 0) - (previous ?? 0);
    if(offset > 0)
        return [text, { 'text': `(+${format(offset)})`, 'style': 'text-success' }];
    if(offset < 0)
        return [text, { 'text': `(${format(offset)})`, 'style': 'text-danger' }];
    return [text, { 'text': '(=0)', 'style': 'text-warning' }];
}
