<script setup>
import { computed } from 'vue'
import { useI18n } from 'vue-i18n'
import AccountLayout from '@/components/layout/AccountLayout.vue'
import { biznisNav } from '@/constants/account'
import BaseButton from '@/components/base/BaseButton.vue'
import BaseAlert from '@/components/base/BaseAlert.vue'
import PostRow from '@/components/account/PostRow.vue'
import EmptyState from '@/components/common/EmptyState.vue'
import { useLocalePath } from '@/composables/useLocalePath'

const props = defineProps({
  dogadjaji: { type: Array, default: () => [] },
})

const { t } = useI18n()
const { localePath } = useLocalePath()

const redovi = computed(() => props.dogadjaji.map((d) => {
  const kada = d.zavrseno
    ? t('acc.heldOn', { datum: d.datum })
    : [d.datum, d.vrijeme ? t('acc.atTime', { vrijeme: d.vrijeme }) : ''].filter(Boolean).join(' ')
  return { ...d, meta: [d.vrsta, kada].filter(Boolean).join(' · ') }
}))
</script>

<template>
  <AccountLayout :items="biznisNav">
    <div class="space-y-6">
      <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
          <h1 class="font-heading text-[22px] font-bold text-heading md:text-[28px]">{{ $t('acc.eventsTitle') }}</h1>
          <p class="mt-1 text-[15px] text-text-muted">{{ $t('acc.eventsDesc') }}</p>
        </div>
        <BaseButton :to="localePath('/nalog/biznis/dogadjaji/novi')" variant="primary" icon="plus">{{ $t('acc.newEvent') }}</BaseButton>
      </div>

      <BaseAlert v-if="$page.props.flash?.status" variant="uspjeh" :title="$t('acc.saved')" :text="$page.props.flash.status" />

      <div v-if="redovi.length" class="space-y-3">
        <PostRow v-for="d in redovi" :key="d.id" :item="d" />
      </div>

      <EmptyState v-else :title="$t('acc.noEvents')" :text="$t('acc.noEventsText')">
        <BaseButton :to="localePath('/nalog/biznis/dogadjaji/novi')" variant="primary" icon="plus">{{ $t('acc.newEvent') }}</BaseButton>
      </EmptyState>
    </div>
  </AccountLayout>
</template>
