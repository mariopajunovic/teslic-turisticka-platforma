<script setup>
import AccountLayout from '@/components/layout/AccountLayout.vue'
import { autorNav } from '@/constants/account'
import BaseButton from '@/components/base/BaseButton.vue'
import BaseAlert from '@/components/base/BaseAlert.vue'
import PostRow from '@/components/account/PostRow.vue'
import EmptyState from '@/components/common/EmptyState.vue'
import { useLocalePath } from '@/composables/useLocalePath'

defineProps({
  price: { type: Array, default: () => [] },
})

const { localePath } = useLocalePath()
</script>

<template>
  <AccountLayout :items="autorNav">
    <div class="space-y-6">
      <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
          <h1 class="font-heading text-[22px] font-bold text-heading md:text-[28px]">{{ $t('acc.navStories') }}</h1>
          <p class="mt-1 text-[15px] text-text-muted">{{ $t('acc.myStoriesDesc') }}</p>
        </div>
        <BaseButton :to="localePath('/nalog/autor/nova-prica')" variant="primary" icon="plus">{{ $t('acc.newStory') }}</BaseButton>
      </div>

      <BaseAlert v-if="$page.props.flash?.status" variant="uspjeh" :title="$t('acc.saved')" :text="$page.props.flash.status" />

      <div v-if="price.length" class="space-y-3">
        <PostRow v-for="p in price" :key="p.id" :item="p" />
      </div>

      <EmptyState v-else :title="$t('acc.noStories')" :text="$t('acc.noStoriesText')">
        <BaseButton :to="localePath('/nalog/autor/nova-prica')" variant="primary" icon="plus">{{ $t('acc.newStory') }}</BaseButton>
      </EmptyState>
    </div>
  </AccountLayout>
</template>
