<template>
  <div class="customer-doc">
    <div class="doc-header">
      <div class="doc-logos">
        <img :src="LOGO_TDS_SRC" alt="Logo TDS" />
        <img :src="LOGO_CRS_SRC" alt="Logo Crushed Stone" />
      </div>
      <div class="doc-form-title">CUSTOMER APPLICATION FORM</div>
    </div>

    <div data-doc-section="corporate" :class="sectionClass('corporate')">
      <div class="doc-section-title">Corporate Details</div>
      <div class="doc-section-content">
        <table class="doc-data-table">
          <tbody>
            <tr>
              <td class="doc-label">Company Name:</td>
              <td colspan="3">
                <b :class="{ 'doc-blank': !model.corporate.company_name }">{{ model.corporate.company_name }}</b>
              </td>
            </tr>
            <tr>
              <td class="doc-label">Holding / Parent:</td>
              <td colspan="3">
                <b :class="{ 'doc-blank': !model.corporate.parent_company }">{{ model.corporate.parent_company }}</b>
              </td>
            </tr>
            <tr>
              <td class="doc-label">Website:</td>
              <td class="doc-value-left break-anywhere">
                <span :class="{ 'doc-blank': !model.corporate.website }">{{ model.corporate.website }}</span>
              </td>
              <td class="doc-label doc-label-inline">Ownership:</td>
              <td>
                <span :class="{ 'doc-blank': !model.corporate.ownership }">{{ model.corporate.ownership }}</span>
              </td>
            </tr>
            <tr>
              <td class="doc-label">Email:</td>
              <td class="doc-value-left">
                <span :class="{ 'doc-blank': !model.corporate.email }">{{ model.corporate.email }}</span>
              </td>
              <td class="doc-label doc-label-inline">Business Type:</td>
              <td>
                <span :class="{ 'doc-blank': !model.corporate.business_type }">{{
                  model.corporate.business_type
                }}</span>
              </td>
            </tr>
            <tr>
              <td class="doc-label">Phone:</td>
              <td class="doc-value-left">
                <span :class="{ 'doc-blank': !model.corporate.phone }">{{ model.corporate.phone }}</span>
              </td>
              <td class="doc-label doc-label-inline">Incoterms:</td>
              <td>
                <span :class="{ 'doc-blank': !model.corporate.inco_terms }">{{ model.corporate.inco_terms }}</span>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>

    <div data-doc-section="addresses" :class="sectionClass('addresses')">
      <div class="doc-section-title">Addresses</div>
      <div class="doc-section-content">
        <table class="doc-address-pair">
          <tbody>
            <tr>
              <td class="doc-address-card">
                <div class="doc-address-head">Head Office</div>
                <div :class="{ 'doc-blank doc-blank-wide': !model.addresses.head_office }">
                  {{ model.addresses.head_office }}
                </div>
              </td>
              <td class="doc-address-card doc-address-card-right">
                <div class="doc-address-head">NPWP Address</div>
                <div :class="{ 'doc-blank doc-blank-wide': !model.addresses.npwp }">{{ model.addresses.npwp }}</div>
              </td>
            </tr>
          </tbody>
        </table>

        <table v-if="model.addresses.others.length" class="doc-grid-table">
          <thead>
            <tr>
              <th>Address Type</th>
              <th>Address</th>
              <th>Province</th>
              <th>City/Regency</th>
              <th>District</th>
              <th>Sub-district</th>
              <th>Postal Code</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="(other, index) in model.addresses.others" :key="index">
              <td>{{ other.type_label }}</td>
              <td>
                <span :class="{ 'doc-blank': !other.address_line }">{{ other.address_line }}</span>
              </td>
              <td>
                <span :class="{ 'doc-blank': !other.province }">{{ other.province }}</span>
              </td>
              <td>
                <span :class="{ 'doc-blank': !other.regency }">{{ other.regency }}</span>
              </td>
              <td>
                <span :class="{ 'doc-blank': !other.district }">{{ other.district }}</span>
              </td>
              <td>
                <span :class="{ 'doc-blank': !other.village }">{{ other.village }}</span>
              </td>
              <td>
                <span :class="{ 'doc-blank': !other.postal_code }">{{ other.postal_code }}</span>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>

    <div data-doc-section="pic" :class="sectionClass('pic')">
      <div class="doc-section-title">Person In Charge</div>
      <table class="doc-grid-table doc-grid-flush">
        <thead>
          <tr>
            <th class="w-[5%] text-center">No</th>
            <th class="w-[23%]">Name</th>
            <th class="w-[20%]">Position</th>
            <th class="w-[19%]">Phone / Mobile</th>
            <th class="w-[33%]">Email</th>
          </tr>
        </thead>
        <tbody>
          <template v-if="model.contacts.length">
            <tr v-for="contact in model.contacts" :key="contact.no">
              <td class="text-center">{{ contact.no }}</td>
              <td>
                <span :class="{ 'doc-blank': !contact.name }">{{ contact.name }}</span>
              </td>
              <td>
                <span :class="{ 'doc-blank': !contact.position }">{{ contact.position }}</span>
              </td>
              <td>
                <template v-if="contact.phones.length">
                  <div v-for="phone in contact.phones" :key="phone">{{ phone }}</div>
                </template>
                <span v-else class="doc-blank"></span>
              </td>
              <td>
                <span :class="{ 'doc-blank': !contact.email }">{{ contact.email }}</span>
              </td>
            </tr>
          </template>
          <tr v-else>
            <td colspan="5">Belum ada PIC tercatat.</td>
          </tr>
        </tbody>
      </table>
    </div>

    <div data-doc-section="payment" :class="sectionClass('payment')">
      <div class="doc-section-title">Payment Term &amp; Banking Detail</div>
      <div class="doc-section-content">
        <div v-if="!model.payment" class="doc-muted">Belum ada data pembayaran.</div>

        <template v-else>
          <div class="doc-columns">
            <div>
              <table class="doc-data-table">
                <tbody>
                  <tr>
                    <td class="doc-label">Pricing Method:</td>
                    <td>
                      <div v-for="option in PRICING_METHOD_DOCUMENT_OPTIONS" :key="option">
                        <span class="doc-checkbox">{{ model.payment.calculate_method === option ? "☑" : "☐" }}</span>
                        <span :class="{ 'font-bold': model.payment.calculate_method === option }">{{ option }}</span>
                      </div>
                      <div v-if="pricingOther" class="doc-other-note">Other: {{ pricingOther }}</div>
                    </td>
                  </tr>
                  <tr>
                    <td class="doc-label">Payment Method:</td>
                    <td>
                      <div v-for="option in PAYMENT_METHOD_DOCUMENT_OPTIONS" :key="option">
                        <span class="doc-checkbox">{{ model.payment.payment_method === option ? "☑" : "☐" }}</span>
                        <span :class="{ 'font-bold': model.payment.payment_method === option }">{{ option }}</span>
                      </div>
                      <div v-if="paymentMethodOther" class="doc-other-note">Other: {{ paymentMethodOther }}</div>
                    </td>
                  </tr>
                </tbody>
              </table>
            </div>

            <div>
              <table class="doc-data-table">
                <tbody>
                  <tr>
                    <td class="doc-label">Payment Term:</td>
                    <td>
                      <div v-for="option in PAYMENT_TERM_DOCUMENT_OPTIONS" :key="option.code">
                        <span class="doc-checkbox">{{ model.payment.payment_term === option.code ? "☑" : "☐" }}</span>
                        <span :class="{ 'font-bold': model.payment.payment_term === option.code }">
                          {{ option.label }}
                        </span>
                      </div>
                    </td>
                  </tr>
                  <tr>
                    <td class="doc-label">Term Days:</td>
                    <td>
                      <span :class="{ 'doc-blank': !model.payment.term_days }">{{ model.payment.term_days }}</span>
                    </td>
                  </tr>
                  <tr>
                    <td class="doc-label">Term Basis:</td>
                    <td>
                      <div v-for="option in TERM_BASIS_DOCUMENT_OPTIONS" :key="option.code">
                        <span class="doc-checkbox">{{ model.payment.term_basis === option.code ? "☑" : "☐" }}</span>
                        <span :class="{ 'font-bold': model.payment.term_basis === option.code }">
                          {{ option.label }}
                        </span>
                      </div>
                    </td>
                  </tr>
                </tbody>
              </table>
            </div>
          </div>

          <div class="doc-columns">
            <div>
              <table class="doc-data-table">
                <tbody>
                  <tr>
                    <td class="doc-label">Bank Name:</td>
                    <td>
                      <span :class="{ 'doc-blank': !model.payment.bank_name }">{{ model.payment.bank_name }}</span>
                    </td>
                  </tr>
                  <tr>
                    <td class="doc-label">Bank Account:</td>
                    <td>
                      <span :class="{ 'doc-blank': !model.payment.account_number }">
                        {{ model.payment.account_number }}
                      </span>
                    </td>
                  </tr>
                  <tr>
                    <td class="doc-label">Bank Address:</td>
                    <td>
                      <span :class="{ 'doc-blank': !model.payment.bank_address }">{{
                        model.payment.bank_address
                      }}</span>
                    </td>
                  </tr>
                  <tr>
                    <td class="doc-label">Currency:</td>
                    <td>{{ model.payment.currency }}</td>
                  </tr>
                </tbody>
              </table>
            </div>

            <div>
              <table class="doc-data-table">
                <tbody>
                  <tr>
                    <td class="doc-label">Have Credit Facility or Bank Loan?</td>
                    <td>
                      <span class="doc-checkbox">{{ model.payment.credit_facility ? "☑" : "☐" }}</span>
                      <span :class="{ 'font-bold': model.payment.credit_facility }">YES</span>
                      <span class="doc-option-gap" />
                      <span class="doc-checkbox">{{ model.payment.credit_facility ? "☐" : "☑" }}</span>
                      <span :class="{ 'font-bold': !model.payment.credit_facility }">NO</span>
                      <div v-if="model.payment.credit_facility" class="doc-creditor-box">
                        {{ model.payment.creditor || "-" }}
                      </div>
                    </td>
                  </tr>
                  <tr>
                    <td class="doc-label">Notes:</td>
                    <td>
                      <span :class="{ 'doc-blank': !model.payment.extra_notes }">{{ model.payment.extra_notes }}</span>
                    </td>
                  </tr>
                </tbody>
              </table>
            </div>
          </div>
        </template>
      </div>
    </div>

    <div class="doc-signatures">
      <div class="doc-section-title">Signatures</div>
      <div class="doc-sig-row">
        <div class="doc-sig-box">
          <div class="doc-sig-title">Customer Representative</div>
          <div class="doc-sig-caption">Authorized Signature &amp; Stamp</div>
          <div class="doc-sig-area" />
          <table class="doc-sig-fields">
            <tbody>
              <tr>
                <td class="doc-sig-label">Name:</td>
                <td>&nbsp;</td>
              </tr>
              <tr>
                <td class="doc-sig-label">Date:</td>
                <td>&nbsp;</td>
              </tr>
            </tbody>
          </table>
        </div>
        <div class="doc-sig-box">
          <div class="doc-sig-title">Sales Person (PT Tri Daya Selaras)</div>
          <div class="doc-sig-caption">Authorized Signature</div>
          <div class="doc-sig-area" />
          <table class="doc-sig-fields">
            <tbody>
              <tr>
                <td class="doc-sig-label">Name:</td>
                <td class="font-bold">{{ model.marketing_name }}</td>
              </tr>
              <tr>
                <td class="doc-sig-label">Date:</td>
                <td>&nbsp;</td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { computed } from "vue";

