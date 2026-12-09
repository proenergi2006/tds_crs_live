<template>
  <FormModal
    :open="open"
    :title="scheduleOnly ? 'Atur jadwal' : 'Isian angkutan'"
    :description="deliveryOrder ? `Delivery Order ${deliveryOrder.number}` : undefined"
    :loading="saving"
    :error="formError"
    :submit-disabled="optionsLoading || !!optionsError"
    @close="emit('close')"
    @submit="submit"
  >
    <div v-if="optionsError" class="space-y-3">
      <Alert variant="soft-danger" class="flex items-start gap-2">
        <Lucide icon="AlertTriangle" class="mt-0.5 w-4 h-4 shrink-0" />
        <span>{{ optionsError }}</span>
      </Alert>

      <Button type="button" variant="outline-secondary" class="inline-flex items-center gap-2" @click="loadOptions">
        <Lucide icon="RefreshCw" class="w-4 h-4" />
        Coba lagi
      </Button>
    </div>

    <div v-else class="space-y-4">
      <div v-if="optionsLoading" class="flex items-center gap-2 text-caption">
        <Lucide icon="Loader2" class="w-4 h-4 animate-spin" />
        Memuat daftar armada dan personel
      </div>

      <div class="space-y-3">
        <div class="text-overline">Jadwal</div>

        <div class="gap-3 grid grid-cols-1 sm:grid-cols-2">
          <DateField
            v-model="form.loadingDate"
            label="Estimasi muat"
            :error="fieldError('loadingDate')"
            @update:model-value="serverErrors.loadingDate = undefined"
          />

          <div>
            <FormLabel for="delivery-order-transport-loading-time">Jam muat</FormLabel>
            <TimeField id="delivery-order-transport-loading-time" v-model="form.loadingTime" />
          </div>

          <DateField
            v-model="form.arrivalDate"
            label="Estimasi bongkar"
            :error="fieldError('arrivalDate')"
            @update:model-value="serverErrors.arrivalDate = undefined"
          />

          <div>
            <FormLabel for="delivery-order-transport-arrival-time">Jam bongkar</FormLabel>
            <TimeField id="delivery-order-transport-arrival-time" v-model="form.arrivalTime" />
          </div>
        </div>
      </div>

      <div v-if="!scheduleOnly" class="space-y-3 pt-3 border-slate-100 border-t">
        <div class="text-overline">
          Armada &amp; personel <span class="font-normal normal-case text-caption">(opsional)</span>
        </div>

        <div class="gap-3 grid grid-cols-1 sm:grid-cols-2">
          <div>
            <FormLabel for="delivery-order-transport-unit">{{ unitLabel }}</FormLabel>
            <FormSelect
              id="delivery-order-transport-unit"
              :model-value="form.unitId ?? ''"
              :disabled="optionsLoading"
              :class="fieldError('unit') ? 'border-rose-500' : ''"
              @update:model-value="setUnit"
            >
              <option value="">-- Belum dipilih --</option>
              <option v-for="option in unitOptions" :key="option.id" :value="option.id">
                {{ option.label }}
              </option>
            </FormSelect>
            <small v-if="fieldError('unit')" class="text-caption !text-rose-600">{{ fieldError('unit') }}</small>
          </div>

          <div>
            <FormLabel for="delivery-order-transport-driver">{{ personnelLabel }}</FormLabel>
            <FormSelect
              id="delivery-order-transport-driver"
              :model-value="form.driverId ?? ''"
              :disabled="optionsLoading"
              :class="fieldError('driver') ? 'border-rose-500' : ''"
              @update:model-value="setDriver"
            >
              <option value="">-- Belum dipilih --</option>
              <option v-for="option in personnelOptions" :key="option.id" :value="option.id">
                {{ option.name }}
              </option>
            </FormSelect>
            <small v-if="fieldError('driver')" class="text-caption !text-rose-600">{{ fieldError('driver') }}</small>
          </div>
        </div>
      </div>
    </div>
  </FormModal>
</template>

<script setup lang="ts">
import { computed, reactive, ref, watch } from 'vue'
import { useVuelidate } from '@vuelidate/core'
import { helpers } from '@vuelidate/validators'
import axios from 'axios'

