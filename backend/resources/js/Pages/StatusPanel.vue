<script setup>
import AppContainer from '@/components/layout/AppContainer.vue'
import BaseButton from '@/components/base/BaseButton.vue'
import BaseIcon from '@/components/base/BaseIcon.vue'
import { useLocalePath } from '@/composables/useLocalePath'

defineProps({
  ikona: { type: String, required: true },
  ton: { type: String, default: 'primary' },
  naslov: { type: String, required: true },
  tekst: { type: String, required: true },
  dugme: { type: Object, default: null },
})

const { localePath } = useLocalePath()
const tonovi = {
  primary: 'bg-primary-tint text-primary',
  warning: 'bg-warning-tint text-warning',
  error: 'bg-error-tint text-error',
}
</script>

<template>
  <div class="bg-surface-alt py-16 md:py-24">
    <AppContainer>
      <div class="mx-auto flex max-w-[480px] flex-col items-center gap-4 rounded-md border border-border bg-surface p-8 text-center">
        <span class="flex size-14 items-center justify-center rounded-full" :class="tonovi[ton]">
          <BaseIcon :name="ikona" :size="26" />
        </span>
        <h1 class="font-heading text-xl font-bold text-heading">{{ $t(naslov) }}</h1>
        <p class="text-[15px] leading-relaxed text-text-muted">{{ $t(tekst) }}</p>
        <BaseButton v-if="dugme" :to="localePath(dugme.url)" variant="primary" :icon="dugme.ikona">{{ $t(dugme.label) }}</BaseButton>
      </div>
    </AppContainer>
  </div>
</template>
