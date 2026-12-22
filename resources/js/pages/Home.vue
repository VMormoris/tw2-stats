<script setup lang="ts">
import BarsLogo from '../components/layout/BarsLogo.vue';
import PageLink from '../components/navigation/PageLink.vue';
</script>

<template>
<section class="home">
    <div>
        <h1>A statistics tool for Tribal Wars 2</h1>
        <p>tw2-stats is an open source tool that provides statistics for the online browser game "Tribal Wars 2".</p>
        <p>The tool is still under development. You can browse the worlds it has so far in <page-link to="/worlds">World Statistics</page-link>. I aim to add more worlds in the future. Just be patient because I'm working alone while also being a full time student.</p>
        <p>I would really appreciate your feedback, ideas and contributions so feel free to checkout:</p>
        <div class="home-links">
            <a class="primary" href="https://discord.gg/vxZbCrShaP">Join our Chat <i class="fa fa-discord-alt" aria-hidden="true"></i></a>
            <a href="https://github.com/VMormoris/tw2-stats">Source Code <i class="fa fa-github" aria-hidden="true"></i></a>
        </div>
    </div>
    <div class="home-logo"><bars-logo></bars-logo></div>
</section>
</template>
