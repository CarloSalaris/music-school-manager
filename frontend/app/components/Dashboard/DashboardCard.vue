<template>
  <Card
    class="relative"
    :class="
      to &&
      'cursor-pointer transition-all hover:shadow-md hover:ring-1 hover:ring-primary'
    "
  >
    <template v-if="title" #title>
      <!-- Stretched link: its ::after covers the entire card. Anchors can't
           nest, so the counters below sit above it with z-10. -->
      <NuxtLink
        v-if="to"
        :to="to"
        class="after:absolute after:inset-0 after:rounded-border focus-visible:outline-none focus-visible:after:ring-2 focus-visible:after:ring-primary"
      >
        {{ title }}
      </NuxtLink>
      <template v-else>{{ title }}</template>
    </template>
    <template #content>
      <div class="flex flex-wrap items-end gap-x-8 gap-y-4">
        <NuxtLink
          v-for="counter in counters"
          :key="counter.label"
          :to="counter.to"
          class="group relative z-10"
        >
          <div class="text-4xl font-bold" :class="warn && 'text-yellow-600'">
            {{ counter.value }}
          </div>
          <div
            class="text-sm group-hover:underline"
            :class="warn ? 'text-yellow-600' : 'text-muted-color'"
          >
            {{ counter.label }}
          </div>
        </NuxtLink>
      </div>
    </template>
  </Card>
</template>

<script setup lang="ts">
import type { RouteLocationRaw } from "vue-router";
import type { DashboardCounter } from "~/composables/useDashboard";

defineProps<{
  title?: string;
  /** The whole card opens it (the counters open their own) */
  to?: RouteLocationRaw;
  counters: DashboardCounter[];
  /** Counters in the warning color: things to look at */
  warn?: boolean;
}>();
</script>
