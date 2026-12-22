<script setup lang="ts">
import { useRoute } from 'vue-router';
import PageLink from '../navigation/PageLink.vue';

const route = useRoute();
const page = route.meta.page;
//The pages without a world link to the first one
const world = String(route.params.world ?? 'en69');
const lists = ['Tribes', 'Players', 'Villages'];
</script>

<template>
<!-- Responsive navbar-->
<nav class="navbar navbar-expand-lg navbar-dark bg-dark">
    <div class="container">
        <page-link to="/"><img src="/images/logo_small.png" alt="logo"></page-link>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarSupportedContent" aria-controls="navbarSupportedContent" aria-expanded="false" aria-label="Toggle navigation"><span class="navbar-toggler-icon"></span></button>
        <div class="collapse navbar-collapse" id="navbarSupportedContent">
            <ul class="navbar-nav ms-auto mb-2 mb-lg-0">
                <li class="nav-item">
                    <a v-if="page === 'Home'" class="nav-link active" aria-current="page" href="#">Home</a>
                    <page-link v-else-if="page === 'privacy'" class="nav-link active" aria-current="page" to="/">Home</page-link>
                    <page-link v-else class="nav-link" to="/">Home</page-link>
                </li>
                <li class="nav-item">
                    <a v-if="route.name === 'world'" class="nav-link active" aria-current="page" href="#">{{ world }}</a>
                    <page-link v-else class="nav-link" :to="`/${world}`">{{ world }}</page-link>
                </li>
                <li v-for="list in lists" :key="list" class="nav-item">
                    <page-link v-if="page !== list" class="nav-link" :to="`/${world}/${list.toLowerCase()}`">{{ list }}</page-link>
                    <page-link v-else-if="route.meta.entity" class="nav-link active" aria-current="page" :to="`/${world}/${list.toLowerCase()}`">{{ list }}</page-link>
                    <a v-else class="nav-link active" aria-current="page" href="#">{{ list }}</a>
                </li>
            </ul>
        </div>
        <div class="navbar-end">
            <a href="https://discord.gg/vxZbCrShaP">
                <i class="fa fa-discord-alt nav-fa" aria-hidden="true"></i>
            </a>
            <a href="https://github.com/VMormoris/tw2-stats">
                <i class="fa fa-github nav-fa" aria-hidden="true"></i>
            </a>
        </div>
    </div>
</nav>
</template>
