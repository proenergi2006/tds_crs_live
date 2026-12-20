<template>
  <div
    class="grid min-h-screen grid-cols-1 grid-rows-[auto_1fr_auto] bg-canvas md:grid-cols-[320px_1fr] md:grid-rows-none"
  >
    <div class="border-b border-line bg-surface md:border-b-0 md:border-r">
      <slot name="sidebar" />
    </div>

    <div class="relative min-h-0 bg-canvas px-4 py-6 md:max-h-screen md:overflow-y-auto md:px-10 md:py-8">
      <slot name="content" />
    </div>

    <div v-if="$slots['mobile-bar']" class="sticky bottom-0 z-header md:hidden">
      <slot name="mobile-bar" />
    </div>
  </div>
</template>
