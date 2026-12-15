<template>
  <Dialog :open="open" size="xl" @close="emit('close')">
    <Dialog.Panel class="flex flex-col mt-4 p-0 max-h-[calc(100vh-7rem)] overflow-hidden">
      <Dialog.Title class="justify-between gap-3 px-4 py-4 sm:px-5 border-line shrink-0">
        <h2 class="text-section-title">Detail Activity Log</h2>

        <button type="button" title="Tutup"
          class="hover:bg-subtle p-1 rounded-lg text-ink-tertiary hover:text-ink-secondary transition"
          @click="emit('close')">
          <Lucide icon="X" class="w-5 h-5" />
        </button>
      </Dialog.Title>

      <Dialog.Description class="space-y-4 flex-1 min-h-0 overflow-y-auto">
        <div v-if="loading" class="py-10 text-body text-center">Memuat detail...</div>

        <div v-else-if="errorMessage" class="flex flex-col items-center gap-3 py-10 text-center">
          <p class="text-body">{{ errorMessage }}</p>
          <Button type="button" variant="outline-secondary" @click="fetchDetail">Coba lagi</Button>
        </div>

        <template v-else-if="detail">
          <CardSection title="Kejadian">
            <DetailList :items="eventItems" :columns="2" :collapse-empty="false">
              <template #value-subject>
                <template v-if="detail.subject">
                  <div>{{ detail.subject.label || '—' }}</div>
                  <div class="text-caption">{{ subjectCaption }}</div>
                </template>
                <template v-else>—</template>
              </template>

              <template #value-causer>
                <div>{{ causerName }}</div>
                <div v-if="detail.role" class="text-caption">{{ detail.role.name }}</div>
              </template>
            </DetailList>

            <DetailList :items="[{ label: 'Perangkat', value: detail.user_agent }]" :columns="1"
              :collapse-empty="false" />
          </CardSection>

          <CardSection v-if="changeView.diff" title="Perubahan" flush>
            <template #action>
              <span class="text-caption">{{ changeView.diff.length }} field</span>
            </template>

            <div v-if="changeView.permissionName !== null" class="px-4 py-2.5 border-line border-b text-body">
              Permission: <span class="text-body-strong [overflow-wrap:anywhere]">{{ changeView.permissionName }}</span>
            </div>

            <SimpleTable min-width="600px" class="!border-0 !rounded-none">
              <template #head>
                <tr>
                  <th class="w-40 text-left sm:w-52">Field</th>
                  <th class="text-left">Sebelum</th>
                  <th class="text-left">Sesudah</th>
                </tr>
              </template>

              <tr v-for="row in changeView.diff" :key="row.field" class="align-top">
                <td><code class="[overflow-wrap:anywhere]">{{ row.field }}</code></td>
                <td class="text-body">
                  <ActivityValue :value="row.before" />
                </td>
                <td class="text-body">
                  <ActivityValue :value="row.after" />
                </td>
              </tr>
            </SimpleTable>
          </CardSection>

          <CardSection v-if="changeView.single" :title="changeView.single.title" flush>
            <template v-if="changeView.single.emptyCount > 0" #action>
              <FormCheck>
                <FormCheck.Input id="activity-log-show-empty-fields" v-model="showEmptyFields" type="checkbox"
                  class="border" />
                <FormCheck.Label for="activity-log-show-empty-fields" class="text-caption">
                  Tampilkan field kosong ({{ changeView.single.emptyCount }})
                </FormCheck.Label>
              </FormCheck>
            </template>

            <div v-if="changeView.permissionName !== null" class="px-4 py-2.5 border-line border-b text-body">
              Permission: <span class="text-body-strong [overflow-wrap:anywhere]">{{ changeView.permissionName }}</span>
            </div>

            <SimpleTable min-width="600px" class="!border-0 !rounded-none">
              <template #head>
                <tr>
                  <th class="w-40 text-left sm:w-52">Field</th>
                  <th class="text-left">Nilai</th>
                </tr>
              </template>

              <tr v-for="row in visibleSingleRows" :key="row.field" class="align-top">
                <td><code class="[overflow-wrap:anywhere]">{{ row.field }}</code></td>
                <td class="text-body">
                  <ActivityValue :value="row.value" />
                </td>
              </tr>
            </SimpleTable>
          </CardSection>

          <CardSection v-if="changeView.lists" title="Perubahan">
            <div class="gap-4 grid grid-cols-1 sm:grid-cols-2">
              <div v-for="list in changeView.lists" :key="list.label" class="min-w-0">
                <div class="text-caption">{{ list.label }} ({{ list.items.length }})</div>

                <ul v-if="list.items.length" class="space-y-1 mt-1 pl-5 text-body list-disc">
                  <li v-for="(entry, index) in list.items" :key="index">
                    <ActivityValue :value="entry" />
                  </li>
                </ul>
                <div v-else class="mt-1 text-body">-</div>
              </div>
            </div>
          </CardSection>

          <CardSection v-if="changeView.details.length" title="Rincian">
            <DetailList :items="changeView.details" :columns="2" :collapse-empty="false">
              <template #item="{ index }">
                <ActivityValue :value="changeView.details[index].content" />
              </template>
            </DetailList>
          </CardSection>
        </template>
      </Dialog.Description>

      <Dialog.Footer class="flex justify-end px-4 py-4 sm:px-5 border-line shrink-0">
        <Button type="button" variant="outline-secondary" @click="emit('close')">Tutup</Button>
      </Dialog.Footer>
    </Dialog.Panel>
  </Dialog>
