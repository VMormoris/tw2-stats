/**
 * Format a number to a human friendly form
 * @param num Number to be formatted, null when it isn't known
 * @returns String containing the number in a human friendly form, empty when it isn't known
 */
export function format(num: number | null): string { return num === null ? '' : num.toLocaleString('en-us'); }

/**
 * Transforms a given string to it's formal equivalent. It basically Capitalizes
 *  the first letter of the string.
 * @param str String to be formalized
 * @returns The formal equivalent string
 */
export function formalize(str: string): string { return str.charAt(0).toUpperCase() + str.substring(1); }

/**
 * Creates a date label base on the given timestamp
 * @param timestamp Unix like timestamp in miliseconds
 * @returns Two string in an array containg the date and time respectively
 */
export function createDateLabel(timestamp: number): [string, string]
{
    const pad = (num: number) => String(num).padStart(2, '0');
    const date = new Date(timestamp);
    return [
        `${pad(date.getDate())}/${pad(date.getMonth() + 1)}/${date.getFullYear()}`,
        `${pad(date.getHours())}:${pad(date.getMinutes())}:${pad(date.getSeconds())}`
    ];
}

/**
 * Creates a human readable string represantation for the given timestamp
 * @param timestamp Unix like timestamp in miliseconds
 * @return The date that was represented by the timestamp in human readable form
 */
export function asString(timestamp: number): string { return createDateLabel(timestamp).join(' '); }
