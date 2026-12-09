<script setup>
const props = defineProps({
  stats: { type: Object, required: true },
  opis: { type: Object, default: () => ({}) },
})

const kartice = [
  { key: 'objavljeno', label: 'acc.statPublished', opis: 'acc.statPublishedDesc', boja: 'text-success' },
  { key: 'naCekanju', label: 'acc.statPending', opis: 'acc.statPendingDesc', boja: 'text-warning' },
  { key: 'paznja', label: 'acc.needsAttention', opis: 'acc.statAttentionDesc', boja: 'text-error' },
  { key: 'nacrt', label: 'acc.statDraft', opis: 'acc.statDraftDesc', boja: 'text-text-muted' },
]
</script>

<template>
  <div class="grid grid-cols-2 gap-3 md:gap-4 xl:grid-cols-4">
    <div v-for="k in kartice" :key="k.key" class="flex flex-col gap-1.5 rounded-md border border-border bg-surface p-4 md:p-5">
      <span class="font-heading text-[26px] font-bold md:text-[32px]" :class="k.boja">{{ props.stats[k.key] ?? 0 }}</span>
      <span class="text-[15px] font-semibold text-heading">{{ $t(k.label) }}</span>
      <span class="hidden text-[13px] text-text-muted md:block">{{ $t(props.opis[k.key] ?? k.opis) }}</span>
    </div>
  </div>
</template>