</template>

<script setup lang="ts">
import { computed, ref, watch } from 'vue'

import Button from '@/components/Base/Button'
import { FormCheck } from '@/components/Base/Form'
import { Dialog } from '@/components/Base/Headless'
import Lucide from '@/components/Base/Lucide'

import DetailList from '@/components/SystemDesign/Data/DetailList.vue'
import SimpleTable from '@/components/SystemDesign/Data/SimpleTable.vue'
import CardSection from '@/components/SystemDesign/Page/CardSection.vue'

import { formatDateTime } from '@/utils/format'
import { actionErrorMessage } from '@/utils/http-error-route'
import { createResourceApi } from '@/utils/resourceApi'
import type { ActivityLogDetail, ApiResponse } from '@/types'

import ActivityValue from './ActivityValue.vue'

const props = defineProps<{
  open: boolean
  logId: number | null
}>()

const emit = defineEmits<{
  (e: 'close'): void
}>()

const activityLogApi = createResourceApi('/activity-logs')

const DETAIL_LABELS = new Map([
  ['identifier', 'Email yang dicoba'],
  ['reason', 'Alasan'],
  ['target', 'User yang diimpersonasi'],
  ['confirmed_count', 'Jumlah harga dikonfirmasi'],
])

const detail = ref<ActivityLogDetail | null>(null)
const loading = ref(false)
const errorMessage = ref('')
const showEmptyFields = ref(false)
let latestRequest = 0

const eventItems = computed(() => {
  const log = detail.value
  if (!log) return []

  return [
    { label: 'Aktivitas', value: log.description },
    { label: 'Waktu', value: formatDateTime(log.created_at) },
    { key: 'subject', label: 'Data' },
    { key: 'causer', label: 'Pelaku' },
    ...(log.impersonator ? [{ label: 'Diimpersonasi oleh', value: log.impersonator.name }] : []),
    { label: 'Alamat IP', value: log.ip_address },
    ...(log.from_state ? [{ label: 'Status sebelum', value: log.from_state }] : []),
    ...(log.to_state ? [{ label: 'Status sesudah', value: log.to_state }] : []),
  ]
})

const subjectCaption = computed(() => {
  const subject = detail.value?.subject
  if (!subject) return ''

  return subject.id === null ? subject.type_label : `${subject.type_label} #${subject.id}`
})

const causerName = computed(() => {
  if (detail.value?.causer) return detail.value.causer.name

  return detail.value?.event === 'auth.login_failed' ? 'Tidak dikenal' : 'System'
})

