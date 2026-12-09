<script setup>
import AccountLayout from '@/components/layout/AccountLayout.vue'
import { autorNav } from '@/constants/account'
import BaseButton from '@/components/base/BaseButton.vue'
import BaseAlert from '@/components/base/BaseAlert.vue'
import PostRow from '@/components/account/PostRow.vue'
import StatCards from '@/components/account/StatCards.vue'
import { useLocalePath } from '@/composables/useLocalePath'

defineProps({
  korisnik: { type: String, default: '' },
  stats: { type: Object, default: () => ({}) },
  paznja: { type: Array, default: () => [] },
})

const { localePath } = useLocalePath()
</script>

<template>
  <AccountLayout :items="autorNav">
    <div class="space-y-6">
      <div>
        <h1 class="font-heading text-[22px] font-bold text-heading md:text-[28px]">{{ $t('acc.overviewGreeting', { ime: korisnik }) }}</h1>
        <p class="mt-1 text-[15px] text-text-muted">{{ $t('acc.overviewAuthorDesc') }}</p>
      </div>

      <BaseAlert v-if="$page.props.flash?.status" variant="uspjeh" :title="$t('acc.saved')" :text="$page.props.flash.status" />

      <StatCards :stats="stats" :opis="{ objavljeno: 'acc.statPublishedStoryDesc' }" />

      <div v-if="paznja.length" class="space-y-3">
        <h2 class="font-heading text-lg font-bold text-heading">{{ $t('acc.needsAttention') }}</h2>
        <PostRow v-for="p in paznja" :key="p.id" :item="p" />
      </div>

      <div class="space-y-3">
        <h2 class="font-heading text-lg font-bold text-heading">{{ $t('acc.quickActions') }}</h2>
        <div class="flex flex-col gap-3 sm:flex-row">
          <BaseButton :to="localePath('/nalog/autor/nova-prica')" variant="primary" icon="pen-line">{{ $t('acc.newStory') }}</BaseButton>
          <BaseButton :to="localePath('/nalog/autor/profil')" variant="secondary" icon="user">{{ $t('acc.editAuthorProfile') }}</BaseButton>
        </div>
      </div>
    </div>
  </AccountLayout>
</template>
