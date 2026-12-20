<template>
  <ConfirmDialog :open="open" icon="Plus" title="Tambah trip"
    :description="`Sisa ${formatVolume(remainingCents / 100)} · ${productLabel}`"
    confirm-text="Tambah trip" :confirm-disabled="!canConfirm" @close="emit('close')" @confirm="confirm">
    <div class="flex flex-col gap-4">
      <div class="space-y-2">
        <div class="gap-2 grid grid-cols-[minmax(0,1fr)_16px_minmax(0,1.4fr)_44px] lg:grid-cols-[minmax(0,1fr)_16px_minmax(0,1.4fr)_40px] text-form-label">
          <span>Jumlah trip</span>
          <span></span>
          <span>Volume per trip</span>
          <span></span>
        </div>

        <div v-for="(group, index) in groups" :key="group.id"
          class="items-stretch gap-2 grid grid-cols-[minmax(0,1fr)_16px_minmax(0,1.4fr)_44px] lg:grid-cols-[minmax(0,1fr)_16px_minmax(0,1.4fr)_40px]">
          <NumberField v-model="group.count" nullable :decimals="0" :min="0" suffix="trip" placeholder="Jumlah"
            class="max-lg:[&_input]:!min-h-11" :aria-label="`Jumlah trip baris ${index + 1}`" />
          <span class="self-center text-center text-ink-tertiary">×</span>
          <NumberField v-model="group.volume" nullable :decimals="2" :min="0" :suffix="VOLUME_UNIT" placeholder="Volume"
            class="max-lg:[&_input]:!min-h-11" :aria-label="`Volume per trip baris ${index + 1}`" />
          <Button type="button" variant="soft-secondary"
            class="!shadow-none !p-0 !w-11 !min-h-11 lg:!w-10 lg:!min-h-0 lg:!h-auto"
            :disabled="groups.length === 1" title="Hapus baris" :aria-label="`Hapus baris ${index + 1}`"
            @click="removeGroup(group.id)">
            <Lucide icon="X" class="w-4 h-4" />
          </Button>
        </div>

        <Button type="button" variant="outline-secondary" size="sm"
          class="inline-flex items-center gap-1.5 !border-dashed max-lg:!min-h-11 max-lg:px-3"
          @click="addGroup">
          <Lucide icon="Plus" class="w-3.5 h-3.5" />
          Tambah volume lain
        </Button>
      </div>

      <div class="flex justify-between items-baseline gap-3 bg-subtle px-3 py-3 border border-line rounded-lg"
        aria-live="polite">
        <span class="text-body">Total volume</span>
        <span class="text-body-strong" :class="overRemaining ? '!text-danger-text' : ''">
          {{ formatVolume(totalCents / 100) }}
        </span>
      </div>

      <p v-if="overRemaining" class="text-caption !text-danger-text">
        Total melebihi sisa volume {{ formatVolume(remainingCents / 100) }}.
      </p>
      <p v-if="overLimit" class="text-caption !text-danger-text">
        Total Delivery Order melebihi batas {{ formatNumber(maxTrips) }} per produk.
      </p>
      <p v-if="overCapacity" class="text-caption !text-warning-text">
        Ada trip yang melebihi kapasitas truk maks. {{ formatVolume(capacityMax ?? 0) }}.
      </p>
    </div>
  </ConfirmDialog>
</template>

<script setup lang="ts">
import { computed, ref, watch } from 'vue'

import Button from '@/components/Base/Button'
import Lucide from '@/components/Base/Lucide'
import ConfirmDialog from '@/components/SystemDesign/Dialog/ConfirmDialog.vue'
import NumberField from '@/components/SystemDesign/Form/NumberField.vue'
import { formatNumber, formatVolume, toCents, VOLUME_UNIT } from '@/utils/format'

import { expandTripGroups } from '../delivery'

interface GroupDraft {
  id: number
  count: number | null
  volume: number | null
}

const props = defineProps<{
  open: boolean
  productLabel: string
  remainingCents: number
  capacityMax: number | null
  existingTrips: number
  maxTrips: number
}>()

const emit = defineEmits<{
  (e: 'close'): void
  (e: 'confirm', volumes: number[]): void
}>()

const groups = ref<GroupDraft[]>([])

let groupSequence = 0

const tripCents = computed(() => expandTripGroups(groups.value))

const totalCents = computed(() => tripCents.value.reduce((sum, cents) => sum + cents, 0))

const overRemaining = computed(() => totalCents.value > props.remainingCents)

const overLimit = computed(() => props.existingTrips + tripCents.value.length > props.maxTrips)

const overCapacity = computed(
  () => props.capacityMax !== null && props.capacityMax > 0 && tripCents.value.some(cents => cents > toCents(props.capacityMax!)),
)

const canConfirm = computed(() => tripCents.value.length > 0 && !overRemaining.value && !overLimit.value)

watch(
  () => props.open,
  isOpen => {
    if (isOpen) groups.value = initialGroups()
  },
)

function initialGroups(): GroupDraft[] {
  const capacity = props.capacityMax !== null && props.capacityMax > 0 ? props.capacityMax : null
  const capacityCents = capacity === null ? 0 : toCents(capacity)
  const fullTrips = capacityCents > 0 ? Math.floor(props.remainingCents / capacityCents) : 0
  const leftoverCents = props.remainingCents - fullTrips * capacityCents

  const drafts: Omit<GroupDraft, 'id'>[] = []
  if (fullTrips > 0) drafts.push({ count: fullTrips, volume: capacity })
  if (leftoverCents > 0) drafts.push({ count: 1, volume: leftoverCents / 100 })
  if (drafts.length === 0) drafts.push({ count: null, volume: null })

  return drafts.map(draft => ({ id: ++groupSequence, ...draft }))
}

function addGroup(): void {
  groupSequence += 1

  groups.value.push({ id: groupSequence, count: null, volume: null })
}

function removeGroup(id: number): void {
  if (groups.value.length === 1) return

  groups.value = groups.value.filter(group => group.id !== id)
}

function confirm(): void {
  if (!canConfirm.value) return

  emit('confirm', tripCents.value.map(cents => cents / 100))
}
</script>