import Alert from '@/components/Base/Alert'
import Button from '@/components/Base/Button'
import { FormLabel, FormSelect } from '@/components/Base/Form'
import Lucide from '@/components/Base/Lucide'
import DateField from '@/components/SystemDesign/Form/DateField.vue'
import FormModal from '@/components/SystemDesign/Form/FormModal.vue'
import TimeField from '@/components/SystemDesign/Form/TimeField.vue'
import { useNotification } from '@/components/SystemDesign/Notification/useNotification'
import { actionErrorMessage } from '@/utils/http-error-route'
import type { DeliveryOrderTransportFormValues, DeliveryTransportType, LogisticMasterRow, PoTransporterTrip } from '@/types'

import { buildDeliveryOrderTransportPayload, combineDateTime, splitDateTime } from '../payload'
import { TRANSPORT_TYPE_LABEL } from '../transportType'

interface UnitOption {
  id: number
  label: string
  inactive: boolean
}

interface PersonnelOption {
  id: number
  name: string
  inactive: boolean
}

type FieldKey = 'unit' | 'driver' | 'loadingDate' | 'arrivalDate'

const props = withDefaults(
  defineProps<{
    open: boolean
    deliveryOrder: PoTransporterTrip | null
    transportType: DeliveryTransportType
    transporterId: number
    scheduleOnly?: boolean
  }>(),
  { scheduleOnly: false },
)

const emit = defineEmits<{
  (e: 'close'): void
  (e: 'saved'): void
}>()

const { success, error: notifyError, info } = useNotification()

const emptyValues = (): DeliveryOrderTransportFormValues => ({
  unitId: null,
  driverId: null,
  loadingDate: '',
  loadingTime: '',
  arrivalDate: '',
  arrivalTime: '',
})

const form = reactive<DeliveryOrderTransportFormValues>(emptyValues())
const original = ref<DeliveryOrderTransportFormValues>(emptyValues())
const unitOptions = ref<UnitOption[]>([])
const personnelOptions = ref<PersonnelOption[]>([])
const optionsLoading = ref(false)
const optionsError = ref('')
const saving = ref(false)
const formError = ref<string | null>(null)
const serverErrors = ref<Partial<Record<FieldKey, string>>>({})

const unitLabel = computed(() => TRANSPORT_TYPE_LABEL[props.transportType])

const personnelLabel = computed(() => (props.transportType === 'truck' ? 'Sopir' : 'Personel'))

const rules = {
  arrivalDate: {
    notBeforeLoading: helpers.withMessage('Estimasi bongkar tidak boleh sebelum estimasi muat.', () => {
      const loading = combineDateTime(form.loadingDate, form.loadingTime)
      const arrival = combineDateTime(form.arrivalDate, form.arrivalTime)

      return loading === null || arrival === null || arrival >= loading
    }),
  },
}

const v$ = useVuelidate(rules, form)

watch(
  () => props.open,
  isOpen => {
    if (!isOpen) return

    resetForm()
    if (!props.scheduleOnly) void loadOptions()
  },
)

function fieldError(field: FieldKey): string {
  if (serverErrors.value[field]) return serverErrors.value[field] as string
  if (field === 'arrivalDate') return v$.value.arrivalDate.$errors[0]?.$message?.toString() ?? ''

  return ''
}

function resetForm(): void {
  const loading = splitDateTime(props.deliveryOrder?.estimated_loading_at ?? null)
  const arrival = splitDateTime(props.deliveryOrder?.estimated_arrival_at ?? null)

  const values: DeliveryOrderTransportFormValues = {
    unitId: props.deliveryOrder?.unit?.truck_id ?? props.deliveryOrder?.unit?.vessel_id ?? null,
    driverId: props.deliveryOrder?.driver?.personnel_id ?? null,
    loadingDate: loading.date,
    loadingTime: loading.time,
    arrivalDate: arrival.date,
    arrivalTime: arrival.time,
  }

  Object.assign(form, values)
  original.value = { ...values }
  serverErrors.value = {}
  formError.value = null
  optionsError.value = ''
  v$.value.$reset()
}

async function fetchRows(path: string): Promise<LogisticMasterRow[]> {
  const { data } = await axios.get<{ data: LogisticMasterRow[] }>(path, { params: { as_list: true } })

  return data.data
}

function isOwnActive(row: LogisticMasterRow): boolean {
  return row.transporter?.id === props.transporterId && row.is_active
}

