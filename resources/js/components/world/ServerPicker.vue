<!-- Picks one of the game's servers, or all of them (an empty string) -->
<script setup lang="ts">
import DropDown from '../navigation/DropDown.vue';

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
<drop-down class="server-picker" :label="`Game server: ${name(server)}`">
    <template #toggle><span aria-hidden="true">{{ flag(server) }}</span> {{ name(server) }}</template>
    <button v-for="code in ['', ...props.servers]" :key="code" type="button" class="dropdown-item"
        :aria-current="code === server ? 'true' : undefined" @click="server = code">
        <span aria-hidden="true">{{ flag(code) }}</span> {{ name(code) }}
    </button>
</drop-down>
</template>
