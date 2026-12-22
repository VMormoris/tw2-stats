/** Cells of a table's row by column, in the order they're shown; they can hold html */
export type Row = Record<string, string | number | null | undefined>;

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
