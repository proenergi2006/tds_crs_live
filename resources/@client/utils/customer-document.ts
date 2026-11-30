import { incoTermsOptions, paymentMethodOptions } from '@/pages/CustomerOnboarding/optionSets'
import type {
  CustomerAddressDraft,
  CustomerDataDraft,
  CustomerDocumentContact,
  CustomerDocumentModel,
  CustomerDocumentOtherAddress,
} from '@/types'

export const PRICING_METHOD_DOCUMENT_OPTIONS = ['Discount Pricelist', 'Quotation']

export const PAYMENT_METHOD_DOCUMENT_OPTIONS: string[] = paymentMethodOptions

export const PAYMENT_TERM_DOCUMENT_OPTIONS = [
  { code: 'CBD', label: 'Cash Before Delivery (CBD)' },
  { code: 'COD', label: 'Cash on Delivery (COD)' },
  { code: 'CREDIT', label: 'Credit' },
]

export const TERM_BASIS_DOCUMENT_OPTIONS = [
  { code: 'days_after_delivery', label: 'After Delivery' },
  { code: 'days_after_invoice_received', label: 'After Invoice Received' },
]

type AddressFormatInput = Pick<
  CustomerAddressDraft,
  'address_line' | 'province_name' | 'regency_name' | 'district_name' | 'village_name' | 'postal_code'
>

const ADMIN_PREFIX = /^(kabupaten|kab\.|kota administrasi|kota adm\.|kota|provinsi|daerah khusus ibukota)\s+/i

function text(value: unknown): string {
  return value === null || value === undefined ? '' : String(value)
}

function isBlank(value: unknown): boolean {
  return value === null || value === undefined || String(value).trim() === ''
}

function regionId(value: unknown): string {
  return value === null || value === undefined || value === '' ? '' : String(value)
}

function emptyAddressDraft(): CustomerAddressDraft {
  return {
    address_line: '',
    province_id: '',
    regency_id: '',
    district_id: '',
    village_id: '',
    postal_code: '',
    province_name: '',
    regency_name: '',
    district_name: '',
    village_name: '',
  }
}

function addressDraftFromRecord(record: any): CustomerAddressDraft {
  if (!record) return emptyAddressDraft()

  return {
    address_line: text(record.address_line),
    province_id: regionId(record.province_id),
    regency_id: regionId(record.regency_id),
    district_id: regionId(record.district_id),
    village_id: regionId(record.village_id),
    postal_code: text(record.postal_code),
    province_name: text(record.province?.name),
    regency_name: text(record.regency?.name),
    district_name: text(record.district?.name),
    village_name: text(record.village?.name),
  }
}

export function buildDraftFromCustomer(customer: any): CustomerDataDraft {
  const addresses: any[] = Array.isArray(customer?.addresses) ? customer.addresses : []
  const headOffice = addresses.find((item) => item.address_type === 'head_office')
  const npwp = addresses.find((item) => item.address_type === 'registered_npwp')
  const payment = customer?.payment ?? {}
  const termDays = payment.payment_term_days

  return {
    corporate: {
      company_name: text(customer?.company_name),
      parent_company: text(customer?.parent_company),
      phone: text(customer?.phone),
      email: text(customer?.email),
      website: text(customer?.website),
      business_type: text(customer?.business_type),
      business_type_other: text(customer?.business_type_other),
      ownership_type: text(customer?.ownership_type),
      ownership_type_other: text(customer?.ownership_type_other),
      inco_terms: text(customer?.inco_terms),
      inco_terms_other: text(customer?.inco_terms_other),
    },
    address: {
      head_office: addressDraftFromRecord(headOffice),
      npwp: addressDraftFromRecord(npwp),
    },
    payment: {
      payment_schedule: text(payment.payment_schedule),
      payment_schedule_other: text(payment.payment_schedule_other),
      payment_method: text(payment.payment_method),
      payment_method_other: text(payment.payment_method_other),
      invoice: !!payment.invoice,
      extra_notes: text(payment.extra_notes),
      bank_name: text(payment.bank_name),
      account_number: text(payment.account_number),
      bank_address: text(payment.bank_address),
      currency: text(payment.currency),
      credit_facility: !!payment.credit_facility,
      creditor: text(payment.creditor),
      payment_term: text(payment.payment_term),
      payment_term_days: termDays === null || termDays === undefined || termDays === '' ? null : Number(termDays),
      payment_term_basis: text(payment.payment_term_basis),
    },
  }
}

