<script setup>
import { computed, onBeforeUnmount, ref, watch } from 'vue'
import { useI18n } from 'vue-i18n'
import BaseIcon from '@/components/base/BaseIcon.vue'
import BaseButton from '@/components/base/BaseButton.vue'

const model = defineModel({ type: Object, default: null })

const props = defineProps({
  src: { type: String, default: '' },
  initials: { type: String, default: '' },
  icon: { type: String, default: 'user' },
  label: { type: String, default: '' },
  hint: { type: String, default: '' },
  maxMb: { type: Number, default: 2 },
  error: { type: String, default: '' },
})

const { t } = useI18n()
const input = ref(null)
const lokalno = ref(null)
const lokalnaGreska = ref('')

watch(model, (f) => {
  if (lokalno.value) URL.revokeObjectURL(lokalno.value)
  lokalno.value = f ? URL.createObjectURL(f) : null
})
onBeforeUnmount(() => lokalno.value && URL.revokeObjectURL(lokalno.value))

const prikaz = computed(() => lokalno.value || props.src)

function onChange(e) {
  const f = e.target.files?.[0]
  e.target.value = ''
  lokalnaGreska.value = ''
  if (!f) return
  if (!['image/jpeg', 'image/png'].includes(f.type)) {
    lokalnaGreska.value = t('acc.uploadWrongType', { ime: f.name })
    return
  }
  if (f.size > props.maxMb * 1024 * 1024) {
    lokalnaGreska.value = t('acc.uploadTooBig', { ime: f.name, mb: props.maxMb })
    return
  }
  model.value = f
}
</script>

<template>
  <div class="flex items-center gap-4 p-2">
    <div class="flex size-18 shrink-0 items-center justify-center overflow-hidden rounded-full bg-primary-tint text-primary">
      <img v-if="prikaz" :src="prikaz" alt="" class="size-full object-cover" />
      <span v-else-if="initials" class="text-2xl font-bold">{{ initials }}</span>
      <BaseIcon v-else :name="icon" :size="30" />
    </div>
    <div class="flex flex-col items-start gap-1.5">
      <BaseButton variant="secondary" size="sm" icon="upload" @click="input?.click()">{{ label || $t('ui.changePhoto') }}</BaseButton>
      <p class="text-[13px] text-text-muted">{{ hint || $t('acc.avatarHint', { mb: maxMb }) }}</p>
      <p v-if="lokalnaGreska || error" class="text-[13px] text-error">{{ lokalnaGreska || error }}</p>
    </div>
    <input ref="input" type="file" class="hidden" accept="image/jpeg,image/png" @change="onChange" />
  </div>
</template>
