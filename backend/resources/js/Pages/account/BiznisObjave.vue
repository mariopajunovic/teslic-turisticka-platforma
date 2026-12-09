<script setup>
import AccountLayout from '@/components/layout/AccountLayout.vue'
import { biznisNav } from '@/constants/account'
import BaseButton from '@/components/base/BaseButton.vue'
import BaseAlert from '@/components/base/BaseAlert.vue'
import PostRow from '@/components/account/PostRow.vue'
import EmptyState from '@/components/common/EmptyState.vue'
import { useLocalePath } from '@/composables/useLocalePath'

defineProps({
  objave: { type: Array, default: () => [] },
})

const { localePath } = useLocalePath()
</script>

<template>
  <AccountLayout :items="biznisNav">
    <div class="space-y-6">
      <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
          <h1 class="font-heading text-[22px] font-bold text-heading md:text-[28px]">{{ $t('acc.myPosts') }}</h1>
          <p class="mt-1 text-[15px] text-text-muted">{{ $t('acc.myPostsDesc') }}</p>
        </div>
        <div class="flex flex-wrap gap-3">
          <BaseButton :to="localePath('/nalog/biznis/oglasi/novi')" variant="secondary" icon="megaphone">{{ $t('acc.newAd') }}</BaseButton>
          <BaseButton :to="localePath('/nalog/biznis/dogadjaji/novi')" variant="primary" icon="calendar-plus">{{ $t('acc.newEvent') }}</BaseButton>
        </div>
      </div>

      <BaseAlert v-if="$page.props.flash?.status" variant="uspjeh" :title="$t('acc.saved')" :text="$page.props.flash.status" />

      <div v-if="objave.length" class="space-y-3">
        <PostRow v-for="o in objave" :key="o.id" :item="o" />
      </div>

      <EmptyState v-else :title="$t('acc.noPosts')" :text="$t('acc.noPostsText')">
        <BaseButton :to="localePath('/nalog/biznis/profil')" variant="primary" icon="plus">{{ $t('acc.newPost') }}</BaseButton>
      </EmptyState>
    </div>
  </AccountLayout>
</template>
