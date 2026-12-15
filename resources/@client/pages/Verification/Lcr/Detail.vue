<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import axios from 'axios'

import Button from '@/components/Base/Button'
import Lucide from '@/components/Base/Lucide'
import { FormLabel, FormSelect, FormTextarea } from '@/components/Base/Form'
import Badge from '@/components/SystemDesign/Data/Badge.vue'
import type { BadgeVariant } from '@/components/SystemDesign/Data/badge'
import CardSection from '@/components/SystemDesign/Page/CardSection.vue'
import ConfirmDialog from '@/components/SystemDesign/Dialog/ConfirmDialog.vue'
import FormPage from '@/components/SystemDesign/Form/FormPage.vue'
import RequiredAsterisk from '@/components/SystemDesign/Form/RequiredAsterisk.vue'
import { useNotification } from '@/components/SystemDesign/Notification/useNotification'

import Stepper from '@/components/SystemDesign/Stepper/Stepper.vue'

import { createResourceApi } from '@/utils/resourceApi'

import LcrDetailView from '@/pages/Customer/components/LcrDetailView.vue'
import LcrHero from '@/pages/Customer/components/LcrHero.vue'
import { buildCycleSteps, cycleStatusLabel } from './approvalSteps'

const route = useRoute()
const router = useRouter()
const { success, error: notifyError } = useNotification()

const idLcr = Number(route.params.id)

const loading = ref(true)
const bootstrapError = ref<string | null>(null)
const detail = ref<any>(null)
const timeline = ref<any[]>([])
const timelineError = ref(false)
const wilayahAngkuts = ref<any[]>([])
const pendingDecision = ref<'approve' | 'reject'>('approve')
const confirmedWilOa = ref<number | string>('')
const note = ref('')
const submitting = ref(false)
const confirmOpen = ref(false)
const confirmResetOpen = ref(false)

const approvalStatus = computed<string | null>(() => detail.value?.approval?.status ?? null)
const isInProgress = computed<boolean>(() => approvalStatus.value === 'in_progress')
const isDecided = computed<boolean>(() => approvalStatus.value === 'approved' || approvalStatus.value === 'rejected')
const wilayahAngkutName = computed<string>(() => {
  const id = detail.value?.id_wil_oa
  if (id === null || id === undefined || id === '') return '-'
  const found = wilayahAngkuts.value.find((w: any) => String(w.id) === String(id))
  return found?.name ?? `#${id}`
})
const confirmedWilOaName = computed<string>(() => {
  if (!confirmedWilOa.value) return '-'
  const found = wilayahAngkuts.value.find((w: any) => String(w.id) === String(confirmedWilOa.value))
  return found?.name ?? `#${confirmedWilOa.value}`
})
const approveDisabled = computed<boolean>(() => submitting.value || !confirmedWilOa.value)
const rejectDisabled = computed<boolean>(() => submitting.value || !note.value.trim())
const cycleGroups = computed(() => timeline.value.map((cycle, index) => ({
  cycle,
  steps: buildCycleSteps(cycle, { isFirst: index === timeline.value.length - 1, isLatest: index === 0 }),
})))
const latestCycle = computed(() => cycleGroups.value[0] ?? null)
const previousCycles = computed(() => cycleGroups.value.slice(1))

onMounted(async () => {
  await fetchDetail()
  if (detail.value) {
    await Promise.all([fetchTimeline(), fetchWilayahAngkuts()])
  }
})

async function fetchDetail(): Promise<void> {
  loading.value = true
  try {
    const { data } = await axios.get(`/api/review/lcr-sites/${idLcr}`)
    detail.value = data
    confirmedWilOa.value = data.id_wil_oa ?? ''
    bootstrapError.value = null
  } catch (e: any) {
    bootstrapError.value = e.response?.data?.message ?? 'Gagal memuat detail LCR.'
    detail.value = null
  } finally {
    loading.value = false
  }
}

async function fetchTimeline(): Promise<void> {
  try {
    const { data } = await axios.get(`/api/lcr-sites/${idLcr}/approval-timeline`)
    timeline.value = data.data ?? []
    timelineError.value = false
  } catch {
    timeline.value = []
    timelineError.value = true
  }
}

