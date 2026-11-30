import { computed, reactive, ref } from 'vue'
import axios from 'axios'
import { cloneDeep, isEqual } from 'lodash'

import { useNotification } from '@/components/SystemDesign/Notification/useNotification'
import { buildDraftFromCustomer } from '@/utils/customer-document'
import type { CustomerAddressDraft, CustomerDataDraft, CustomerDataSection } from '@/types'

export type CustomerDataPayload = {
  corporate?: Record<string, unknown>
  head_office?: Record<string, unknown>
  npwp?: Record<string, unknown>
  payment?: Record<string, unknown>
}

export type CustomerDataSaveResult =
  | { ok: true; customer: any }
  | { ok: false; status: number | null }

const ADDRESS_PAYLOAD_FIELDS = [
  'address_line',
  'province_id',
  'regency_id',
  'district_id',
  'village_id',
  'postal_code',
] as const

function sectionOfErrorKey(key: string): CustomerDataSection | null {
  if (key.startsWith('corporate.')) return 'corporate'
  if (key.startsWith('head_office.') || key.startsWith('npwp.')) return 'address'
  if (key.startsWith('payment.')) return 'payment'
  return null
}

function pickAddressPayload(block: CustomerAddressDraft): Record<string, string> {
  const result: Record<string, string> = {}
  for (const field of ADDRESS_PAYLOAD_FIELDS) result[field] = block[field]
  return result
}

export function useCustomerDataDraft(idCustomer: number) {
  const { success, error: notifyError } = useNotification()

  const baseline = ref<CustomerDataDraft>(buildDraftFromCustomer(null))
  const draft = reactive<CustomerDataDraft>(buildDraftFromCustomer(null))
  const errors = ref<Record<string, string>>({})
  const saving = ref(false)
  const revision = ref(0)

  const dirty = {
    corporate: computed(() => !isEqual(draft.corporate, baseline.value.corporate)),
    address: computed(() => !isEqual(draft.address, baseline.value.address)),
    payment: computed(() => !isEqual(draft.payment, baseline.value.payment)),
  }

  const anyDirty = computed(() => dirty.corporate.value || dirty.address.value || dirty.payment.value)

  const dirtySectionCount = computed(
    () => [dirty.corporate.value, dirty.address.value, dirty.payment.value].filter(Boolean).length,
  )

  function sectionErrorCount(section: CustomerDataSection): number {
    return Object.keys(errors.value).filter((key) => sectionOfErrorKey(key) === section).length
  }

  const sectionsWithErrors = computed<CustomerDataSection[]>(() =>
    (['corporate', 'address', 'payment'] as CustomerDataSection[]).filter(
      (section) => sectionErrorCount(section) > 0,
    ),
  )

  function applyDraft(source: CustomerDataDraft): void {
    Object.assign(draft.corporate, cloneDeep(source.corporate))
    Object.assign(draft.address.head_office, cloneDeep(source.address.head_office))
    Object.assign(draft.address.npwp, cloneDeep(source.address.npwp))
    Object.assign(draft.payment, cloneDeep(source.payment))
  }

  function seed(customer: any): void {
    const next = buildDraftFromCustomer(customer)
    baseline.value = cloneDeep(next)
    applyDraft(next)
    errors.value = {}
    revision.value++
  }

  function buildPayload(): CustomerDataPayload {
    const payload: CustomerDataPayload = {}

    if (dirty.corporate.value) {
      payload.corporate = { ...draft.corporate }
    }

    if (dirty.address.value) {
      const base = baseline.value.address
      if (!isEqual(pickAddressPayload(draft.address.head_office), pickAddressPayload(base.head_office))) {
        payload.head_office = pickAddressPayload(draft.address.head_office)
      }
      if (!isEqual(pickAddressPayload(draft.address.npwp), pickAddressPayload(base.npwp))) {
        payload.npwp = pickAddressPayload(draft.address.npwp)
      }
    }

    if (dirty.payment.value) {
      const isCredit = draft.payment.payment_term === 'CREDIT'
      const rawDays = draft.payment.payment_term_days
      const hasDays = rawDays !== null && (rawDays as unknown) !== ''

      payload.payment = {
        ...draft.payment,
        payment_term_days: isCredit && hasDays ? Number(rawDays) : null,
        payment_term_basis: isCredit ? draft.payment.payment_term_basis : '',
      }
    }

    return payload
  }

  async function save(): Promise<CustomerDataSaveResult> {
    if (saving.value || !anyDirty.value) return { ok: false, status: null }

    saving.value = true
    errors.value = {}

    try {
      const response = await axios.put(`/api/customers/${idCustomer}`, buildPayload())
      const customer = response.data.data
      seed(customer)
      success('Berhasil', response.data.message ?? 'Data customer berhasil diperbarui.')
      return { ok: true, customer }
    } catch (e: any) {
      const status: number | null = e.response?.status ?? null
      const message: string | undefined = e.response?.data?.message

      if (status === 422) {
        const raw: Record<string, string[]> = e.response?.data?.errors ?? {}
        const next: Record<string, string> = {}
        for (const [key, messages] of Object.entries(raw)) next[key] = messages?.[0] ?? ''
        errors.value = next
        notifyError('Gagal', message ?? 'Periksa kembali input Anda.')
      } else {
        notifyError('Gagal', message ?? 'Gagal menyimpan data customer.')
      }

      return { ok: false, status }
    } finally {
      saving.value = false
    }
  }

  function reset(section?: CustomerDataSection): void {
    const base = baseline.value
    const sections: CustomerDataSection[] = section ? [section] : ['corporate', 'address', 'payment']

    for (const target of sections) {
      if (target === 'corporate') Object.assign(draft.corporate, cloneDeep(base.corporate))
      if (target === 'address') {
        Object.assign(draft.address.head_office, cloneDeep(base.address.head_office))
        Object.assign(draft.address.npwp, cloneDeep(base.address.npwp))
      }
      if (target === 'payment') Object.assign(draft.payment, cloneDeep(base.payment))
    }

    errors.value = Object.fromEntries(
      Object.entries(errors.value).filter(([key]) => {
        const owner = sectionOfErrorKey(key)
        return owner === null || !sections.includes(owner)
      }),
    )
    revision.value++
  }

  return {
    draft,
    dirty,
    anyDirty,
    dirtySectionCount,
    errors,
    sectionErrorCount,
    sectionsWithErrors,
    saving,
    revision,
    seed,
    save,
    reset,
  }
}
