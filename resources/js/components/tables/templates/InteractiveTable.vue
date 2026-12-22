<script setup lang="ts">
import { ref, onMounted, onUnmounted } from 'vue';
import { useRoute } from 'vue-router';
import ItemSelection from './ItemSelection.vue';
import Pagination from './Pagination.vue';
import TableComponent from './TableComponent.vue';
import { cancel_requests } from '@/lib/api';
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
//Going back to the table shows again what was typed
const search = ref<string>(history.state?.search ?? '');

let clockHandle: ReturnType<typeof setTimeout> | undefined;

function TriggerUpdate()
{
    cancel_requests();//A late answer would mix its rows with the new ones
    data.value['rows'] = [];
    data.value['loading'] = true;  
    emit('update', data.value);
}

function onItemsChange(newitems: number)
{
    if(newitems != data.value['items'])
    {
        const offset = data.value['items'] * (data.value['page'] - 1) + 1;
        data.value['items'] = newitems;
        data.value['page'] = Math.ceil(offset/newitems);
        TriggerUpdate();
    }
}

function onShowChange(newshow: Show)
{
    if(newshow != data.value['show'])
    {
        data.value['show'] = newshow;
        data.value['page'] = 1;
        TriggerUpdate();
    }
}

function onFilterChange(event: Event)
{
    const str = (event.target as HTMLInputElement).value.toLowerCase();
    if(str != data.value['filter'])
    {
        data.value['filter'] = str;
        data.value['page'] = 1;
        clearTimeout(clockHandle);
        clockHandle = setTimeout(TriggerUpdate, 500);
        history.replaceState({ ...history.state, 'search': search.value }, '');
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
    if(params.show !== undefined)
        data.value['show'] = params.show;

    TriggerUpdate();
});

onUnmounted(() => { clearTimeout(clockHandle); });

</script>
<template>
<div>
    <div class="container mt-2">
        <div class="row">
            <div class="col">
                <item-selection :items="data.items" @itemsChange="onItemsChange"></item-selection>
            </div>
            <div class="col" v-if="props.hasShow">
                <div class="text-center">
                    <input type="radio" class="btn-check conquers-type" name="conquers-type" id="all" autocomplete="off" @click="onShowChange('all')" :checked="data.show==='all'">
                    <label class="btn btn-outline-primary cnqrs-type" for="all">all</label>

                    <input type="radio" class="btn-check conquers-type" name="conquers-type" id="gains" autocomplete="off" @click="onShowChange('gains')" :checked="data.show==='gains'">
                    <label class="btn btn-outline-success cnqrs-type ml-2" for="gains">gains</label>

                    <input type="radio" class="btn-check conquers-type" name="conquers-type" id="losses" autocomplete="off" @click="onShowChange('losses')" :checked="data.show==='losses'">
                    <label class="btn btn-outline-danger cnqrs-type ml-2" for="losses">losses</label>

                    <input v-if="props.hasInternals" type="radio" class="btn-check conquers-type" name="conquers-type" id="internals" autocomplete="off" @click="onShowChange('internals')" :checked="data.show==='internals'">
                    <label v-if="props.hasInternals" class="btn btn-outline-warning big-cnqrs-type ml-2" for="internals">internals</label>
                </div>
            </div>
            <div class="col" v-if="props.hasSearchbar">
                <div class="d-flex flex-row-reverse">
                    <button type="submit" class="btn btn-primary ml-2" @click="TriggerUpdate"><i class="fa fa-search" aria-hidden="true"></i></button>
                    <input type="search" v-model="search" :placeholder="props.searchBarHint" class="searchbar" @keyup="onFilterChange" style="width: 250px">
                </div>
            </div>
        </div>
    </div>

    <div class="container mt-1">
        <table-component :headers="headers" :rows="data.rows" :loading="data.loading"></table-component>
        <div v-if="!data.loading" class="row mb-2">
            <div v-if="props.hasDetails" class="col">
                <div class="disclaimer">
                    <a class="text-warning no-u"><span></span></a> Same as yesterday's max <br>
                    <a class="text-success no-u">&uarr;</a> Greater than yesterday's max <br>
                    <a class="text-danger no-u">&darr;</a> Less than yesterday's max <br>
                </div>
            </div>
            <div v-else-if="props.isHistory" class="col">* The number inside the parenthesis represents the difference between two records</div>
            <div class="col">
                <pagination :page="data.page" :total="data.total" @pageChange="onPageChange"></pagination>
            </div>
        </div>
    </div>
</div>
</template>