async function fetchWilayahAngkuts(): Promise<void> {
  try {
    const { data } = await createResourceApi('/transport-areas').getAll({ as_list: true })
    wilayahAngkuts.value = data.data
  } catch {
    wilayahAngkuts.value = []
  }
}

async function submitDecision(): Promise<void> {
  submitting.value = true
  try {
    await axios.patch(`/api/review/lcr-sites/${idLcr}/decision`, {
      decision: pendingDecision.value,
      note: note.value.trim() || null,
      id_wil_oa: pendingDecision.value === 'approve' ? confirmedWilOa.value : null,
    })
    success('Berhasil', pendingDecision.value === 'approve' ? 'Keputusan approve tersimpan.' : 'Keputusan reject tersimpan.')
    router.push({ name: 'verification.lcr.index' })
  } catch (e: any) {
    const status = e.response?.status
    if (status === 409) {
      notifyError('Gagal', 'Siklus approval sudah tidak aktif.')
      router.push({ name: 'verification.lcr.index' })
    } else if (status === 422) {
      const errors = e.response?.data?.errors
      notifyError(
        'Gagal',
        errors
          ? ((Object.values(errors)[0] as string[] | undefined)?.[0] ?? 'Periksa kembali input Anda.')
          : (e.response?.data?.message ?? 'Periksa kembali input Anda.'),
      )
    } else {
      notifyError('Gagal', e.response?.data?.message ?? 'Gagal memproses keputusan.')
    }
  } finally {
    submitting.value = false
    confirmOpen.value = false
  }
}

async function resetDecision(): Promise<void> {
  submitting.value = true
  try {
    await axios.patch(`/api/review/lcr-sites/${idLcr}/reset-decision`)
    success('Berhasil', 'Review LCR dibuka ulang.')
    note.value = ''
    pendingDecision.value = 'approve'
    await fetchDetail()
    await fetchTimeline()
  } catch (e: any) {
    notifyError('Gagal', e.response?.data?.message ?? 'Gagal membuka ulang review.')
  } finally {
    submitting.value = false
    confirmResetOpen.value = false
  }
}

function openDecisionConfirm(decision: 'approve' | 'reject'): void {
  pendingDecision.value = decision
  confirmOpen.value = true
}

function goBack(): void {
  router.back()
}

function statusBadgeVariant(status?: string | null): BadgeVariant {
  if (status === 'in_progress' || status === 'pending') return 'soft-pending'
  if (status === 'approved') return 'soft-success'
  if (status === 'rejected') return 'soft-danger'
  return 'soft-dark'
}
</script>