const changeView = computed(() => {
  const remaining = new Map(toPropertyEntries(detail.value?.properties))

  const oldValues = takeRecord(remaining, 'old')
  const newValues = takeRecord(remaining, 'attributes')

  const diff = oldValues && newValues ? buildDiffRows(oldValues, newValues) : null
  const singleValues = diff ? null : (newValues ?? oldValues)
  const single = singleValues ? buildSingleTable(singleValues, singleTitle(newValues !== null)) : null

  let permissionName: string | null = null
  const permission = remaining.get('permission')

  if ((diff || single) && typeof permission === 'string') {
    permissionName = permission
    remaining.delete('permission')
  }

  const added = takeArray(remaining, 'added')
  const removed = takeArray(remaining, 'removed')

  const lists = added || removed
    ? [{ label: 'Ditambahkan', items: added ?? [] }, { label: 'Dicabut', items: removed ?? [] }]
    : null

  const details = Array.from(remaining, ([key, value]) => ({
    label: DETAIL_LABELS.get(key) ?? key,
    content: toDetailContent(key, value),
  }))

  return { diff, single, permissionName, lists, details }
})

const visibleSingleRows = computed(() => {
  const rows = changeView.value.single?.rows ?? []

  return showEmptyFields.value ? rows : rows.filter(row => !isEmptyValue(row.value))
})

watch(
  () => [props.open, props.logId] as const,
  ([open, logId]) => {
    if (!open || logId === null) {
      latestRequest++

      if (open) {
        detail.value = null
        loading.value = false
      }
      return
    }

    detail.value = null
    errorMessage.value = ''
    showEmptyFields.value = false
    fetchDetail()
  },
  { immediate: true },
)

async function fetchDetail(): Promise<void> {
  if (props.logId === null) return

  const requestId = ++latestRequest
  loading.value = true
  errorMessage.value = ''

  try {
    const response = await activityLogApi.getById(props.logId)
    if (requestId !== latestRequest) return

    detail.value = (response.data as ApiResponse<ActivityLogDetail>).data
  } catch (error) {
    if (requestId !== latestRequest) return

    errorMessage.value = actionErrorMessage(error, 'Gagal memuat detail log.')
  } finally {
    if (requestId === latestRequest) loading.value = false
  }
}

function toPropertyEntries(properties: unknown): [string, unknown][] {
  if (isRecord(properties)) return Object.entries(properties)
  if (properties === null || properties === undefined) return []

  return [['properties', properties]]
}

function takeRecord(source: Map<string, unknown>, key: string): Record<string, unknown> | null {
  const value = source.get(key)
  if (!isRecord(value)) return null

  source.delete(key)
  return value
}

function takeArray(source: Map<string, unknown>, key: string): unknown[] | null {
  const value = source.get(key)
  if (!Array.isArray(value)) return null

  source.delete(key)
  return value
}

function buildDiffRows(oldValues: Record<string, unknown>, newValues: Record<string, unknown>) {
  const before = new Map(Object.entries(oldValues))
  const after = new Map(Object.entries(newValues))
  const fields = Array.from(new Set([...after.keys(), ...before.keys()]))

  return fields.map(field => ({ field, before: before.get(field), after: after.get(field) }))
}

function buildSingleTable(values: Record<string, unknown>, title: string) {
  const rows = Object.entries(values).map(([field, value]) => ({ field, value }))

  return { title, rows, emptyCount: rows.filter(row => isEmptyValue(row.value)).length }
}

function singleTitle(hasNewValues: boolean): string {
  if (!hasNewValues) return 'Data yang dihapus'

  return detail.value?.event === 'restored' ? 'Data yang dipulihkan' : 'Data yang ditambahkan'
}

function toDetailContent(key: string, value: unknown): unknown {
  if (key === 'reason' && value === 'two_factor') return 'Kode 2FA salah'
  if (key === 'target' && isRecord(value) && typeof value.name === 'string') return value.name

  return value
}

function isRecord(value: unknown): value is Record<string, unknown> {
  if (typeof value !== 'object' || value === null) return false

  // array kosong sengaja lolos, server bisa kirim objek kosong sebagai []
  return !Array.isArray(value) || value.length === 0
}

function isEmptyValue(value: unknown): boolean {
  return value === null || value === undefined || value === ''
}
</script>
