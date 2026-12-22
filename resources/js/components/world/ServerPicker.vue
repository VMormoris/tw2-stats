<!-- Picks one of the game's servers, or all of them (an empty string) -->
<script setup lang="ts">
const props = defineProps<{ servers: string[] }>();
const server = defineModel<string>({ required: true });

//The same ones as in the game, where the russian server has a peace sign
const flags: Record<string, string> = {
    '': '🌐', 'beta': '🧪',
    'br': '🇧🇷', 'cz': '🇨🇿', 'de': '🇩🇪', 'en': '🇬🇧', 'es': '🇪🇸', 'fr': '🇫🇷',
    'gr': '🇬🇷', 'hu': '🇭🇺', 'it': '🇮🇹', 'nl': '🇳🇱', 'pl': '🇵🇱', 'pt': '🇵🇹',
    'ro': '🇷🇴', 'ru': '🇷🇺', 'sk': '🇸🇰', 'tr': '🇹🇷', 'us': '🇺🇸'
};

const flag = (code: string) => flags[code] ?? '🏳️';
const name = (code: string) => code === '' ? 'All servers' : code.toUpperCase();
</script>

<template>
<div class="dropdown server-picker">
    <button type="button" class="dropdown-toggle" data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false" :aria-label="`Game server: ${name(server)}`">
        <span aria-hidden="true">{{ flag(server) }}</span> {{ name(server) }}
    </button>
    <div class="dropdown-menu">
        <button v-for="code in ['', ...props.servers]" :key="code" type="button" class="dropdown-item"
            :aria-current="code === server ? 'true' : undefined" @click="server = code">
            <span aria-hidden="true">{{ flag(code) }}</span> {{ name(code) }}
        </button>
    </div>
</div>
</template>
