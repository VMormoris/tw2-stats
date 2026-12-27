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
