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
  oglasi: { type: Array, default: () => [] },
})

const { t } = useI18n()
const { localePath } = useLocalePath()

const redovi = computed(() => props.oglasi.map((o) => ({
  ...o,
  meta: {
    nacrt: t('acc.savedAsDraft'),
    isteklo: t('acc.expiredOn', { datum: o.rok }),
    rok: t('acc.validUntilMeta', { datum: o.rok }),
  }[o.rokStanje] ?? '',
})))
</script>

<template>
  <AccountLayout :items="biznisNav">
    <div class="space-y-6">
      <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
          <h1 class="font-heading text-[22px] font-bold text-heading md:text-[28px]">{{ $t('acc.ads') }}</h1>
          <p class="mt-1 text-[15px] text-text-muted">{{ $t('acc.adsDesc') }}</p>
        </div>
        <BaseButton :to="localePath('/nalog/biznis/oglasi/novi')" variant="primary" icon="plus">{{ $t('acc.newAd') }}</BaseButton>
      </div>

      <BaseAlert v-if="$page.props.flash?.status" variant="uspjeh" :title="$t('acc.saved')" :text="$page.props.flash.status" />

      <div v-if="redovi.length" class="space-y-3">
        <PostRow v-for="o in redovi" :key="o.id" :item="o" />
      </div>

      <EmptyState v-else :title="$t('acc.noAds')" :text="$t('acc.noAdsText')">
        <BaseButton :to="localePath('/nalog/biznis/oglasi/novi')" variant="primary" icon="plus">{{ $t('acc.newAd') }}</BaseButton>
      </EmptyState>
    </div>
  </AccountLayout>
</template>
