<script setup lang="ts">
import LoadingSpinner from '../../layout/LoadingSpinner.vue';

const props = defineProps<{ columns: number }>();
</script>

<template>
<tr>
    <td :colspan="props.columns"><loading-spinner></loading-spinner></td>
</tr>
</template>
