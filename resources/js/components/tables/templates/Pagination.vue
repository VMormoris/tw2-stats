<script setup lang="ts">
import { ref, onMounted, watch } from 'vue';
import { format } from '@/lib/format';

const props = defineProps<{
    page: number;
    total: number;//Zero while it's loading
}>();
defineEmits<{ pageChange: [page: number] }>();

/** A page's button; the dots in between have no page to go to */
interface Button { txt: number | '...'; flag: boolean; active: boolean; }

const continues: Button = { 'txt': '...', 'flag': false, 'active': false };

const leftArrow = ref(false);
const rightArrow = ref(false);

const pages = ref<Button[]>([ continues ]);

onMounted(() => { UpdateComponent(); });
watch(props, () => { UpdateComponent(); });

function UpdateComponent()
{
    if(props.total == 0 || props.page == 0)
        return;
    
    leftArrow.value = props.page != 1;
    rightArrow.value = props.page != props.total;

    pages.value = [{ 'txt': 1, 'flag': props.page != 1, 'active': props.page == 1 }];
    if(props.page - 2 > 2)
        pages.value.push(continues);
    for(let i = props.page - 2; i <= props.page + 2; i++)
    {
        if( i <= 1 || i >= props.total)
            continue;
        pages.value.push({ 'txt': i, 'flag': props.page != i, 'active': i == props.page });
    }
    if(props.page + 2 < props.total - 1)
        pages.value.push(continues)
    if(props.total > 1)
        pages.value.push({ 'txt': props.total, 'flag': props.page != props.total, 'active': props.total == props.page });
}


</script>

<template>
    <nav aria-label="Pagination">
        <ul v-if="!props.total" class="pagination loading" aria-hidden="true">
            <li v-for="button in 7" :key="button" class="page-link skeleton"></li>
        </ul>
        <ul v-else class="pagination pages">
            <li :class="leftArrow ? 'page-item' : 'page-item disabled'">
                <button type="button" class="page-link" :disabled="!leftArrow" @click="$emit('pageChange', props.page-1)">
                    <span>{{'\u00AB'}}</span>
                    <span class="sr-only">Previous</span>
                </button>
            </li>
            <li v-for="page, index in pages" :key="index"
                :class="page.active ? 'page-item active' : (page.flag ? 'page-item' : 'page-item disabled')">
                <button type="button" class="page-link" :disabled="!page.flag" @click="page.txt !== '...' && $emit('pageChange', page.txt)">
                    {{ page.txt === '...' ? page.txt : format(page.txt) }}
                </button>
            </li>
            <li :class="rightArrow ? 'page-item' : 'page-item disabled'">
                <button type="button" class="page-link" :disabled="!rightArrow" @click="$emit('pageChange', props.page+1)">
                    <span>{{'\u00BB'}}</span>
                    <span class="sr-only">Next</span>
                </button>
            </li>
        </ul>
    </nav>
</template>
