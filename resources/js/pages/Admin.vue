<script setup lang="ts">
import { csrf } from '@/lib/form';
</script>

<template>
<section class="page">
    <h1>Admin</h1>
    <form method="post" action="/logout">
        <input type="hidden" name="_token" :value="csrf">
        <button>Sign out</button>
    </form>
</section>
</template>