export function formatDocumentAddress(address: AddressFormatInput | null): string {
  if (!address) return ''

  const line = (address.address_line ?? '').trim()

  const alreadyWritten = (name: string | null | undefined): boolean => {
    if (!name) return true
    const core = name.replace(ADMIN_PREFIX, '').trim()
    return line !== '' && line.toLowerCase().includes(core.toLowerCase())
  }

  const parts: string[] = []
  if (line) parts.push(line)

  const regionNames = [address.village_name, address.district_name, address.regency_name, address.province_name]
  for (const name of regionNames) {
    if (name && !alreadyWritten(name)) parts.push(name)
  }

  if (!isBlank(address.postal_code) && !/\b\d{5}\b/.test(line)) parts.push(address.postal_code)

  return parts.join(', ')
}

export function joinPhones(phone: string | null | undefined, mobile: string | null | undefined): string[] {
  const seen = new Set<string>()
  const result: string[] = []

  for (const value of [phone, mobile]) {
    if (!value || value.trim() === '') continue
    const digits = value.replace(/\D/g, '')
    if (seen.has(digits)) continue
    seen.add(digits)
    result.push(value)
  }

  return result
}

function resolveOther(value: string, other: string): string {
  return value === 'Other' ? other : value
}

function resolveIncoTerms(code: string, other: string): string {
  if (!code) return ''
  if (code === 'Other') return other
  return incoTermsOptions.find((option) => option.code === code)?.label ?? code
}

function otherAddressTypeLabel(type: string): string {
  if (type === 'billing') return 'Billing'
  if (type === 'correspondence') return 'Correspondence'
  return type.charAt(0).toUpperCase() + type.slice(1)
}

const EXCLUDED_OTHER_ADDRESS_TYPES = ['head_office', 'registered_npwp', 'site_address']

function buildOtherAddresses(records: any[]): CustomerDocumentOtherAddress[] {
  return records
    .filter((record) => !EXCLUDED_OTHER_ADDRESS_TYPES.includes(record.address_type))
    .map((record) => ({
      type_label: otherAddressTypeLabel(text(record.address_type)),
      address_line: text(record.address_line),
      province: text(record.province?.name),
      regency: text(record.regency?.name),
      district: text(record.district?.name),
      village: text(record.village?.name),
      postal_code: text(record.postal_code),
    }))
}

export function buildCustomerDocumentModel(input: {
  draft: CustomerDataDraft
  calculateMethod: string | null
  otherAddresses: any[]
  contacts: CustomerDocumentContact[]
  marketingName: string | null
  hasPayment: boolean
}): CustomerDocumentModel {
  const { draft } = input
  const corporate = draft.corporate
  const payment = draft.payment

  const contacts = input.contacts
    .filter((contact) => contact.id_lcr === null || contact.id_lcr === undefined)
    .map((contact, index) => ({
      no: index + 1,
      name: text(contact.full_name),
      position: text(contact.position),
      phones: joinPhones(contact.phone, contact.mobile),
      email: text(contact.email),
    }))

  return {
    corporate: {
      company_name: corporate.company_name,
      parent_company: corporate.parent_company,
      website: corporate.website,
      ownership: resolveOther(corporate.ownership_type, corporate.ownership_type_other),
      email: corporate.email,
      business_type: resolveOther(corporate.business_type, corporate.business_type_other),
      phone: corporate.phone,
      inco_terms: resolveIncoTerms(corporate.inco_terms, corporate.inco_terms_other),
    },
    addresses: {
      head_office: formatDocumentAddress(draft.address.head_office),
      npwp: formatDocumentAddress(draft.address.npwp),
      others: buildOtherAddresses(input.otherAddresses),
    },
    contacts,
    payment: input.hasPayment
      ? {
          calculate_method: text(input.calculateMethod),
          payment_method: payment.payment_method,
          payment_method_other: payment.payment_method === 'Other' ? payment.payment_method_other : '',
          payment_term: payment.payment_term,
          term_days: isBlank(payment.payment_term_days) ? '' : `${payment.payment_term_days} days`,
          term_basis: payment.payment_term_basis,
          bank_name: payment.bank_name,
          account_number: payment.account_number,
          bank_address: payment.bank_address,
          currency: payment.currency || 'IDR',
          credit_facility: payment.credit_facility,
          creditor: payment.creditor,
          extra_notes: payment.extra_notes,
        }
      : null,
    marketing_name: input.marketingName || '-',
  }
}
