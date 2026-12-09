<script setup>
import BaseButton from '@/components/base/BaseButton.vue'

defineProps({
  objavljeno: { type: Boolean, default: false },
  processing: { type: Boolean, default: false },
  dirty: { type: Boolean, default: false },
})
defineEmits(['submit'])
</script>

<template>
  <div class="sticky bottom-0 z-10 flex flex-col gap-3 rounded-md border border-border bg-surface p-4 sm:flex-row sm:items-center">
    <span class="flex-1 text-sm text-text-muted">{{ dirty ? $t('acc.unsavedChanges') : '' }}</span>
    <BaseButton v-if="objavljeno" variant="primary" icon="send" :disabled="processing" @click="$emit('submit', 'posalji')">{{ $t('acc.submitChanges') }}</BaseButton>
    <template v-else>
      <BaseButton variant="secondary" icon="save" :disabled="processing" @click="$emit('submit', 'nacrt')">{{ $t('acc.saveDraft') }}</BaseButton>
      <BaseButton variant="primary" icon="send" :disabled="processing" @click="$emit('submit', 'posalji')">{{ $t('acc.submitApproval') }}</BaseButton>
    </template>
  </div>
</template>
