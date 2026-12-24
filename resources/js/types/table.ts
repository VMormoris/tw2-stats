/** A piece of a cell's text that links to a page of the site or is styled */
export interface Piece
{
    text: string;
    /** Page it links to */
    to?: string;
    /** Name of the tribe, player or village that the page is about */
    name?: string;
    /** CSS classes */
    style?: string;
    bold?: boolean;
    /** Shows a dash, drawn with CSS, instead of the text */
    dash?: boolean;
}

export type Cell = string | number | null | undefined | Piece | (string | Piece)[];

/** Cells of a table's row by column, in the order they're shown */
export type Row = Record<string, Cell>;

/** What an interactive table shows; its owner fills in the rows and the total number of pages */
export interface TableState
{
    page: number;
    items: number;
    filter: string;
    show: string;
    rows: Row[];
    total: number;
    loading: boolean;
}
