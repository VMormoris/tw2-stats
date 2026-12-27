import { format } from '@/lib/format';

/** A value at a unix like timestamp in miliseconds, which time() makes */
export interface Point { x: number; y: number; }

/** A value and the time it held: until the next record, or for an hour when the next one is missing */
export interface Step extends Point { to: number; joined: boolean; }

type Scale = (value: number) => number;

export const hour = 3600000;

/** Colors of the top 5, told apart by color blind people too */
export const palette = ['#b6baff', '#7c4dff', '#4aa3a0', '#f2dfa0', '#b34d86'];

/** Colors of the sections of a donut */
export const shares = ['#b6baff', '#5fbdb5', '#efce87', '#ff998b', '#91baf4', '#e7a9da'];

/** Turns hourly records into steps; a step isn't joined with the previous one when there is a gap between them */
export function steps(points: Point[]): Step[]
{
    const follows = (from?: Point, to?: Point) => !!from && !!to && to.x - from.x < 1.5 * hour;
    return points.map((point, index) => {
        const next = points[index + 1];
        return { ...point, 'to': next && follows(point, next) ? next.x : point.x + hour, 'joined': follows(points[index - 1], point) };
    });
}

/** Path of a line that goes through the steps */
export function line(data: Step[], x: Scale, y: Scale): string
{
    return data.map((step) => (step.joined ? `V${y(step.y)}` : `M${x(step.x)} ${y(step.y)}`) + `H${x(step.to)}`).join('');
}

/** Path of the steps alone, without what joins them */
export function flats(data: Step[], x: Scale, y: Scale): string
{
    return data.map((step) => `M${x(step.x)} ${y(step.y)}H${x(step.to)}`).join('');
}

/** Path of the area between the steps and a base */
export function area(data: Step[], x: Scale, y: Scale, base: number): string
{
    return data.map((step, index) => {
        const start = step.joined ? '' : `M${x(step.x)} ${base}`;
        const end = data[index + 1]?.joined ? '' : `V${base}Z`;
        return `${start}V${y(step.y)}H${x(step.to)}${end}`;
    }).join('');
}

/** Round values that cover the given ones; they start from zero unless that would flatten the graph */
export function ticks(values: number[]): number[]
{
    let min = Math.min(...values), max = Math.max(...values);
    if(min >= 0 && min < max / 2)
        min = 0;
    if(min === max)
    {
        const margin = Math.max(Math.round(max / 100), 1);
        min = Math.max(min - margin, 0);
        max += margin;
    }
    const raw = (max - min) / 4;
    const power = 10 ** Math.floor(Math.log10(raw));
    const step = Math.max([1, 2, 5, 10].find((size) => size * power >= raw)! * power, 1);
    const first = Math.floor(min / step), last = Math.ceil(max / step);
    return Array.from({ 'length': last - first + 1 }, (_, index) => (first + index) * step);
}

/** Short labels for ticks, e.g. 11.8M, or the whole numbers when short ones would hide their difference */
export function tickLabels(values: number[]): string[]
{
    const short = values.map((value) => value.toLocaleString('en-us', { 'notation': 'compact', 'maximumFractionDigits': 2 }));
    return new Set(short).size === values.length ? short : values.map(format);
}

/** A number with its sign, e.g. +1,200 */
export function signed(num: number): string { return (num > 0 ? '+' : '') + format(num); }

/** The class of the text that shows a change */
export function trend(num: number): string { return num > 0 ? 'text-success' : (num < 0 ? 'text-danger' : ''); }

/**
 * Turns a timestamp of the API into miliseconds. The API's have no time zone, so they're read and shown as UTC:
 * in the visitor's zone an hour would be missing, or be there twice, when the clocks change
 */
export function time(timestamp: string): number { return Date.parse(`${timestamp.replace(' ', 'T')}Z`); }

const locale = 'en-GB';
const timeZone = 'UTC';
export function dayLabel(timestamp: number): string { return new Date(timestamp).toLocaleDateString(locale, { timeZone, 'day': 'numeric', 'month': 'short' }); }
/** The days from one timestamp to another, e.g. 15–18 Nov, or one day when they are the same */
export function daysLabel(from: number, to: number): string
{
    return new Intl.DateTimeFormat(locale, { timeZone, 'day': 'numeric', 'month': 'short' }).formatRange(from, to);
}
/** The full date, and the time, as the tables show them */
export function dateLabel(timestamp: number): string { return new Date(timestamp).toISOString().slice(0, 10); }
export function hourLabel(timestamp: number): string { return new Date(timestamp).toISOString().slice(0, 16).replace('T', ' '); }
