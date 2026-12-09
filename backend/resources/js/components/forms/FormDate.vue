<script setup>
import { computed, onBeforeUnmount, onMounted, ref, useId, watch } from 'vue'
import { useI18n } from 'vue-i18n'
import BaseIcon from '@/components/base/BaseIcon.vue'

const model = defineModel({ type: String, default: '' })

const props = defineProps({
  label: { type: String, default: '' },
  helper: { type: String, default: '' },
  error: { type: String, default: '' },
  required: { type: Boolean, default: false },
  min: { type: String, default: '' },
})

const { locale } = useI18n()
const id = useId()
const otvoren = ref(false)
const koren = ref(null)

const parse = (s) => {
  const m = /^(\d{4})-(\d{2})-(\d{2})$/.exec(s || '')
  return m ? new Date(Number(m[1]), Number(m[2]) - 1, Number(m[3])) : null
}
const iso = (d) => `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`

const izabran = computed(() => parse(model.value))
const minDatum = computed(() => parse(props.min))
const prikaz = ref(izabran.value ?? new Date())
watch(izabran, (d) => d && (prikaz.value = new Date(d.getFullYear(), d.getMonth(), 1)))

const tekst = computed(() => {
  const d = izabran.value
  return d ? `${String(d.getDate()).padStart(2, '0')}.${String(d.getMonth() + 1).padStart(2, '0')}.${d.getFullYear()}.` : ''
})

const jezik = computed(() => ({ sr: 'sr-Latn', en: 'en-GB', de: 'de-DE' })[locale.value] ?? 'sr-Latn')
const mjesec = computed(() => prikaz.value.toLocaleDateString(jezik.value, { month: 'long', year: 'numeric' }))
const daniUSedmici = computed(() => Array.from({ length: 7 }, (_, i) => new Date(2024, 0, 1 + i).toLocaleDateString(jezik.value, { weekday: 'short' })))

const celije = computed(() => {
  const g = prikaz.value.getFullYear()
  const m = prikaz.value.getMonth()
  const pomak = (new Date(g, m, 1).getDay() + 6) % 7
  const broj = new Date(g, m + 1, 0).getDate()
  const danas = iso(new Date())
  return [
    ...Array.from({ length: pomak }, () => null),
    ...Array.from({ length: broj }, (_, i) => {
      const d = new Date(g, m, i + 1)
      return { dan: i + 1, iso: iso(d), danas: iso(d) === danas, onemogucen: minDatum.value ? d < minDatum.value : false }
    }),
  ]
})

function pomjeri(n) {
  prikaz.value = new Date(prikaz.value.getFullYear(), prikaz.value.getMonth() + n, 1)
}
function izaberi(c) {
  if (!c || c.onemogucen) return
  model.value = c.iso
  otvoren.value = false
}
function vani(e) {
  if (otvoren.value && koren.value && !koren.value.contains(e.target)) otvoren.value = false
}
onMounted(() => document.addEventListener('mousedown', vani))
onBeforeUnmount(() => document.removeEventListener('mousedown', vani))
</script>

<template>
  <div ref="koren" class="relative flex flex-col gap-1.5" @keydown.esc="otvoren = false">
    <label v-if="label" :for="id" class="text-sm font-semibold text-heading">
      {{ label }} <span v-if="required" class="text-error">*</span>
    </label>
    <button
      :id="id"
      type="button"
      :aria-expanded="otvoren"
      :aria-invalid="error ? 'true' : undefined"
      class="flex h-11 items-center gap-3 rounded-sm border bg-surface px-4 text-left outline-none transition-colors focus:border-primary"
      :class="error ? 'border-error' : otvoren ? 'border-primary' : 'border-border'"
      @click="otvoren = !otvoren"
    >
      <BaseIcon name="calendar" :size="16" class="text-text-muted" />
      <span class="flex-1" :class="tekst ? 'text-text' : 'text-text-muted'">{{ tekst || 'dd.mm.gggg.' }}</span>
    </button>
    <p v-if="error" class="text-[13px] text-error">{{ error }}</p>
    <p v-else-if="helper" class="text-[13px] text-text-muted">{{ helper }}</p>

    <div
      v-if="otvoren"
      class="absolute left-0 top-full z-30 mt-1 w-[296px] rounded-md border border-border bg-surface p-3 shadow-[var(--shadow-md,0_8px_24px_rgba(14,24,40,.12))]"
      role="dialog"
    >
      <div class="mb-2 flex items-center justify-between">
        <button type="button" class="grid size-8 place-items-center rounded-sm text-text-muted hover:bg-surface-alt" :aria-label="$t('acc.prevMonth')" @click="pomjeri(-1)">
          <BaseIcon name="chevron-left" :size="16" />
        </button>
        <span class="text-sm font-semibold capitalize text-heading">{{ mjesec }}</span>
        <button type="button" class="grid size-8 place-items-center rounded-sm text-text-muted hover:bg-surface-alt" :aria-label="$t('acc.nextMonth')" @click="pomjeri(1)">
          <BaseIcon name="chevron-right" :size="16" />
        </button>
      </div>
      <div class="grid grid-cols-7 gap-1 text-center">
        <span v-for="d in daniUSedmici" :key="d" class="py-1 text-[11px] font-semibold uppercase text-text-muted">{{ d }}</span>
        <template v-for="(c, i) in celije" :key="i">
          <span v-if="!c" />
          <button
            v-else
            type="button"
            :disabled="c.onemogucen"
            class="h-9 rounded-sm text-sm transition-colors disabled:cursor-not-allowed disabled:opacity-35"
            :class="c.iso === model ? 'bg-primary font-semibold text-white' : c.danas ? 'border border-primary text-primary hover:bg-primary-tint' : 'text-text hover:bg-primary-tint'"
            @click="izaberi(c)"
          >
            {{ c.dan }}
          </button>
        </template>
      </div>
      <div class="mt-2 flex justify-between border-t border-border pt-2">
        <button type="button" class="text-[13px] font-semibold text-primary" @click="izaberi({ iso: iso(new Date()) })">{{ $t('acc.today') }}</button>
        <button v-if="model" type="button" class="text-[13px] text-text-muted" @click="model = ''; otvoren = false">{{ $t('acc.clear') }}</button>
      </div>
    </div>
  </div>
</template>
