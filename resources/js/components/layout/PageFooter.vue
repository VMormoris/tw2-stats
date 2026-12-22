<script setup lang="ts">
import PageLink from '../navigation/PageLink.vue';
</script>

<template>
<footer class="footer mt-auto bg-dark">
    <div class="container py-2">
        <div class="row lh-37">
            <div class="col">
                <a class="white no-u" href="https://www.apache.org/licenses/LICENSE-2.0">Copyright © 2022  tw2-stats</a><a class="white no-u">, </a><page-link class="white" to="/privacy">Privacy Policy</page-link>
            </div>
            <div class="col">
                <div class="d-flex flex-row-reverse">
                    <em><a class="white ml-2 no-u"> and </a><a class="white" href="https://github.com/VMormoris/tw2-stats/blob/main/tools.md">others</a></em>
                    <!-- Fork Awesome -->
                    <a class="white" href="https://forkaweso.me/Fork-Awesome/">
                        <i class="fa fa-fork-awesome" aria-hidden="true"></i>
                    </a>
                    <!-- Bootstrap Icon -->
                    <a href="https://getbootstrap.com/">
                        <i class="fa fa-bootstrap" aria-hidden="true"></i>
                    </a>
                    <!-- Vue Icon -->
                    <a href="https://vuejs.org/">
                        <svg  class="icon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 196.32 170.02">
                            <path fill="#42b883" d="M120.83 0L98.16 39.26 75.49 0H0l98.16 170.02L196.32 0h-75.49z"/>
                            <path fill="#35495e" d="M120.83 0L98.16 39.26 75.49 0H39.26l58.9 102.01L157.06 0h-36.23z"/>
                        </svg>
                    </a>
                    <!-- Laravel Icon -->
                    <a href="https://laravel.com/">
                        <i class="fa fa-laravel" aria-hidden="true"></i>
                    </a>
                    <!-- PostgreSQL Icon -->
                    <a class="ml-2" href="https://www.postgresql.org/">
                        <i class="fa fa-postgresql" aria-hidden="true"></i>
                    </a>
                    <em><a class="white no-u">Build using:</a></em>
                </div>
            </div>
        </div>
    </div>
</footer>
</template>
