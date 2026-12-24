<script setup lang="ts">
const icons = {
    'home': 'M2 11 12 3l10 8M4.5 9v12h5v-8h5v8h5V9',
    'stats': 'M3 3v18h18M8 16v-5m5 5V4m5 12V8',
    'panel': 'M4 4h16a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2ZM9 4v16',
    'arrow': 'M3 12h17m-7-7 7 7-7 7',
    'external': 'M5 19 19 5M7 5h12v12'
};

const props = defineProps<{ name: keyof typeof icons }>();
</script>

<template>
<svg viewBox="0 0 24 24" aria-hidden="true"><path :d="icons[props.name]"/></svg>
</template>
