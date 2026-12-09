<script setup>
import AccountLayout from '@/components/layout/AccountLayout.vue'
import { biznisNav } from '@/constants/account'
import BaseButton from '@/components/base/BaseButton.vue'
import BaseAlert from '@/components/base/BaseAlert.vue'
import PostRow from '@/components/account/PostRow.vue'
import StatCards from '@/components/account/StatCards.vue'
import { useLocalePath } from '@/composables/useLocalePath'

defineProps({
  naziv: { type: String, default: '' },
  stats: { type: Object, default: () => ({}) },
  paznja: { type: Array, default: () => [] },
  imaProfil: { type: Boolean, default: false },
})

const { localePath } = useLocalePath()

const akcije = [
  { icon: 'pencil', label: 'acc.editProfile', to: '/nalog/biznis/profil' },
  { icon: 'megaphone', label: 'acc.newAd', to: '/nalog/biznis/oglasi/novi' },
  { icon: 'calendar-plus', label: 'acc.newEvent', to: '/nalog/biznis/dogadjaji/novi' },
  { icon: 'image-plus', label: 'acc.addPhotos', to: '/nalog/biznis/mediji' },
]
</script>

<template>
  <AccountLayout :items="biznisNav">
    <div class="space-y-6">
      <div>
        <h1 class="font-heading text-[22px] font-bold text-heading md:text-[28px]">{{ $t('acc.overviewGreeting', { ime: naziv }) }}</h1>
        <p class="mt-1 text-[15px] text-text-muted">{{ $t('acc.overviewBusinessDesc') }}</p>
      </div>

      <BaseAlert v-if="!imaProfil" variant="info" :title="$t('acc.noProfileTitle')" :text="$t('acc.noProfileText')" />

      <BaseAlert v-if="$page.props.flash?.status" variant="uspjeh" :title="$t('acc.saved')" :text="$page.props.flash.status" />

      <StatCards :stats="stats" :opis="{ objavljeno: 'acc.statPublishedBizDesc' }" />

      <div v-if="paznja.length" class="space-y-3">
        <h2 class="font-heading text-lg font-bold text-heading">{{ $t('acc.needsAttention') }}</h2>
        <PostRow v-for="p in paznja" :key="p.id" :item="p" />
      </div>

      <div class="space-y-3">
        <h2 class="font-heading text-lg font-bold text-heading">{{ $t('acc.quickActions') }}</h2>
        <div class="flex flex-col gap-3 sm:flex-row sm:flex-wrap">
          <BaseButton v-for="a in akcije" :key="a.to" :to="localePath(a.to)" variant="secondary" :icon="a.icon">{{ $t(a.label) }}</BaseButton>
        </div>
      </div>
    </div>
  </AccountLayout>
</template>
