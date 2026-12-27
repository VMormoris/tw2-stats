/**
 * Responses of the API, as the services in app/Services build them
 */

export type Endpoint = 'tribe' | 'player' | 'village';
export type Leaderboards = 'tribes' | 'players' | 'villages';
export type View = 'overview' | 'history' | 'conquers' | 'stats' | 'members' | 'villages' | 'changes';
export type Show = 'all' | 'gains' | 'losses' | 'internals';
/** Gains or losses, versus tribes or players */
export type Spec = 'gvt' | 'lvt' | 'gvp' | 'lvp';
export type WinCondition = 'Domination' | 'VP';

/** One page of a list; Laravel's paginator sends more fields, which the pages don't use */
export interface Paged<T>
{
    total: number;
    data: T[];
}

/** Values that tribes and players have at any point in time; vp is null when the game didn't give it, as for tribe 0 */
interface Stats
{
    points: number;
    villages: number;
    offbash: number;
    defbash: number;
    totalbash: number;
    rankno: number;
    vp: number | null;
}

/** Yesterday's best values of a tribe or a player */
interface YesterdayStats
{
    id: number;
    oldrank: number;
    oldpoints: number;
    oldvillages: number;
    oldoffbash: number;
    olddefbash: number;
    oldtotalbash: number;
    oldvp: number | null;
}

/** A page of tribes or players, with yesterday's values of the ones that had any */
export interface Compared<T, Y extends YesterdayStats = YesterdayStats> extends Paged<T>
{
    details: Y[];
}

//Leaderboards

export interface TribeRow extends Stats
{
    id: number;
    name: string;
    tag: string;
    members: number;
}

export interface TribeYesterday extends YesterdayStats { oldmembers: number; }

export interface PlayerRow extends Stats
{
    id: number;
    name: string | null;
    tid: number;
    tname: string;
}

export type PlayerYesterday = YesterdayStats;

/** Lists of one tribe or player leave out the names that are its own; a village's list leaves out its id */
export interface ConquerRow
{
    vid?: number;
    /** The village's name when it was taken */
    name: string;
    /** The village's name now, missing from its own conquers */
    vname?: string;
    x: number;
    y: number;
    prevpid: number;
    'old owner'?: string | null;
    nextpid: number;
    'new owner'?: string | null;
    prevtid: number;
    'old tribe'?: string;
    nexttid: number;
    'new tribe'?: string;
    points: number;
    timestamp: string;
}

//Views of a tribe, player or village

/** The name view of a tribe, player or village */
export interface Named { name: string | null; }

/** Holds only the requested kind of conquers, a Show */
export type ConquersByShow = Record<string, Paged<ConquerRow> | undefined>;

export interface TribeHistoryRow extends Stats
{
    members: number;
    timestamp: string;
}

export interface PlayerHistoryRow extends Stats
{
    tid: number;
    'new tribe': string;
    timestamp: string;
}

export interface VillageHistoryRow
{
    name: string;
    x: number;
    y: number;
    pid: number;
    owner: string | null;
    points: number;
    timestamp: string;
}

export interface MemberRow extends Stats
{
    id: number;
    name: string | null;
}

export interface VillageRow
{
    id: number;
    name: string;
    x: number;
    y: number;
    points: number;
    provname: string | null;
}

export interface MemberChangeRow extends Stats
{
    pid: number;
    player: string | null;
    nexttid: number;
    'new tribe': string;
    timestamp: string;
}

export interface TribeChangeRow extends Stats
{
    prevtid: number;
    'old tribe': string;
    nexttid: number;
    'new tribe': string;
    timestamp: string;
}

/** The gains rows have gains and the losses rows have losses */
export interface StatsRow
{
    num: number;
    id: number;
    name: string | null;
    gains?: number;
    losses?: number;
}

/** Holds only the requested spec, or how many villages were barbarian */
export type StatsBySpec = Partial<Record<Spec, StatsRow[]> & { barbarians: number }>;

//Overviews

export interface GraphsData
{
    general: (Omit<Stats, 'villages' | 'vp'> & { timestamp: string })[];
    villages: { villages: number; timestamp: string }[];
}

export interface TribeOverview
{
    details: Stats & {
        name: string;
        members: number;
        tchanges: number;
        conquers: { all: number; gains: number; losses: number; internals: number };
    };
    graphs_data: GraphsData;
}

export interface PlayerOverview
{
    details: Stats & {
        name: string | null;
        tid: number;
        tname: string;
        tchanges: number;
        conquers: { gains: number; losses: number };
    };
    graphs_data: GraphsData;
}

export interface VillageOverview
{
    details: VillageRow & {
        pid: number;
        owner: string | null;
        conquers: number;
    };
    graphs_data: { points: number; timestamp: string }[];
}

//World

export interface WorldDirectory
{
    worlds: {
        wid: string;
        name: string;
        server: string;
        finished: boolean;
        players: number;
        /** Players with points, null when the world has no players to count */
        active: number | null;
        tribes: number;
        villages: number;
    }[];
}

export interface WorldOverview
{
    world: {
        name: string;
        win_condition: WinCondition;
        win_ammount: number;
        tribes: number;
        players: number;
        villages: number;
        start: string;
        end: string | null;
    };
}

interface TopRow
{
    rankno: number;
    id: number;
    name: string | null;
    points: number;
    villages: number;
    vp: number | null;
}

export interface TopFive<T extends TopRow>
{
    top5: T[];
    history: { id: number; rankno: number; timestamp: string }[];
    /** Villages owned by the top 10 tribes */
    count: number;
}

export type TopTribes = TopFive<TopRow & { members: number }>;
export type TopPlayers = TopFive<TopRow>;

export interface LatestConquers
{
    top5: (Omit<ConquerRow, 'name' | 'vname' | 'points'> & { vname: string })[];
}