import {
  PAYMENT_METHOD_DOCUMENT_OPTIONS,
  PAYMENT_TERM_DOCUMENT_OPTIONS,
  PRICING_METHOD_DOCUMENT_OPTIONS,
  TERM_BASIS_DOCUMENT_OPTIONS,
} from "@/utils/customer-document";
import { twMerge } from "@/utils/tw-merge";
import type { CustomerDocumentHighlightTarget, CustomerDocumentModel } from "@/types";

const LOGO_TDS_SRC = "/images/logo-new.png";
const LOGO_CRS_SRC = "/images/logo-crs.png";

const props = withDefaults(
  defineProps<{ model: CustomerDocumentModel; highlight?: CustomerDocumentHighlightTarget | null }>(),
  { highlight: null },
);

const pricingOther = computed(() => {
  const method = props.model.payment?.calculate_method;
  return method && !PRICING_METHOD_DOCUMENT_OPTIONS.includes(method) ? method : "";
});

const paymentMethodOther = computed(() => {
  const payment = props.model.payment;
  if (!payment) return "";
  if (payment.payment_method === "Other" && payment.payment_method_other) return payment.payment_method_other;
  if (payment.payment_method && !PAYMENT_METHOD_DOCUMENT_OPTIONS.includes(payment.payment_method)) {
    return payment.payment_method;
  }
  return "";
});

