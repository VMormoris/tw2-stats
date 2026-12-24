<script setup lang="ts">
import { computed } from 'vue';
import PageLink from '../../navigation/PageLink.vue';
import type { Cell } from '@/types/table';

const props = defineProps<{ cell: Cell }>();
const pieces = computed(() => Array.isArray(props.cell) ? props.cell : [props.cell]);
</script>

<template>
    <template v-for="(piece, index) in pieces" :key="index">
        <template v-if="piece === null || typeof piece !== 'object'">{{ piece }}</template>
        <page-link v-else-if="piece.to" :to="piece.to" :name="piece.name">{{ piece.text }}</page-link>
        <b v-else-if="piece.bold && !piece.style">{{ piece.text }}</b>
        <b v-else-if="piece.bold"><a :class="piece.style">{{ piece.text }}</a></b>
        <a v-else-if="piece.dash" :class="piece.style"><span></span></a>
        <a v-else-if="piece.style" :class="piece.style">{{ piece.text }}</a>
        <a v-else>{{ piece.text }}</a>
    </template>
</template>
