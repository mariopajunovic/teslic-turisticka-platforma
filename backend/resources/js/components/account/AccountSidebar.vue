<script setup>
import { Link } from '@inertiajs/vue3'
import BaseIcon from '@/components/base/BaseIcon.vue'
import { useAccountNav } from '@/composables/useAccountNav'

const props = defineProps({
  items: { type: Array, required: true },
})

const { aktivna, localePath } = useAccountNav(() => props.items)
</script>

<template>
  <nav class="w-60 shrink-0 rounded-md border border-border bg-surface px-3 py-4">
    <p class="px-3 pb-2 pt-1 text-xs font-bold uppercase tracking-wider text-text-muted">
      {{ $t('acc.myAccount') }}
    </p>
    <div class="flex flex-col gap-1">
      <Link
        v-for="it in items"
        :key="it.to"
        :href="localePath(it.to)"
        class="flex items-center gap-3 rounded-sm px-3 py-2.5 text-[15px] transition-colors"
        :class="aktivna === it.to ? 'bg-primary-tint font-semibold text-primary' : 'text-text hover:bg-surface-alt'"
      >
        <BaseIcon :name="it.icon" :size="18" :class="aktivna === it.to ? 'text-primary' : 'text-text-muted'" />
        {{ $t(it.label) }}
      </Link>
    </div>
  </nav>
</template>