function sectionClass(section: CustomerDocumentHighlightTarget | "pic"): string {
  return twMerge(props.highlight === section && "ring-2 ring-inset ring-primary-border");
}
</script>

<style scoped>
.customer-doc {
  box-sizing: border-box;
  padding: 38px;
  font-family: "Helvetica Neue", Helvetica, Arial, sans-serif;
  font-size: 13.33px;
  line-height: 1.25;
  color: rgb(var(--c-ink));
}

.doc-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  border-bottom: 2px solid rgb(var(--c-ink));
  padding-bottom: 6px;
  margin-bottom: 8px;
}

.doc-logos {
  display: flex;
  align-items: center;
  gap: 4px;
}

.doc-logos img {
  height: 44px;
  width: auto;
}

.doc-form-title {
  font-size: 17.33px;
  font-weight: bold;
  color: rgb(var(--c-primary-text));
}

.doc-section-title {
  background-color: rgb(var(--color-primary));
  color: rgb(var(--c-ink-on-solid));
  font-weight: bold;
  padding: 6px;
  margin-top: 10px;
  text-transform: uppercase;
}

.doc-section-content {
  padding: 6px 12px;
  border: 1px solid rgb(var(--c-line-strong));
  border-top: 0;
}

.doc-data-table {
  width: 100%;
  border-collapse: collapse;
  margin-bottom: 2px;
}