async function loadOptions(): Promise<void> {
  optionsLoading.value = true
  optionsError.value = ''

  try {
    const [unitRows, personnelRows] = await Promise.all([
      fetchRows(props.transportType === 'truck' ? '/api/trucks' : '/api/vessels'),
      fetchRows('/api/personnels'),
    ])

    const attachedUnitId = original.value.unitId
    const attachedDriverId = original.value.driverId

    const unitLabelOf = (row: LogisticMasterRow): string =>
      (props.transportType === 'truck' ? row.license_plate : row.name) ?? `#${row.id}`

    unitOptions.value = unitRows
      .filter(row => isOwnActive(row) || row.id === attachedUnitId)
      .map(row => {
        const inactive = !isOwnActive(row)

        return { id: row.id, label: inactive ? `${unitLabelOf(row)} (nonaktif)` : unitLabelOf(row), inactive }
      })

    if (attachedUnitId !== null && !unitOptions.value.some(option => option.id === attachedUnitId)) {
      unitOptions.value.push({
        id: attachedUnitId,
        label: `${props.deliveryOrder?.unit?.label ?? `#${attachedUnitId}`} (nonaktif)`,
        inactive: true,
      })
    }

    personnelOptions.value = personnelRows
      .filter(row => isOwnActive(row) || row.id === attachedDriverId)
      .map(row => {
        const inactive = !isOwnActive(row)
        const name = row.name ?? `#${row.id}`

        return { id: row.id, name: inactive ? `${name} (nonaktif)` : name, inactive }
      })

    if (attachedDriverId !== null && !personnelOptions.value.some(option => option.id === attachedDriverId)) {
      personnelOptions.value.push({
        id: attachedDriverId,
        name: `${props.deliveryOrder?.driver?.name ?? `#${attachedDriverId}`} (nonaktif)`,
        inactive: true,
      })
    }
  } catch (e: any) {
    optionsError.value = actionErrorMessage(e, 'Gagal memuat daftar armada dan personel.')
  } finally {
    optionsLoading.value = false
  }
}

function setUnit(value: string): void {
  form.unitId = value === '' ? null : Number(value)
  serverErrors.value.unit = undefined
}

function setDriver(value: string): void {
  form.driverId = value === '' ? null : Number(value)
  serverErrors.value.driver = undefined
}

function applyServerErrors(errors: Record<string, string[]>): void {
  const first = (key: string): string | undefined => errors[key]?.[0]

  serverErrors.value = {
    unit: first('truck_id') ?? first('vessel_id'),
    driver: first('driver_personnel_id'),
    loadingDate: first('estimated_loading_at'),
    arrivalDate: first('estimated_arrival_at'),
  }
}

async function submit(): Promise<void> {
  if (saving.value || !props.deliveryOrder) return

  serverErrors.value = {}
  formError.value = null

  if (!(await v$.value.$validate())) {
    notifyError('Gagal', 'Harap periksa isian Anda.')

    return
  }

  const payload = buildDeliveryOrderTransportPayload(form, original.value, props.transportType)

  if (Object.keys(payload).length === 0) {
    info('Info', 'Tidak ada perubahan.')
    emit('close')

    return
  }

  saving.value = true

  try {
    await axios.patch(`/api/delivery-orders/${props.deliveryOrder.id}/transport-details`, payload)
    success('Berhasil', props.scheduleOnly ? 'Jadwal disimpan.' : 'Isian angkutan disimpan.')
    emit('saved')
    emit('close')
  } catch (e: any) {
    const status = e.response?.status

    if (status === 422 && e.response?.data?.errors) {
      applyServerErrors(e.response.data.errors)
      formError.value = 'Harap periksa isian Anda.'
      notifyError('Gagal', actionErrorMessage(e, 'Gagal menyimpan isian angkutan.'))
    } else if (status === 422) {
      formError.value = actionErrorMessage(e, 'Isian angkutan tidak bisa disimpan.')
    } else if (status === 409 || status === 403) {
      notifyError('Gagal', actionErrorMessage(e, 'Isian angkutan tidak bisa disimpan.'))
      emit('saved')
      emit('close')
    } else {
      notifyError('Gagal', actionErrorMessage(e, 'Gagal menyimpan isian angkutan.'))
    }
  } finally {
    saving.value = false
  }
}
</script>