<template>
  <FormPage title="Detail LCR" description="Hasil survei site customer." size="full" layout="sidebar" surface="plain" :show-footer="false" :loading="loading"
    :error="bootstrapError">
    <template #action>
      <Button variant="outline-secondary" @click="goBack">
        <Lucide icon="ArrowLeft" class="mr-2 w-4 h-4" />
        Kembali
      </Button>
    </template>

    <div v-if="!loading && detail" class="space-y-4">
      <LcrHero :detail="detail" :wilayah-angkut-name="wilayahAngkutName" />
      <LcrDetailView :detail="detail" :wilayah-angkut-name="wilayahAngkutName" />
    </div>

    <template #sidebar>
      <CardSection v-if="isInProgress" title="Keputusan">
        <div class="space-y-3">
          <div>
            <FormLabel>
              Wilayah angkut
              <span class="font-normal text-ink-secondary">· wajib untuk Approve</span>
            </FormLabel>
            <FormSelect v-model="confirmedWilOa" :disabled="submitting">
              <option value="">-- Pilih Wilayah --</option>
              <option v-for="w in wilayahAngkuts" :key="w.id" :value="w.id">{{ w.name }}</option>
            </FormSelect>
            <small class="block mt-1 text-caption text-ink-secondary">
              Diisi Marketing: <strong>{{ wilayahAngkutName }}</strong>. Ubah bila kurang sesuai.
            </small>
          </div>

          <div>
            <FormLabel>
              Catatan
              <span class="font-normal text-ink-secondary">· wajib untuk Reject (alasan), opsional untuk Approve</span>
            </FormLabel>
            <FormTextarea v-model="note" rows="3" :disabled="submitting" />
          </div>

          <div class="flex gap-2">
            <Button type="button" variant="outline-danger" class="flex-1 justify-center items-center gap-2"
              :disabled="rejectDisabled" @click="openDecisionConfirm('reject')">
              Reject
            </Button>
            <Button type="button" variant="primary" class="flex-1 justify-center items-center gap-2"
              :disabled="approveDisabled" @click="openDecisionConfirm('approve')">
              Approve
            </Button>
          </div>

          <div v-if="!note.trim() || !confirmedWilOa" class="space-y-0.5 text-caption text-ink-secondary">
            <p v-if="!note.trim()">Reject aktif setelah catatan (alasan) diisi.</p>
            <p v-if="!confirmedWilOa">Approve aktif setelah wilayah angkut dipilih.</p>
          </div>
        </div>
      </CardSection>

      <CardSection v-if="detail" title="Riwayat approval">
        <div v-if="timelineError" class="text-body text-ink-secondary">Riwayat approval tidak tersedia.</div>
        <div v-else-if="!latestCycle" class="text-body text-ink-secondary">Belum ada riwayat approval.</div>
        <div v-else class="space-y-3">
          <Stepper :steps="latestCycle.steps" direction="vertical" size="sm" />

          <details v-if="previousCycles.length" class="group border border-line rounded-lg">
            <summary class="flex justify-between items-center gap-2 px-3 py-2 text-body-strong cursor-pointer list-none">
              <span class="flex items-center gap-1.5">
                <Lucide icon="ChevronRight" class="w-4 h-4 text-ink-secondary group-open:rotate-90 transition-transform" />
                Siklus sebelumnya ({{ previousCycles.length }})
              </span>
            </summary>
            <div class="space-y-4 px-3 pt-1 pb-3">
              <div v-for="group in previousCycles" :key="group.cycle.id_approval" class="space-y-2">
                <Badge :variant="statusBadgeVariant(group.cycle.status)" size="sm">{{ cycleStatusLabel(group.cycle.status) }}</Badge>
                <Stepper :steps="group.steps" direction="vertical" size="sm" />
              </div>
            </div>
          </details>

          <button v-if="isDecided" type="button"
            class="text-caption text-ink-secondary hover:text-ink underline disabled:opacity-50"
            :disabled="submitting" @click="confirmResetOpen = true">
            Buka ulang review…
          </button>
        </div>
      </CardSection>
    </template>
  </FormPage>

  <ConfirmDialog :open="confirmOpen"
    :title="pendingDecision === 'approve' ? 'Setujui LCR site ini?' : 'Tolak LCR site ini?'" :description="pendingDecision === 'approve'
      ? `Site akan dinyatakan lolos verifikasi Logistik dengan wilayah angkut final: ${confirmedWilOaName}.`
      : 'Alasan penolakan akan tercatat di riwayat approval.'"
    :confirm-text="pendingDecision === 'approve' ? 'Ya, Setujui' : 'Ya, Tolak'"
    :icon="pendingDecision === 'approve' ? 'Check' : 'X'"
    :icon-class="pendingDecision === 'approve' ? 'bg-primary/10 text-primary' : 'bg-danger/10 text-danger'"
    :variant="pendingDecision === 'approve' ? 'primary' : 'danger'" :loading="submitting" @close="confirmOpen = false"
    @confirm="submitDecision" />

  <ConfirmDialog :open="confirmResetOpen" title="Buka ulang review LCR ini?"
    description="Siklus approval baru akan dimulai." confirm-text="Ya, Buka Ulang" icon="RotateCcw"
    icon-class="bg-warning-subtle text-warning-text" variant="warning" :loading="submitting" @close="confirmResetOpen = false"
    @confirm="resetDecision" />
</template>
