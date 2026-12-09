<script setup>
import { onMounted, ref } from 'vue'
import { Link } from '@inertiajs/vue3'
import { useAccountNav } from '@/composables/useAccountNav'

const props = defineProps({
  items: { type: Array, required: true },
})

const { aktivna, localePath } = useAccountNav(() => props.items)
const traka = ref(null)

onMounted(() => {
  traka.value?.querySelector('[aria-current="page"]')?.scrollIntoView({ inline: 'center', block: 'nearest' })
})
</script>

<template>
  <nav ref="traka" class="flex gap-2 overflow-x-auto border-b border-border bg-surface px-4 py-3">
    <Link
      v-for="it in items"
      :key="it.to"
      :href="localePath(it.to)"
      :aria-current="aktivna === it.to ? 'page' : undefined"
      class="shrink-0 rounded-pill px-3.5 py-2 text-[13px] transition-colors"
      :class="aktivna === it.to ? 'bg-primary font-semibold text-white' : 'bg-surface-alt font-medium text-text-muted'"
    >
      {{ $t(it.short) }}
    </Link>
  </nav>
</template>
