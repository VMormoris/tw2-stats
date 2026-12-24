<script setup lang="ts">
import { computed, ref, onMounted, onUnmounted } from 'vue';
import { useRoute } from 'vue-router';
import SelectList from '../../navigation/SelectList.vue';
import ItemSelection from './ItemSelection.vue';
import Pagination from './Pagination.vue';
import TableComponent from './TableComponent.vue';
import { cancel_requests, failed } from '@/lib/api';
import { formalize } from '@/lib/format';
import { get_params } from '@/lib/query';
import type { Show } from '@/types/api';
import type { TableState } from '@/types/table';

const props = withDefaults(defineProps<{
    headers: string[];
    hasSearchbar?: boolean;
    hasShow?: boolean;
    hasInternals?: boolean;
    hasDetails?: boolean;
    isHistory?: boolean;
    searchBarHint?: string;
}>(), { hasSearchbar: true, searchBarHint: '' });

const emit = defineEmits<{ update: [state: TableState] }>();

const data = ref<TableState>({
    'page': 1,
    'items': 12,
    'filter': '',
    'show': 'all',
    'rows': [],
    'total': 0,
    'loading': true
});

const route = useRoute();
/** What is in the search bar */
const search = ref('');

const shows: Show[] = props.hasInternals ? ['all', 'gains', 'losses', 'internals'] : ['all', 'gains', 'losses'];

/** Rows of the skeleton. The visitor may have typed any number in the url */
const expected = computed(() => Math.min(Math.max(Math.trunc(data.value['items']) || 12, 1), 100));

let clockHandle: ReturnType<typeof setTimeout> | undefined;

/** Leaves the skeleton until the next rows load */
function Clear()
{
    clearTimeout(clockHandle);
    cancel_requests();//A late answer would mix its rows with the new ones
    data.value['rows'] = [];
    data.value['loading'] = true;
}

function TriggerUpdate()
{
    Clear();
    emit('update', data.value);
}

function onItemsChange(newitems: number)
{
    if(newitems != data.value['items'])
    {
        const offset = data.value['items'] * (data.value['page'] - 1) + 1;
        data.value['items'] = newitems;
        data.value['total'] = 0;
        data.value['page'] = Math.ceil(offset/newitems);
        TriggerUpdate();
    }
}

function onShowChange(newshow: Show)
{
    if(newshow != data.value['show'])
    {
        data.value['show'] = newshow;
        data.value['total'] = 0;
        data.value['page'] = 1;
        TriggerUpdate();
    }
}

function onFilterChange(event: Event)
{
    history.replaceState({ ...history.state, 'search': search.value }, '');
    const typed = (event.target as HTMLInputElement).value.toLowerCase();
    const str = typed.trim().length < 3 ? '' : typed;//Shorter ones match almost everything
    if(str != data.value['filter'])
    {
        data.value['filter'] = str;
        data.value['page'] = 1;
        data.value['total'] = 0;//The old pages aren't of these results
        Clear();
        clockHandle = setTimeout(TriggerUpdate, 500);
    }
}

function onPageChange(newpage: number)
{
    if(newpage != data.value['page'])
    {
        data.value['page'] = newpage;
        TriggerUpdate();
    }
}

onMounted(() => {
    //Check arguments and set the apropriate value if needed it. The API rejects NaN, like it does what the visitor typed
    const params = get_params(route.fullPath);
    if(params.page !== undefined && params.page !== '')
        data.value['page'] = typeof params.page === 'number' ? params.page : NaN;
    if(params.items !== undefined && params.items !== '')
        data.value['items'] = typeof params.items === 'number' ? params.items : NaN;
    if(params.filter !== undefined)
        data.value['filter'] = params.filter;
    //What was typed is as the visitor wrote it, the url has it in lower case
    const typed: string = history.state?.search ?? '';
    search.value = typed.toLowerCase() === data.value['filter'] ? typed : data.value['filter'];
    if(params.show)
        data.value['show'] = params.show;

    TriggerUpdate();
});

onUnmounted(() => { clearTimeout(clockHandle); });

</script>

<template>
<div class="table-controls" :class="{ 'conquest-controls': props.hasShow }">
    <div>
        <item-selection :items="data.items" @itemsChange="onItemsChange"></item-selection>
    </div>
    <div v-if="props.hasShow">
        <div class="choices" role="group" aria-label="Conquest type">
            <template v-for="show in shows" :key="show">
                <input type="radio" class="btn-check" name="conquers-type" :id="show" autocomplete="off" @click="onShowChange(show)" :checked="data.show === show">
                <label class="btn" :class="`show-${show}`" :for="show">{{ show }}</label>
            </template>
        </div>
        <!-- Replaces the buttons on narrow screens -->
        <select-list label="Conquest type" :value="data.show" :options="shows.map((show) => ({ 'value': show, 'text': show === 'all' ? 'All types' : formalize(show) }))" @change="onShowChange($event as Show)"></select-list>
    </div>
    <div class="search-control" v-if="props.hasSearchbar">
        <div class="table-search">
            <button type="submit" aria-label="Search" @click="TriggerUpdate"><i class="fa fa-search" aria-hidden="true"></i></button>
            <input type="search" v-model="search" maxlength="49" :placeholder="props.searchBarHint" :aria-label="props.searchBarHint" class="searchbar" @input="onFilterChange">
        </div>
    </div>
</div>

<table-component :headers="headers" :rows="data.rows" :loading="data.loading" :items="expected" :empty="data.filter ? 'No results' : undefined"></table-component>
<div v-if="!data.loading || data.total || !failed" class="table-notes">
    <div v-if="props.hasDetails">
        <span class="text-warning"><span></span></span> Same as yesterday's max <br>
        <span class="text-success">&uarr;</span> Greater than yesterday's max <br>
        <span class="text-danger">&darr;</span> Less than yesterday's max <br>
    </div>
    <div v-else-if="props.isHistory">* The number inside the parenthesis represents the difference between two records</div>
    <pagination v-if="data.total || data.loading" :page="data.page" :total="data.total" @pageChange="onPageChange"></pagination>
</div>
</template>
