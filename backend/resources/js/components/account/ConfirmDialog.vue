<script setup>
import { nextTick, ref, watch } from 'vue'
import BaseButton from '@/components/base/BaseButton.vue'
import BaseIcon from '@/components/base/BaseIcon.vue'
import { useAccountConfirm } from '@/composables/useAccountConfirm'

const { stanje, zatvori } = useAccountConfirm()
const odustani = ref(null)

watch(() => stanje.otvoren, async (o) => {
  if (o) {
    await nextTick()
    odustani.value?.$el?.focus?.()
  }
})
</script>

<template>
  <div
    v-if="stanje.otvoren"
    class="fixed inset-0 z-50 flex items-center justify-center bg-overlay p-4"
    role="dialog"
    aria-modal="true"
    @keydown.esc="zatvori(false)"
    @click.self="zatvori(false)"
  >
    <div class="flex w-full max-w-[480px] flex-col items-center gap-4 rounded-md border border-border bg-surface p-8 text-center">
      <span class="flex size-14 items-center justify-center rounded-full bg-error-tint text-error">
        <BaseIcon name="trash-2" :size="26" />
      </span>
      <h2 class="font-heading text-xl font-bold text-heading">{{ stanje.naslov }}</h2>
      <p class="text-[15px] leading-relaxed text-text-muted">{{ stanje.tekst }}</p>
      <div class="flex flex-wrap justify-center gap-3">
        <BaseButton ref="odustani" variant="secondary" icon="x" @click="zatvori(false)">{{ $t('acc.cancel') }}</BaseButton>
        <BaseButton variant="primary" icon="trash-2" class="!bg-error hover:!bg-error/90" @click="zatvori(true)">{{ stanje.potvrdi }}</BaseButton>
      </div>
    </div>
  </div>
</template>
