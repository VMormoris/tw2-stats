<!-- Button that opens a menu under it. The items of the menu have the class dropdown-item -->
<script setup lang="ts">
import { nextTick, onMounted, onUnmounted, ref, useTemplateRef } from 'vue';

const props = defineProps<{
    toggleClass?: string;
    label?: string;//Of the button, when its text isn't enough
}>();

const opened = ref(false);
const box = useTemplateRef('box');
const toggle = useTemplateRef('toggle');
const menu = useTemplateRef('menu');

async function open()
{
    opened.value = true;
    toggle.value!.focus();//Safari doesn't do it on a click, and the keys need it
    await nextTick();
    place();
}

/** Keeps the menu on the screen: further left when it's too wide, above the button when there is only space there */
function place()
{
    if(!opened.value || !toggle.value || !menu.value)
        return;
    const { left, top, bottom } = toggle.value.getBoundingClientRect();
    const { offsetWidth, offsetHeight, style } = menu.value;
    style.left = `${Math.min(0, document.documentElement.clientWidth - left - offsetWidth)}px`;
    style.bottom = bottom + offsetHeight > window.innerHeight && top > offsetHeight ? '100%' : '';
}

/** Moves to the next (1) or previous (-1) item of the menu, which opens if it has to */
async function move(step: 1 | -1)
{
    if(!opened.value)
        await open();
    const items = [...menu.value!.querySelectorAll<HTMLElement>('.dropdown-item')];
    const current = items.indexOf(document.activeElement as HTMLElement);
    if(current === -1)
        items.at(step === 1 ? 0 : -1)?.focus();
    else
        items[current + step]?.focus();
}

/** Closes the menu and goes back to its button, so that the keys keep working */
function close()
{
    if(!opened.value)
        return;
    opened.value = false;
    toggle.value?.focus();//It's gone when a link of the menu opened another page
}

/** Closes the menu when the visitor presses or moves to something else */
function leave(target: EventTarget | null)
{
    if(target && !box.value?.contains(target as Node))
        opened.value = false;
}

const onPress = (event: PointerEvent) => { leave(event.target); };

onMounted(() => {
    document.addEventListener('pointerdown', onPress);
    window.addEventListener('resize', place);
});
onUnmounted(() => {
    document.removeEventListener('pointerdown', onPress);
    window.removeEventListener('resize', place);
});
</script>

<template>
<div ref="box" class="dropdown" @keydown.down.prevent="move(1)" @keydown.up.prevent="move(-1)" @keydown.esc="close" @focusout="leave($event.relatedTarget)">
    <button ref="toggle" type="button" class="dropdown-toggle" :class="[props.toggleClass, { 'show': opened }]" :aria-expanded="opened" :aria-label="props.label"
        @click="opened ? opened = false : open()">
        <slot name="toggle"></slot>
    </button>
    <div ref="menu" class="dropdown-menu" :class="{ 'show': opened }" @click="close"><slot></slot></div>
</div>
</template>