.doc-data-table td {
  padding: 3px 4px;
  vertical-align: top;
  color: rgb(var(--c-ink));
}

.doc-data-table td.doc-label {
  font-weight: bold;
  color: rgb(var(--c-ink-secondary));
  width: 128px;
}

.doc-data-table td.doc-label-inline {
  width: 110px;
  white-space: nowrap;
}

.doc-data-table td.doc-value-left {
  padding-right: 12px;
}

.break-anywhere {
  overflow-wrap: anywhere;
}

.doc-grid-table {
  width: 100%;
  border-collapse: collapse;
  margin-top: 2px;
  margin-bottom: 4px;
}

.doc-grid-table th,
.doc-grid-table td {
  border: 1px solid rgb(var(--c-line-strong));
  padding: 3px 4px;
  text-align: left;
  vertical-align: top;
}

.doc-grid-table th {
  background-color: rgb(var(--c-subtle));
  color: rgb(var(--c-ink-secondary));
  font-weight: bold;
}

.doc-grid-flush {
  margin: 0;
}

.doc-address-pair {
  width: 100%;
  border-collapse: collapse;
  margin-bottom: 2px;
}

.doc-address-card {
  width: 50%;
  padding: 2px 12px 2px 4px;
  vertical-align: top;
  color: rgb(var(--c-ink));
}

.doc-address-card-right {
  border-left: 1px solid rgb(var(--c-line-strong));
  padding-left: 12px;
}

.doc-address-head {
  font-weight: bold;
  color: rgb(var(--c-ink-secondary));
  margin-bottom: 2px;
}

.doc-columns {
  display: grid;
  grid-template-columns: 1fr 1fr;
  column-gap: 12px;
  margin-bottom: 6px;
}

.doc-checkbox {
  margin-right: 2px;
  line-height: 1;
  color: rgb(var(--c-ink));
}

.doc-option-gap {
  display: inline-block;
  width: 12px;
}

.doc-creditor-box {
  border: 1px solid rgb(var(--c-line-strong));
  padding: 1px 4px;
  margin-top: 2px;
}

.doc-other-note {
  margin-top: 2px;
  font-size: 12px;
  font-style: italic;
  color: rgb(var(--c-ink-tertiary));
}

.doc-muted {
  color: rgb(var(--c-ink-tertiary));
  font-style: italic;
}

.doc-sig-row {
  display: grid;
  grid-template-columns: 1fr 1fr;
}

.doc-sig-box {
  border: 1px solid rgb(var(--c-line-strong));
  padding: 6px;
}

.doc-sig-title {
  font-weight: bold;
  color: rgb(var(--c-ink));
}

.doc-sig-caption {
  font-size: 12px;
  color: rgb(var(--c-ink-secondary));
}

.doc-sig-area {
  height: 70px;
}

.doc-sig-fields {
  width: 100%;
  border-collapse: collapse;
}

.doc-sig-fields td {
  border-bottom: 1px dashed rgb(var(--c-line-input));
  padding: 4px 2px 2px;
}

.doc-sig-fields td.doc-sig-label {
  width: 1%;
  white-space: nowrap;
  padding-right: 6px;
  color: rgb(var(--c-ink-secondary));
}

.doc-blank {
  display: inline-block;
  min-width: 3rem;
  height: 1.1em;
  vertical-align: bottom;
  border-bottom: 1px dashed rgb(var(--c-line-input));
}

.doc-blank-wide {
  display: block;
  min-width: 0;
}
</style>
