<script setup>
import { computed } from 'vue'
import { router } from '@inertiajs/vue3'
import { useI18n } from 'vue-i18n'
import BaseIcon from '@/components/base/BaseIcon.vue'
import UploadBox from '@/components/account/UploadBox.vue'
import { useLocalePath } from '@/composables/useLocalePath'
import { useAccountConfirm } from '@/composables/useAccountConfirm'

const naslovnaNova = defineModel('naslovna', { type: Array, default: () => [] })
const galerijaNova = defineModel('galerija', { type: Array, default: () => [] })

const props = defineProps({
  postojecaNaslovna: { type: String, default: null },
  postojecaGalerija: { type: Array, default: () => [] },
  obrisiUrl: { type: String, required: true },
  max: { type: Number, default: 12 },
  naslovnaLabel: { type: String, default: '' },
  errors: { type: Object, default: () => ({}) },
})

const { t } = useI18n()
const { localePath } = useLocalePath()
const { confirm } = useAccountConfirm()
const slobodno = computed(() => Math.max(0, props.max - props.postojecaGalerija.length))

async function ukloni(m) {
  const ok = await confirm({ naslov: t('acc.deletePhotoTitle'), tekst: t('acc.deletePhotoText'), potvrdi: t('ui.delete') })
  if (ok) router.delete(localePath(`${props.obrisiUrl}/${m.id}`), { preserveScroll: true })
}
</script>

<template>
  <section class="space-y-5 rounded-md border border-border bg-surface p-5 md:p-7">
    <header>
      <h2 class="font-heading text-lg font-bold text-heading">{{ $t('acc.photos') }}</h2>
      <p class="text-sm text-text-muted">{{ $t('acc.uploadHint', { mb: 5 }) }}</p>
    </header>
    <div class="space-y-3">
      <p class="text-sm font-semibold text-heading">{{ naslovnaLabel || $t('acc.cover') }}</p>
      <div v-if="postojecaNaslovna" class="h-40 w-full max-w-xs overflow-hidden rounded-md bg-primary-tint">
        <img :src="postojecaNaslovna" alt="" class="size-full object-cover" />
      </div>
      <UploadBox v-model="naslovnaNova" :multiple="false" icon="image" :title="postojecaNaslovna ? $t('acc.replaceCover') : ''" :error="errors.naslovna" />
    </div>
    <div class="space-y-3">
      <p class="text-sm font-semibold text-heading">{{ $t('acc.gallery') }} ({{ postojecaGalerija.length }}/{{ max }})</p>
      <div v-if="postojecaGalerija.length" class="grid grid-cols-2 gap-3 sm:grid-cols-4">
        <div v-for="m in postojecaGalerija" :key="m.id" class="relative h-28 overflow-hidden rounded-sm bg-primary-tint">
          <img :src="m.src" alt="" class="size-full object-cover" />
          <span v-if="m.naCekanju" class="absolute bottom-1 left-1 rounded-pill bg-warning-tint px-2 py-0.5 text-[11px] font-semibold text-warning">{{ $t('acc.awaitingApproval') }}</span>
          <button type="button" class="absolute right-1.5 top-1.5 inline-flex size-7 items-center justify-center rounded-full bg-surface/90 text-error" :aria-label="$t('acc.remove')" @click="ukloni(m)">
            <BaseIcon name="trash-2" :size="14" />
          </button>
        </div>
      </div>
      <UploadBox v-if="slobodno" v-model="galerijaNova" :max="slobodno" :error="errors.galerija || errors['galerija.0']" />
    </div>
  </section>
</template>
