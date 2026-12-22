<script setup lang="ts">
import { RouterView } from 'vue-router';
import NavBar from './NavBar.vue';
import PageFooter from './PageFooter.vue';
</script>

<template>
<nav-bar></nav-bar>
<router-view></router-view>
<page-footer></page-footer>
</template>
