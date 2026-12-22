<script setup>
/** Icônes Lucide (SVG statiques, embarqués à la compilation). */
import { computed } from 'vue';

const svgs = import.meta.glob(
    '../../../node_modules/lucide-static/icons/{folder,folder-open,folder-plus,folders,image,file,file-text,film,upload,search,trash-2,pencil,check,x,copy,link,refresh-cw,grid-2x2,list,move,hard-drive,circle-alert,info,external-link,chevron-right,inbox,loader-circle,square-check-big,square}.svg',
    { query: '?raw', import: 'default', eager: true },
);
const byName = Object.fromEntries(Object.entries(svgs).map(([path, svg]) => [path.split('/').pop().replace('.svg', ''), svg]));

const props = defineProps({ name: { type: String, required: true }, spin: Boolean });
const html = computed(() => (byName[props.name] ?? '')
    .replace(/<!--[\s\S]*?-->/, '')
    .replace(/class="[^"]*"/, 'class="icon" aria-hidden="true" focusable="false"')
    .replace(/\s(width|height)="24"/g, ''));
</script>

<template>
    <span class="inline-flex" :class="{ 'animate-spin': spin }" v-html="html" />
</template>
