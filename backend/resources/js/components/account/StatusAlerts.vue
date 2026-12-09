<script setup>
import BaseAlert from '@/components/base/BaseAlert.vue'
import BaseIcon from '@/components/base/BaseIcon.vue'

defineProps({
  stavka: { type: Object, default: null },
  greske: { type: Boolean, default: false },
})
</script>

<template>
  <BaseAlert v-if="$page.props.flash?.status" variant="uspjeh" :title="$t('acc.saved')" :text="$page.props.flash.status" />
  <BaseAlert v-if="greske" variant="greska" :title="$t('auth.regErrorTitle')" :text="$t('acc.checkDataShort')" />
  <BaseAlert v-if="stavka?.vraceno" variant="greska" :title="$t('acc.returnedBadge')">
    <span class="font-semibold text-text">{{ stavka.vraceno }}</span>
  </BaseAlert>
  <BaseAlert v-else-if="stavka?.razlogOdbijanja" variant="greska" :title="stavka.razlogTip === 'vraceno' ? $t('acc.returnedReason') : $t('acc.rejectionReason')" :text="stavka.razlogOdbijanja" />
  <BaseAlert v-else-if="stavka?.imaPending" variant="info" :title="$t('acc.pendingChangesTitle')" :text="$t('acc.pendingChangesText')" />
  <div v-else-if="stavka?.objavljeno" class="flex items-center gap-2.5 rounded-md bg-primary-tint px-4 py-3 text-sm text-primary">
    <BaseIcon name="info" :size="18" class="shrink-0" />
    {{ $t('acc.editLiveText') }}
  </div>
</template>
