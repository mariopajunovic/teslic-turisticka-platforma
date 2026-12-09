<script setup>
import { computed, onBeforeUnmount, ref, watch } from 'vue'
import { useI18n } from 'vue-i18n'
import BaseIcon from '@/components/base/BaseIcon.vue'

const model = defineModel({ type: Array, default: () => [] })

const props = defineProps({
  title: { type: String, default: '' },
  hint: { type: String, default: '' },
  icon: { type: String, default: 'upload' },
  multiple: { type: Boolean, default: true },
  accept: { type: String, default: 'image/jpeg,image/png' },
  maxMb: { type: Number, default: 5 },
  max: { type: Number, default: 0 },
  error: { type: String, default: '' },
})

const { t } = useI18n()
const input = ref(null)
const preko = ref(false)
const lokalnaGreska = ref('')
const pregledi = ref([])

const tipovi = computed(() => props.accept.split(',').map((s) => s.trim()))

function osvjeziPreglede() {
  pregledi.value.forEach((p) => URL.revokeObjectURL(p.url))
  pregledi.value = model.value.map((f) => ({ ime: f.name, url: f.type.startsWith('image/') ? URL.createObjectURL(f) : null }))
}
watch(model, osvjeziPreglede, { deep: false })
onBeforeUnmount(() => pregledi.value.forEach((p) => URL.revokeObjectURL(p.url)))

function dodaj(lista) {
  lokalnaGreska.value = ''
  const dobri = []
  for (const f of lista) {
    if (!tipovi.value.includes(f.type)) {
      lokalnaGreska.value = t('acc.uploadWrongType', { ime: f.name })
      continue
    }
    if (f.size > props.maxMb * 1024 * 1024) {
      lokalnaGreska.value = t('acc.uploadTooBig', { ime: f.name, mb: props.maxMb })
      continue
    }
    dobri.push(f)
  }
  let novi = props.multiple ? [...model.value, ...dobri] : dobri.slice(0, 1)
  if (props.max && novi.length > props.max) {
    novi = novi.slice(0, props.max)
    lokalnaGreska.value = t('acc.uploadMax', { n: props.max })
  }
  model.value = novi
}

function onChange(e) {
  dodaj(Array.from(e.target.files ?? []))
  e.target.value = ''
}
function onDrop(e) {
  preko.value = false
  dodaj(Array.from(e.dataTransfer?.files ?? []))
}
function ukloni(i) {
  const n = [...model.value]
  n.splice(i, 1)
  model.value = n
}
</script>

<template>
  <div class="space-y-3">
    <button
      type="button"
      class="flex w-full flex-col items-center justify-center gap-2.5 rounded-md border border-dashed bg-surface p-7 text-center transition-colors"
      :class="preko ? 'border-primary bg-primary-tint' : error || lokalnaGreska ? 'border-error' : 'border-border hover:border-primary'"
      @click="input?.click()"
      @dragover.prevent="preko = true"
      @dragleave.prevent="preko = false"
      @drop.prevent="onDrop"
    >
      <span class="flex size-12 items-center justify-center rounded-full bg-primary-tint text-primary">
        <BaseIcon :name="icon" :size="22" />
      </span>
      <span class="text-[15px] font-semibold text-heading">{{ title || $t('acc.uploadTitle') }}</span>
      <span class="text-[13px] text-text-muted">{{ hint || $t('acc.uploadHint', { mb: maxMb }) }}</span>
    </button>
    <input ref="input" type="file" class="hidden" :accept="accept" :multiple="multiple" @change="onChange" />
    <p v-if="lokalnaGreska || error" class="text-[13px] text-error">{{ lokalnaGreska || error }}</p>
    <div v-if="pregledi.length" class="grid grid-cols-3 gap-3 sm:grid-cols-4">
      <div v-for="(p, i) in pregledi" :key="p.ime + i" class="relative h-24 overflow-hidden rounded-sm bg-primary-tint">
        <img v-if="p.url" :src="p.url" alt="" class="size-full object-cover" />
        <span v-else class="flex size-full items-center justify-center px-2 text-center text-xs text-text-muted">{{ p.ime }}</span>
        <span class="absolute bottom-1 left-1 rounded-pill bg-surface/90 px-2 py-0.5 text-[11px] font-semibold text-primary">{{ $t('acc.uploadNew') }}</span>
        <button
          type="button"
          class="absolute right-1.5 top-1.5 inline-flex size-7 items-center justify-center rounded-full bg-surface/90 text-error"
          :aria-label="$t('acc.remove')"
          @click="ukloni(i)"
        >
          <BaseIcon name="x" :size="14" />
        </button>
      </div>
    </div>
  </div>
</template>
