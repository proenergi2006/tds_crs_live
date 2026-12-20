<template>
  <FormPage
    :title="isEdit ? 'Edit Quotation' : 'Tambah Quotation'"
    description="Susun harga produk, pengiriman, dan ketentuan penawaran untuk customer."
    size="full"
    layout="sidebar"
    sidebar-width="narrow"
    surface="plain"
    :show-footer="isPhone"
    :loading="loading"
    :disable-submit="isEditingExpiredPeriod"
    @submit="submitForm"
  >
    <template #action>
      <Button type="button" variant="white" class="inline-flex items-center gap-2" @click="goBack">
        <Lucide icon="ArrowLeft" class="w-4 h-4" />
        Kembali
      </Button>
    </template>

    <template v-if="(isEdit && (isEditingExpiredPeriod || isLegacyDraft)) || clonedFromNomor" #header>
      <Alert
        v-if="isEdit && isEditingExpiredPeriod"
        variant="soft-danger"
        class="flex flex-wrap justify-between items-center gap-3 !px-4 !py-3"
      >
        <span class="text-body leading-5">
          Periode harga penawaran ini sudah tidak aktif, perubahan tidak dapat disimpan.
        </span>
        <Button
          type="button"
          variant="danger"
          class="inline-flex items-center gap-2 shrink-0"
          @click="openCloneFromCurrentEdit"
        >
          <Lucide icon="Copy" class="w-4 h-4" />
          Buat Quotation baru dari ini
        </Button>
      </Alert>
      <Alert v-else-if="isLegacyDraft" variant="soft-warning" class="flex items-start gap-2 !px-4 !py-3">
        <span class="text-body leading-5">
          Penawaran lama: harga transport dipertahankan selama produk dan tarif tidak diubah.
        </span>
      </Alert>
      <Alert v-else-if="clonedFromNomor" variant="soft-primary" class="flex items-start gap-2 !px-4 !py-3">
        <span class="text-body leading-5">
          Data ini disalin dari penawaran <b class="font-mono">{{ clonedFromNomor }}</b> (periode harganya sudah tidak
          aktif). Nomor baru akan diberikan saat disimpan, dan item produk sudah dicocokkan ke periode harga yang sedang
          aktif. Periksa kembali sebelum disimpan.
        </span>
      </Alert>
    </template>

    <template #footer>
      <div class="flex gap-2 w-full">
        <Button
          type="button"
          variant="outline-secondary"
          class="inline-flex flex-1 justify-center items-center gap-2 min-h-11"
          @click="checklistSheetOpen = true"
        >
          <Lucide :icon="missingFieldCount > 0 ? 'AlertCircle' : 'CheckCircle2'" class="w-4 h-4 shrink-0" />
          {{ missingFieldCount > 0 ? `${missingFieldCount} isian kurang` : "Isian lengkap" }}
          <Lucide icon="ChevronUp" class="w-4 h-4 shrink-0" />
        </Button>
        <Button
          type="submit"
          variant="primary"
          class="inline-flex flex-1 justify-center items-center gap-2 min-h-11"
          :disabled="loading || isEditingExpiredPeriod"
        >
          <Lucide v-if="loading" icon="Loader2" class="w-4 h-4 animate-spin" />
          <Lucide v-else icon="Save" class="w-4 h-4" />
          {{ phoneSubmitLabel }}
        </Button>
      </div>
    </template>

    <CardSection
      id="section-info"
      class="scroll-mt-4"
      title="Informasi penawaran"
      description="Customer, cabang, periode harga dan informasi penerima"
    >
      <div class="gap-4 grid grid-cols-12">
        <div class="col-span-12 md:col-span-5">
          <div class="space-y-3">
            <div>
              <FormLabel
                >Cabang
                <RequiredAsterisk />
              </FormLabel>
              <FormSelect
                v-model="branchSelection"
                class="w-full"
                :class="inputClass('branch_id')"
                :disabled="!itemsEditable"
              >
                <option value="" disabled>Pilih cabang…</option>
                <option v-for="c in sourceBranchOptions" :key="c.id_cabang" :value="c.id_cabang">
                  {{ c.nama_cabang }}
                </option>
              </FormSelect>
              <small v-if="fieldError('branch_id') || serverError('branch_id')" class="block input-error-text">{{
                fieldError("branch_id") || serverError("branch_id")
              }}</small>
            </div>

            <div>
              <FormLabel
                >Periode Harga
                <RequiredAsterisk />
              </FormLabel>

              <FormSelect
                v-if="periodeIsChoice"
                v-model="selectedPeriodId"
                class="w-full"
                :class="inputClass('masa_berlaku')"
              >
                <option value="" disabled>Pilih periode…</option>
                <option v-for="p in periodeSelectList" :key="p.id" :value="String(p.id)">
                  {{ p.label }}{{ p.category === "upcoming" ? " · akan datang" : "" }}
                </option>
              </FormSelect>

              <div
                v-else-if="selectedPeriodLabel"
                class="bg-subtle px-3 py-2 border border-line rounded-md text-body-strong text-ink"
              >
                {{ selectedPeriodLabel }}
              </div>

              <div
                v-else
                class="bg-warning-subtle px-3 py-2 border border-warning-border rounded-md !text-warning-text text-body"
              >
                Belum ada periode harga aktif — hubungi Procurement.
              </div>

              <small v-if="fieldError('masa_berlaku') || fieldError('sampai_dengan')" class="block input-error-text">
                {{ fieldError("masa_berlaku") || fieldError("sampai_dengan") }}
              </small>
            </div>
          </div>
        </div>

        <div class="col-span-12 md:col-span-7">
          <div class="space-y-3">
            <div>
              <FormLabel
                >Customer
                <RequiredAsterisk />
              </FormLabel>
              <div>
                <Combobox
                  :model-value="form.customer_id"
                  :options="customerComboboxOptions"
                  placeholder="Pilih Customer..."
                  :invalid="Boolean(inputClass('customer_id'))"
                  @update:model-value="(val) => (form.customer_id = String(val ?? ''))"
                />
              </div>
              <dl
                v-if="selectedCustomer?.company_address"
                class="gap-x-2 grid grid-cols-[4.5rem_1fr] mt-1 text-caption"
              >
                <dt class="text-ink-secondary">Alamat</dt>
                <dd class="whitespace-pre-line">{{ selectedCustomer.company_address }}</dd>
              </dl>
              <small v-if="fieldError('customer_id')" class="block input-error-text">{{
                fieldError("customer_id")
              }}</small>
            </div>

            <div v-if="form.customer_id">
              <FormLabel
                >Kontak Tujuan
                <RequiredAsterisk />
              </FormLabel>
              <div class="items-stretch gap-2 grid grid-cols-[minmax(0,1fr)_auto]">
                <div class="flex flex-col justify-center min-w-0">
                  <div
                    v-if="customerContactsLoading"
                    class="flex flex-1 items-center gap-2 bg-subtle px-3 py-2 border border-line rounded-md text-body text-ink-secondary"
                  >
                    <Lucide icon="Loader2" class="w-4 h-4 animate-spin" />
                    Memuat kontak…
                  </div>
                  <div
                    v-else-if="customerContacts.length === 0"
                    class="flex flex-1 items-center bg-subtle px-3 py-2 border border-line rounded-md text-body text-ink-secondary"
                  >
                    Belum ada kontak untuk customer ini
                  </div>
                  <Combobox
                    v-else
                    :model-value="form.customer_contact_id"
                    :options="contactComboboxOptions"
                    placeholder="Pilih Kontak Tujuan..."
                    :invalid="Boolean(inputClass('customer_contact_id'))"
                    @update:model-value="(val) => (form.customer_contact_id = String(val ?? ''))"
                  />
                </div>
                <Button
                  type="button"
                  size="sm"
                  :variant="customerContacts.length === 0 ? 'primary' : 'outline-primary'"
                  class="inline-flex items-center gap-2"
                  :disabled="!form.customer_id || customerContactsLoading"
                  @click="openNewContactForm"
                >
                  <Lucide icon="PlusCircle" class="w-4 h-4" />
                  <span class="text-left leading-tight">Tambah<br />Kontak Baru</span>
                </Button>
                <div v-if="selectedContact" class="flex flex-wrap justify-between gap-x-4 gap-y-0.5 text-caption">
                  <span><span class="text-ink-secondary">Jabatan:</span> {{ selectedContact.position || "-" }}</span>
                  <span><span class="text-ink-secondary">Phone:</span> {{ selectedContact.mobile || "-" }}</span>
                </div>
                <small v-if="fieldError('customer_contact_id')" class="block col-span-2 input-error-text">{{
                  fieldError("customer_contact_id")
                }}</small>
              </div>
            </div>
          </div>
        </div>
      </div>
    </CardSection>

    <CardSection id="section-product" class="scroll-mt-4" title="Produk dan harga">
      <div class="flex flex-col gap-4">
        <small v-if="hasOtherBranchItems" class="block input-error-text">
          Sebagian produk memakai harga cabang lain. Pilih ulang lewat Atur Produk.
        </small>

        <div class="items-stretch gap-4 grid grid-cols-1 md:grid-cols-[minmax(0,1fr)_14rem]">
          <div class="flex flex-col gap-3 bg-subtle px-4 py-3 border border-line rounded-md">
            <div class="flex flex-wrap justify-between items-center gap-x-4 gap-y-2">
              <div class="min-w-0">
                <div class="text-form-label">Tarif transport</div>
                <p v-if="itemsBasis === null" class="mt-0.5 text-caption">Pilih produk dulu.</p>
                <p v-else-if="itemsBasis === 'mixed'" class="mt-0.5 text-caption text-danger-text">
                  Produk loco dan franco tidak boleh dalam satu penawaran.
                </p>
                <p v-else-if="itemsBasis === 'missing'" class="mt-0.5 text-caption text-danger-text">
                  Sebagian produk belum memiliki basis harga (loco/franco). Lengkapi di Periode Harga.
                </p>
                <p v-else-if="itemsBasis === 'franco'" class="mt-0.5 text-body">
                  Franco: harga transport mengikuti data master, tidak bisa diubah
                </p>
                <p v-else-if="form.transport_mode === 'pickup'" class="mt-0.5 text-body">Tanpa biaya transport</p>
              </div>
            </div>

            <template v-if="itemsBasis === 'loco' && form.transport_mode !== 'pickup'">
              <ul
                v-if="form.transport_mode === 'tariff' && checkedLegTypes.length"
                class="flex flex-col divide-y divide-line"
              >
                <li
                  v-for="type in checkedLegTypes"
                  :key="type"
                  class="items-center gap-x-4 gap-y-1 grid grid-cols-[auto_minmax(0,1fr)_auto] py-2.5 first:pt-0 last:pb-0"
                >
                  <span
                    class="inline-flex items-center gap-1.5 bg-muted px-2 py-1 rounded text-caption text-ink-secondary"
                  >
                    <Lucide :icon="type === 'VESSEL' ? 'Ship' : 'Truck'" class="w-3.5 h-3.5" />
                    {{ transportLegLabel(type) }}
                  </span>

                  <div class="min-w-0">
                    <template v-if="legTariff(type)">
                      <div class="text-body-strong truncate">{{ legTariff(type)?.transporter.name }}</div>
                      <div class="text-caption truncate">
                        {{ legTariff(type)?.transport_area.label }} @ {{ legTariff(type)?.volume.volume }} m³
                      </div>
                    </template>
                    <div v-else class="text-body-strong">Pilihan belum lengkap</div>
                    <div
                      v-if="isEdit && !legSelectionChanged(type) && legStatus(type) !== 'ready'"
                      class="text-caption"
                    >
                      Tarif tersimpan tetap dipakai selama pilihan ini tidak diubah.
                    </div>
                  </div>

                  <div class="text-right whitespace-nowrap num-sm">
                    <template v-if="legTariff(type) && legStatus(type) === 'ready'">
                      {{ formatCurrency(Number(legTariff(type)?.price ?? 0)) }}/m³
                    </template>
                    <template v-else-if="legTariff(type) && legStatus(type) === 'unavailable'"
                      >Tarif belum siap</template
                    >
                    <template v-else>-</template>
                  </div>
                </li>
              </ul>

              <p v-else class="flex items-center gap-1.5 !text-warning-text text-body">
                <Lucide icon="AlertTriangle" class="w-4 h-4 shrink-0" />
                Tarif transport belum dipilih
              </p>
            </template>

            <small v-for="message in transportBarErrors" :key="message" class="block input-error-text">{{
              message
            }}</small>
          </div>

          <div class="flex flex-col gap-2">
            <Button
              type="button"
              variant="primary"
              class="inline-flex justify-center items-center gap-2 w-full max-md:min-h-11 whitespace-nowrap"
              @click="openItemsModal"
            >
              <Lucide icon="Plus" class="w-4 h-4" />
              Atur Produk
            </Button>
            <Button
              v-if="itemsBasis === 'loco'"
              type="button"
              variant="outline-primary"
              class="inline-flex justify-center items-center gap-2 bg-surface w-full max-md:min-h-11 whitespace-nowrap"
              @click="transportPanelOpen = true"
            >
              <Lucide icon="Truck" class="w-4 h-4" />
              Atur transport
            </Button>
          </div>
        </div>

        <SimpleTable min-width="960px">
          <template #head>
            <tr>
              <th class="text-form-label text-left">Produk</th>
              <th class="w-28 text-form-label text-right">Volume</th>
              <th class="w-48 text-form-label text-right whitespace-nowrap">Material/m³</th>
              <th class="w-40 text-form-label text-right whitespace-nowrap">Transport/m³</th>
              <th class="w-40 text-form-label text-right whitespace-nowrap">Final/m³</th>
              <th class="w-44 text-form-label text-right">Subtotal</th>
              <th class="w-12"><span class="sr-only">Refund</span></th>
              <th class="w-12"><span class="sr-only">Hapus</span></th>
            </tr>
          </template>

          <template v-for="(item, idx) in form.items" :key="refundRowKey(item)">
            <tr>
              <td>
                <div class="min-w-[10rem]">
                  <div class="flex items-start gap-1.5">
                    <span class="text-body-strong">{{ produkName(item.product_id) }}</span>
                    <Tippy
                      v-if="itemsBasis === 'mixed' || itemsBasis === 'missing'"
                      :content="
                        item.cogs_basis
                          ? `Basis harga: ${transportBasisLabel(item.cogs_basis)}`
                          : 'Belum ada basis harga (loco/franco)'
                      "
                      as="span"
                      class="inline-flex mt-0.5 text-danger-text cursor-help shrink-0"
                    >
                      <Lucide icon="AlertCircle" class="w-4 h-4" />
                    </Tippy>
                  </div>
                  <CompositionLine :size="produkSize(item.product_id)" />
                  <div v-if="!isRefundRowOpen(item) && itemRefundPerUnit(item) > 0" class="text-caption">
                    Refund {{ formatCurrency(itemRefundPerUnit(item)) }}/m³
                  </div>
                </div>
              </td>
              <td class="text-right num-sm">
                <NumberField
                  v-if="itemsEditable"
                  v-model="item.quantity"
                  :min="0"
                  :decimals="2"
                  :error="itemFieldError(idx, 'quantity')"
                />
                <template v-else>{{ Number(item.quantity).toLocaleString("id-ID") }}</template>
              </td>
              <td class="text-right num-sm">
                <NumberField
                  v-if="itemsEditable"
                  format="currency"
                  v-model="item.unit_price"
                  :error="itemFieldError(idx, 'unit_price')"
                />
                <template v-else>{{ formatCurrency(item.unit_price || 0) }}</template>
              </td>
              <td class="text-right num-sm">
                <template v-if="itemTransportPrice(item) !== null">{{
                  formatCurrency(itemTransportPrice(item) ?? 0)
                }}</template>
                <span v-else-if="requiresFreshPricing && itemsBasis === 'franco'" class="text-caption text-danger-text">
                  Margin transport belum diisi Logistik
                </span>
                <template v-else>—</template>
              </td>
              <td class="text-right num-sm">
                {{ itemFinalPrice(item) === null ? "—" : formatCurrency(itemFinalPrice(item) ?? 0) }}
              </td>
              <td class="text-right num-sm">
                {{ itemFinalTotal(item) === null ? "—" : formatCurrency(itemFinalTotal(item) ?? 0) }}
              </td>
              <td class="text-center">
                <Button
                  type="button"
                  variant="outline-secondary"
                  class="!shadow-none !p-0 !w-8 !h-8 max-md:!w-11 max-md:!h-11"
                  title="Refund"
                  :aria-label="`Refund ${produkName(item.product_id)}`"
                  :aria-expanded="isRefundRowOpen(item)"
                  :aria-controls="refundPanelId(item)"
                  @click="toggleRefundRow(item)"
                >
                  <Lucide
                    icon="ChevronDown"
                    class="w-4 h-4 transition-transform motion-reduce:transition-none duration-200"
                    :class="{ 'rotate-180': isRefundRowOpen(item) }"
                  />
                </Button>
              </td>
              <td class="text-center">
                <Button
                  v-if="itemsEditable"
                  type="button"
                  variant="soft-danger"
                  class="!shadow-none !p-0 !w-8 !h-8 max-md:!w-11 max-md:!h-11"
                  title="Hapus produk"
                  :aria-label="`Hapus ${produkName(item.product_id)}`"
                  @click="removeItem(idx)"
                >
                  <Lucide icon="X" class="w-4 h-4" />
                </Button>
              </td>
            </tr>
            <RefundInputRow
              v-model:refund="item.refund"
              v-model:other-cost="item.other_cost"
              :panel-id="refundPanelId(item)"
              :open="isRefundRowOpen(item)"
              :editable="itemsEditable"
              :total="itemRefundTotal(item)"
              :refund-error="serverError(`items.${idx}.refund`)"
              :other-cost-error="serverError(`items.${idx}.other_cost`)"
            />
            <tr v-if="itemServerError(idx)">
              <td></td>
              <td colspan="7" class="!pb-3">
                <small class="block input-error-text">{{ itemServerError(idx) }}</small>
              </td>
            </tr>
          </template>
          <tr v-if="form.items.length === 0">
            <td colspan="8" class="!py-6 !text-ink-secondary text-body text-center">Belum ada produk.</td>
          </tr>

          <template v-if="form.items.length" #foot>
            <tr>
              <td class="text-body-strong">Total</td>
              <td class="text-right whitespace-nowrap num-md">{{ formatVolume(totalQuantity) }}</td>
              <td colspan="3"></td>
              <td class="text-right whitespace-nowrap num-md">
                {{ dppPreview === null ? "—" : formatCurrency(dppPreview) }}
              </td>
              <td colspan="2"></td>
            </tr>
          </template>
        </SimpleTable>
        <small v-if="serverError('items')" class="block input-error-text">{{ serverError("items") }}</small>

        <p class="text-caption">Final/m³ = harga material + tarif transport.</p>
      </div>
    </CardSection>

    <CardSection id="section-delivery" class="scroll-mt-4" title="Pengiriman dan transport">
      <div class="gap-4 grid grid-cols-12">
        <div class="col-span-12 md:col-span-6">
          <div class="space-y-4">
            <div>
              <FormLabel
                >Type Pengiriman
                <RequiredAsterisk />
              </FormLabel>
              <div class="gap-3 grid grid-cols-2">
                <RadioCard
                  v-for="opt in TYPE_PENGIRIMAN_OPTIONS"
                  :key="opt.value"
                  :model-value="form.type_pengiriman"
                  :value="opt.value"
                  :title="opt.label"
                  @update:model-value="selectTypePengiriman"
                />
              </div>
              <small v-if="fieldError('type_pengiriman')" class="block input-error-text">{{
                fieldError("type_pengiriman")
              }}</small>
            </div>

            <div>
              <FormLabel
                >Metode
                <RequiredAsterisk />
              </FormLabel>
              <div v-if="metodeOptions.length" class="gap-3 grid grid-cols-1 sm:grid-cols-3">
                <RadioCard
                  v-for="opt in metodeOptions"
                  :key="opt.value"
                  :model-value="form.metode"
                  :value="opt.value"
                  :title="opt.code"
                  :description="opt.label"
                  :disabled="isMetodeLocked"
                  @update:model-value="(v) => (form.metode = v)"
                />
              </div>
              <p v-else class="text-caption">Pilih Type Pengiriman terlebih dahulu.</p>
              <small v-if="fieldError('metode') || serverError('metode')" class="block input-error-text">{{
                fieldError("metode") || serverError("metode")
              }}</small>
            </div>
          </div>
        </div>

        <div class="col-span-12 md:col-span-6">
          <div class="space-y-3">
            <div>
              <FormLabel>Lokasi Pengiriman</FormLabel>
              <FormTextarea
                v-model="form.lokasi_pengiriman"
                :rows="3"
                :auto-resize="true"
                placeholder="Lokasi pengiriman..."
              />
            </div>

            <div>
              <FormLabel>Titik Serah Terima</FormLabel>
              <FormTextarea
                v-model="form.keterangan"
                :rows="3"
                :auto-resize="true"
                placeholder="Titik serah terima..."
              />
            </div>
          </div>
        </div>
      </div>
    </CardSection>

    <CardSection
      id="section-terms"
      class="scroll-mt-4"
      title="Ketentuan"
      description="Pembayaran serta pengiriman dan mutu"
    >
      <div class="gap-4 grid grid-cols-12">
        <div class="col-span-12 md:col-span-6">
          <div class="space-y-3">
            <h4 class="text-overline">Pembayaran</h4>
            <div>
              <FormLabel
                >Tipe Pembayaran
                <RequiredAsterisk />
              </FormLabel>
              <FormSelect v-model="form.tipe_pembayaran" class="w-full" :class="inputClass('tipe_pembayaran')">
                <option value="" disabled>Pilih…</option>
                <option value="COD">COD</option>
                <option value="CBD">CBD</option>
                <option value="TOP 7">TOP 7</option>
                <option value="TOP 14">TOP 14</option>
                <option v-if="activeBrand === 'tds'" value="TOP 30">TOP 30</option>
                <option value="CUSTOM">CUSTOM</option>
              </FormSelect>
              <small v-if="fieldError('tipe_pembayaran')" class="block input-error-text">{{
                fieldError("tipe_pembayaran")
              }}</small>
            </div>

            <transition name="fade">
              <div v-if="form.tipe_pembayaran === 'CUSTOM'" class="mt-4">
                <h4 class="mb-3 text-overline">Detail Pembayaran Custom</h4>
                <div class="flex flex-col gap-4">
                  <div>
                    <FormLabel>Down Payment (%)</FormLabel>
                    <div class="flex flex-wrap items-center gap-2">
                      <NumberField
                        class="w-20"
                        v-model="form.dp_persen"
                        placeholder="100"
                        suffix="%"
                        :min="0"
                        :max="100"
                        :decimals="0"
                        :error="fieldError('dp_persen')"
                      />
                      <span class="text-body">After</span>
                      <FormInput
                        v-model="form.dp_keterangan"
                        type="text"
                        class="flex-1 min-w-40"
                        placeholder="PO / 7 days"
                      />
                    </div>
                    <small v-if="fieldError('dp_persen')" class="block input-error-text">{{
                      fieldError("dp_persen")
                    }}</small>
                  </div>

                  <div>
                    <FormLabel>Repayment (%)</FormLabel>
                    <div class="flex flex-wrap items-center gap-2">
                      <FormInput
                        v-model="form.repayment_persen"
                        type="text"
                        inputmode="numeric"
                        placeholder="80"
                        class="w-20 text-right"
                        :class="inputClass('repayment_persen')"
                        @input="formatNumeric(form, 'repayment_persen', $event)"
                      />
                      <span class="text-body">% TOP</span>
                      <FormInput
                        v-model="form.repayment_hari"
                        type="text"
                        inputmode="numeric"
                        placeholder="7"
                        class="w-20 text-right"
                        @input="formatNumeric(form, 'repayment_hari', $event)"
                      />
                      <span class="text-body">days</span>
                    </div>
                    <small v-if="fieldError('repayment_persen')" class="block input-error-text">{{
                      fieldError("repayment_persen")
                    }}</small>
                  </div>
                </div>
                <p class="mt-2 text-caption">Contoh: <b>DP 20% after PO</b>, <b>Repayment 80% TOP 7 days</b>.</p>
              </div>
            </transition>
          </div>
        </div>

        <div class="col-span-12 md:col-span-6">
          <div class="space-y-3">
            <h4 class="text-overline">Pengiriman & mutu</h4>
            <div class="flex flex-col gap-4">
              <div>
                <FormLabel
                  >Toleransi Penyusutan
                  <RequiredAsterisk />
                </FormLabel>
                <NumberField
                  v-model="form.toleransi_penyusutan"
                  nullable
                  suffix="%"
                  :min="0"
                  :decimals="2"
                  placeholder="Contoh isian: 1"
                  :error="fieldError('toleransi_penyusutan')"
                />
              </div>

              <p v-if="isZeroTolerance" class="flex items-start gap-1.5 !text-warning-text text-caption">
                <Lucide icon="AlertTriangle" class="mt-px w-3.5 h-3.5 shrink-0" />
                <span> Yakin toleransi penyusutannya 0%? Seluruh susut akan ditanggung penjual. </span>
              </p>
            </div>
          </div>
        </div>

        <div class="col-span-12 pt-3 border-line border-t">
          <button
            type="button"
            aria-controls="optional-terms"
            :aria-expanded="optionalTermsOpen"
            class="flex justify-between items-center gap-3 hover:bg-subtle px-3 border border-line rounded-md w-full min-h-11 text-left transition"
            @click="optionalTermsOpen = !optionalTermsOpen"
          >
            <span class="flex flex-wrap items-baseline gap-x-2">
              <span class="text-body-strong">Isian opsional</span>
              <span class="text-caption">{{ optionalTermsSummary }}</span>
            </span>
            <Lucide
              icon="ChevronDown"
              class="w-4 h-4 text-ink-tertiary transition-transform motion-reduce:transition-none duration-200 shrink-0"
              :class="{ 'rotate-180': optionalTermsOpen }"
            />
          </button>

          <div
            v-show="optionalTermsOpen"
            id="optional-terms"
            class="gap-4 grid grid-cols-1 mt-3"
            :class="isProenergi ? 'sm:grid-cols-3' : 'sm:grid-cols-2'"
          >
            <div v-if="isProenergi">
              <FormLabel>Acuan Pembayaran</FormLabel>
              <FormSelect v-model="form.acuan_pembayaran" class="w-full">
                <option value="" disabled>Pilih…</option>
                <option value="After loading">After loading</option>
                <option value="Before loading">Before loading</option>
                <option value="After unloading">After unloading</option>
                <option value="Before unloading">Before unloading</option>
                <option value="After invoice received">After invoice received</option>
              </FormSelect>
              <small v-if="serverError('acuan_pembayaran')" class="block input-error-text">{{
                serverError("acuan_pembayaran")
              }}</small>
            </div>

            <div>
              <FormLabel>Metode Pemesanan</FormLabel>
              <FormInput v-model="form.order_method" type="text" placeholder="Metode pemesanan…" />
              <small v-if="serverError('order_method')" class="block input-error-text">{{
                serverError("order_method")
              }}</small>
            </div>

            <div>
              <FormLabel>Abrasi</FormLabel>
              <FormInput v-model="form.abrasi" type="text" placeholder="Contoh isian: 0-5%" />
              <small v-if="serverError('abrasi')" class="block input-error-text">{{ serverError("abrasi") }}</small>
            </div>
          </div>
        </div>
      </div>
    </CardSection>

    <CardSection
      id="section-notes"
      v-model:open="notesOpen"
      class="scroll-mt-4"
      title="Catatan dan syarat"
      description="Informasi tambahan penawaran"
      collapsible
      :default-open="false"
    >
      <template #action>
        <Badge size="sm">Opsional</Badge>
      </template>

      <div class="space-y-4">
        <div>
          <FormLabel>Catatan</FormLabel>
          <FormTextarea v-model="form.catatan" :rows="3" placeholder="Catatan tambahan…" />
          <small v-if="serverError('catatan')" class="block input-error-text">{{ serverError("catatan") }}</small>
        </div>

        <div>
          <FormLabel>Syarat & Ketentuan</FormLabel>
          <FormTextarea v-model="form.syarat_ketentuan" :rows="5" placeholder="Syarat dan ketentuan…" />
          <small v-if="serverError('syarat_ketentuan')" class="block input-error-text">{{
            serverError("syarat_ketentuan")
          }}</small>
        </div>
      </div>
    </CardSection>

    <ConfirmDialog
      :open="recalcConfirmOpen"
      title="Hitung Ulang Harga Transport?"
      description="Harga transport akan dihitung ulang mengikuti tarif/harga terbaru. Lanjutkan?"
      confirm-text="Ya, Simpan"
      icon="Calculator"
      icon-class="bg-primary-subtle text-primary-text"
      variant="primary"
      :loading="loading"
      @close="recalcConfirmOpen = false"
      @confirm="confirmRecalculate"
    />

    <ConfirmDialog
      :open="pendingBranchId !== null"
      title="Ganti Cabang?"
      description="Produk yang sudah dipilih akan dikosongkan karena harga mengikuti cabang."
      confirm-text="Ya, Ganti"
      icon="RefreshCw"
      icon-class="bg-primary-subtle text-primary-text"
      variant="primary"
      @close="pendingBranchId = null"
      @confirm="confirmBranchChange"
    />

    <ItemsPickerSlideover
      :open="itemsModalOpen"
      :price-period-id="selectedPeriodId"
      :period-label="selectedPeriodLabelText"
      :branch-id="form.branch_id"
      :branch-label="selectedBranchName"
      :produks="produks"
      :initial-items="form.items"
      :use-pe="isProenergi"
      @close="itemsModalOpen = false"
      @save="onItemsSaved"
    />

    <Slideover size="lg" :open="transportPanelOpen" @close="transportPanelOpen = false">
      <Slideover.Panel>
        <Slideover.Title class="items-start gap-3 px-6 py-5">
          <div class="flex-1 min-w-0">
            <h2 class="text-section-title">Atur Transport</h2>
            <p class="mt-1 text-body">Tarif berlaku untuk semua produk dalam penawaran ini.</p>
          </div>
          <button
            type="button"
            class="hover:bg-muted p-1 rounded-lg text-ink-tertiary hover:text-ink-secondary transition"
            @click="transportPanelOpen = false"
          >
            <Lucide icon="X" class="w-5 h-5" />
          </button>
        </Slideover.Title>

        <Slideover.Description class="px-6 py-5">
          <div class="flex flex-wrap items-center gap-4">
            <span class="text-form-label">Moda:</span>
            <FormCheck v-for="type in TRANSPORT_LEG_TYPES" :key="type">
              <FormCheck.Input
                :id="'leg-' + type"
                type="checkbox"
                :checked="transportLegs[type].checked"
                @change="onLegToggle(type, ($event.target as HTMLInputElement).checked)"
              />
              <FormCheck.Label :htmlFor="'leg-' + type">{{ transportLegLabel(type) }}</FormCheck.Label>
            </FormCheck>
            <FormCheck>
              <FormCheck.Input
                id="leg-pickup"
                type="checkbox"
                :checked="form.transport_mode === 'pickup'"
                @change="onPickupToggle(($event.target as HTMLInputElement).checked)"
              />
              <FormCheck.Label htmlFor="leg-pickup">Tanpa biaya transport</FormCheck.Label>
            </FormCheck>
          </div>
          <small v-if="serverError('transport_mode')" class="block input-error-text">{{
            serverError("transport_mode")
          }}</small>
          <small v-if="serverError('transports')" class="block input-error-text">{{ serverError("transports") }}</small>

          <div v-for="type in checkedLegTypes" :key="type" class="bg-surface mt-3 p-4 border border-line rounded-lg">
            <h5 class="mb-3 text-form-label">{{ transportLegLabel(type) }}</h5>
            <p v-if="!areaOptions(type).length" class="text-caption text-danger-text">
              Belum ada tarif aktif untuk moda ini. Hubungi Logistik.
            </p>
            <div v-else class="gap-4 grid grid-cols-12">
              <div class="col-span-12">
                <FormLabel>Wilayah Angkut</FormLabel>
                <Combobox
                  :model-value="transportLegs[type].transport_area_id"
                  :options="areaOptions(type)"
                  placeholder="Pilih Wilayah..."
                  @update:model-value="(val) => (transportLegs[type].transport_area_id = String(val ?? ''))"
                />
              </div>

              <div class="col-span-12 md:col-span-6">
                <FormLabel>Transportir</FormLabel>
                <Combobox
                  :model-value="transportLegs[type].transporter_id"
                  :options="transporterOptions(type, transportLegs[type].transport_area_id)"
                  :disabled="!transportLegs[type].transport_area_id"
                  placeholder="Pilih Transportir..."
                  @update:model-value="(val) => (transportLegs[type].transporter_id = String(val ?? ''))"
                />
              </div>

              <div class="col-span-12 md:col-span-6">
                <FormLabel>Volume</FormLabel>
                <Combobox
                  :model-value="transportLegs[type].volume_id"
                  :options="
                    volumeOptions(type, transportLegs[type].transport_area_id, transportLegs[type].transporter_id)
                  "
                  :disabled="!transportLegs[type].transporter_id"
                  placeholder="Pilih Volume..."
                  @update:model-value="(val) => (transportLegs[type].volume_id = String(val ?? ''))"
                />
              </div>

              <div class="col-span-12">
                <span class="text-form-label">Harga angkut per m³: </span>
                <span v-if="legStatus(type) === 'ready'" class="text-body-strong">
                  {{ formatCurrency(Number(legTariff(type)?.price ?? 0)) }}
                </span>
                <span v-else-if="legStatus(type) === 'unavailable'" class="!text-danger-text text-body">
                  Tarif belum siap. Margin belum diisi Logistik
                </span>
                <span v-else class="text-body">-</span>
                <p v-if="isEdit && !legSelectionChanged(type) && legStatus(type) !== 'ready'" class="mt-1 text-caption">
                  Tarif tersimpan tetap dipakai selama pilihan ini tidak diubah.
                </p>
                <small v-if="legServerError(type)" class="block input-error-text">{{ legServerError(type) }}</small>
              </div>
            </div>
          </div>
        </Slideover.Description>

        <Slideover.Footer class="flex justify-end items-center gap-2 px-6 py-4">
          <Button
            type="button"
            variant="primary"
            class="inline-flex items-center gap-2"
            @click="transportPanelOpen = false"
          >
            <Lucide icon="Check" class="w-4 h-4" />
            Terapkan
          </Button>
        </Slideover.Footer>
      </Slideover.Panel>
    </Slideover>

    <QuotationFormChecklistSheet
      :open="checklistSheetOpen"
      :items="checklistItems"
      @close="checklistSheetOpen = false"
      @select="goToSection"
    />

    <FormModal
      :open="newContactOpen"
      title="Tambah Kontak Baru"
      description="Kontak baru ini langsung tersimpan di master data customer."
      :loading="newContactSaving"
      :error="newContactError"
      submit-text="Tambah"
      submit-icon="PlusCircle"
      @close="newContactOpen = false"
      @submit="submitNewContact"
    >
      <div class="space-y-3">
        <div>
          <FormLabel
            >Nama Lengkap
            <RequiredAsterisk />
          </FormLabel>
          <FormInput v-model="newContactForm.full_name" placeholder="Nama lengkap" />
        </div>
        <div>
          <FormLabel>Posisi/Jabatan</FormLabel>
          <FormInput v-model="newContactForm.position" placeholder="Contoh: Purchasing Manager" />
        </div>
        <div class="gap-3 grid grid-cols-2">
          <div>
            <FormLabel>Telepon</FormLabel>
            <FormInput v-model="newContactForm.phone" placeholder="021-xxxxxxx" />
          </div>
          <div>
            <FormLabel>Mobile</FormLabel>
            <FormInput v-model="newContactForm.mobile" placeholder="08xx-xxxx-xxxx" />
          </div>
        </div>
        <div>
          <FormLabel>Email</FormLabel>
          <FormInput v-model="newContactForm.email" type="email" placeholder="nama@email.com" />
        </div>
      </div>
    </FormModal>

    <template #sidebar>
      <QuotationFormChecklistCard
        :items="checklistItems"
        :missing-count="missingFieldCount"
        :loading="loading"
        :submit-disabled="isEditingExpiredPeriod"
        :submit-label="submitLabel"
        @cancel="goBack"
        @select="goToSection"
      />

      <QuotationPriceSummary :summary="priceSummary" :refund="refundSummary" animate-refund-total>
        <template #note>
          <p v-if="isEdit && !willRecalculate" class="mt-2 text-caption">Harga transport mengikuti harga tersimpan.</p>
        </template>
      </QuotationPriceSummary>
    </template>
  </FormPage>
</template>

<script setup lang="ts">
import { ref, reactive, computed, nextTick, watch } from "vue";
import { useRoute, useRouter } from "vue-router";
import axios from "axios";
import { useVuelidate } from "@vuelidate/core";
import { helpers, required, requiredIf } from "@vuelidate/validators";

import Alert from "@/components/Base/Alert";
import Button from "@/components/Base/Button";
import Lucide from "@/components/Base/Lucide";
import Tippy from "@/components/Base/Tippy";
import { FormCheck, FormInput, FormLabel, FormSelect, FormTextarea } from "@/components/Base/Form";
import { Slideover } from "@/components/Base/Headless";
import ConfirmDialog from "@/components/SystemDesign/Dialog/ConfirmDialog.vue";
import Badge from "@/components/SystemDesign/Data/Badge.vue";
import SimpleTable from "@/components/SystemDesign/Data/SimpleTable.vue";
import CardSection from "@/components/SystemDesign/Page/CardSection.vue";
import Combobox, { type SelectOption } from "@/components/SystemDesign/Form/Combobox.vue";
import NumberField from "@/components/SystemDesign/Form/NumberField.vue";
import FormPage from "@/components/SystemDesign/Form/FormPage.vue";
import FormModal from "@/components/SystemDesign/Form/FormModal.vue";
import RadioCard from "@/components/SystemDesign/Form/RadioCard.vue";
import RequiredAsterisk from "@/components/SystemDesign/Form/RequiredAsterisk.vue";
import { useNotification } from "@/components/SystemDesign/Notification/useNotification";
import { useTransportTariffOptions, type SavedLegRow } from "@/composables/useTransportTariffOptions";
import { useViewport } from "@/composables/useViewport";
import { useAuthStore } from "@/stores/auth";
import { DEFAULT_PPN_RATE, formatCurrency, formatVolume } from "@/utils/format";
import { actionErrorMessage, redirectToErrorPage } from "@/utils/http-error-route";
import { defaultCreateBrand } from "@/utils/quotation-brand";
import type {
  ApiResponse,
  QuotationBrand,
  QuotationFormChecklistItem,
  QuotationItemLine,
  QuotationPriceSummaryData,
  QuotationRefundSummary,
  TransportBasis,
  TransportLegType,
  TransportMode,
  TransportTariffOption,
} from "@/types";
import CompositionLine from "./components/CompositionLine.vue";
import ItemsPickerSlideover from "./components/ItemsPickerSlideover.vue";
import QuotationFormChecklistCard from "./components/QuotationFormChecklistCard.vue";
import QuotationFormChecklistSheet from "./components/QuotationFormChecklistSheet.vue";
import QuotationPriceSummary from "./components/QuotationPriceSummary.vue";
import RefundInputRow from "./components/RefundInputRow.vue";
import { transportBasisLabel, transportLegLabel } from "./status";

const route = useRoute();
const router = useRouter();
const auth = useAuthStore();
const { isPhone } = useViewport();
const { success, warning, error: notifyError } = useNotification();
const {
  load: loadTransportTariffs,
  clearSaved: clearSavedTariffs,
  registerSaved: registerSavedTariff,
  hasActiveTriple: hasActiveTariff,
  isSaved: isSavedTariff,
  areaOptions,
  transporterOptions,
  volumeOptions,
  tariffFor,
} = useTransportTariffOptions();

const QUOTATION_API_BASE = "/api/quotations";
const CHECKLIST_SHEET_CLOSE_MS = 250;
const OPTIONAL_TERMS_FIELDS = ["acuan_pembayaran", "order_method", "abrasi"];
const NOTES_FIELDS = ["catatan", "syarat_ketentuan"];

type QuotationUpdateResponse = ApiResponse<unknown> & { meta: { transport_recalculated: boolean } };
const TRANSPORT_LEG_TYPES = ["VESSEL", "TRUCK"] as const satisfies readonly TransportLegType[];

const METODE_LABELS = {
  FOB: "Free On Board",
  CIF: "Cost Insurance & Freight",
  DAP: "Delivery At Place",
  FOT: "Free On Truck",
  FRANCO: "",
} as const;

const TYPE_PENGIRIMAN_OPTIONS = [
  { value: "PROJECT", label: "Project" },
  { value: "RETAIL", label: "Retail" },
] as const;

type ItemsBasis = TransportBasis | "mixed" | "missing" | null;
type TransportLegStatus = "idle" | "ready" | "unavailable";

interface TransportLegState {
  checked: boolean;
  transporter_id: string;
  transport_area_id: string;
  volume_id: string;
}

interface LoadedTransportLeg {
  transporter_id: string;
  transport_area_id: string;
  volume_id: string;
  transport_tariff_id: number;
}

interface LoadedTransportState {
  basis: TransportBasis | null;
  mode: TransportMode | null;
  compositionKeys: string[];
  tariffKeys: string[];
  legs: Record<TransportLegType, LoadedTransportLeg | null>;
}

const customers = ref<any[]>([]);
const customerComboboxOptions = computed<SelectOption[]>(() =>
  customers.value.map((c) => ({ value: String(c.id_customer), label: c.company_name })),
);
const cabangs = ref<any[]>([]);
const savedSourceBranches = ref<{ id: number; name: string }[]>([]);
const produks = ref<any[]>([]);

const activeBrand = ref<QuotationBrand | null>(null);

const customerContacts = ref<any[]>([]);
const contactComboboxOptions = computed<SelectOption[]>(() =>
  customerContacts.value.map((c) => ({
    value: String(c.id),
    label: `${c.full_name}${c.position ? ` (${c.position})` : ""}`,
  })),
);
const customerContactsLoading = ref(false);
const newContactOpen = ref(false);
const newContactSaving = ref(false);
const newContactError = ref<string | null>(null);
const newContactForm = reactive({ full_name: "", position: "", phone: "", mobile: "", email: "" });

const transportLegs = reactive<Record<TransportLegType, TransportLegState>>({ VESSEL: emptyLeg(), TRUCK: emptyLeg() });
const loadedTransport = ref<LoadedTransportState | null>(null);
const serverErrors = ref<Record<string, string>>({});
const lastPayloadLegTypes = ref<TransportLegType[]>([]);
const recalcConfirmOpen = ref(false);

const loading = ref(false);
const pricePeriods = ref<any[]>([]);
const selectedPeriodId = ref<string>("");
const clonedFromNomor = ref<string | null>(null);

const isEditingExpiredPeriod = ref(false);
const loadedDisplayStatus = ref<string | null>(null);
const ppnRate = ref<number>(DEFAULT_PPN_RATE);

const itemsModalOpen = ref(false);
const checklistSheetOpen = ref(false);
const notesOpen = ref(false);
const optionalTermsOpen = ref(false);
const transportPanelOpen = ref(false);
const openRefundRowKeys = ref<Set<string>>(new Set());
const pendingBranchId = ref<number | null>(null);

function createDefaultForm() {
  return {
    nomor_penawaran: "",
    customer_id: "",
    customer_contact_id: "",
    branch_id: "" as number | "",
    masa_berlaku: "",
    sampai_dengan: "",

    type_pengiriman: "",
    metode: "",
    transport_mode: "" as TransportMode | "",
    items: [] as QuotationItemLine[],
    lokasi_pengiriman: "",
    keterangan: "",

    tipe_pembayaran: "",
    acuan_pembayaran: "",
    dp_persen: "",
    dp_keterangan: "",
    repayment_persen: "",
    repayment_hari: "",
    order_method: "",
    toleransi_penyusutan: null as number | null,
    abrasi: "",

    catatan: "",
    syarat_ketentuan: "",
    lampiran_tambahan: "",
  };
}

const form = reactive(createDefaultForm());

const idParam = computed(() => route.params.id as string | undefined);
const isEdit = computed(() => Boolean(idParam.value));
const isProenergi = computed<boolean>(() => activeBrand.value === "proenergi");

function round2(n: number): number {
  return Math.round(n * 100) / 100;
}

const totalQuantity = computed<number>(() => form.items.reduce((sum, it) => sum + Number(it.quantity || 0), 0));

const itemsBasis = computed<ItemsBasis>(() => {
  if (!form.items.length) return null;
  if (form.items.some((it) => it.cogs_basis === null)) return "missing";
  const first = form.items[0].cogs_basis;
  return form.items.every((it) => it.cogs_basis === first) ? first : "mixed";
});

const isMetodeLocked = computed<boolean>(() => itemsBasis.value === "franco");

const itemsEditable = computed<boolean>(() => !isEditingExpiredPeriod.value);

const metodeOptions = computed<Array<{ value: string; code: string; label: string }>>(() => {
  if (itemsBasis.value === "franco") return [metodeOption("FRANCO")];
  if (form.type_pengiriman === "PROJECT") return (["FOB", "CIF", "DAP"] as const).map(metodeOption);
  if (form.type_pengiriman === "RETAIL") return (["FOT", "FRANCO"] as const).map(metodeOption);
  return [];
});

const isEditingRejected = computed<boolean>(() => isEdit.value && loadedDisplayStatus.value === "rejected");

const submitLabel = computed<string>(() => {
  if (!isEdit.value) return "Simpan Draft Penawaran";
  return isEditingRejected.value ? "Simpan Perubahan" : "Update Draft Penawaran";
});

const isLegacyDraft = computed<boolean>(
  () => isEdit.value && loadedTransport.value !== null && loadedTransport.value.basis === null,
);

const payloadTransportMode = computed<TransportMode | null>(() =>
  itemsBasis.value === "loco" ? form.transport_mode || null : null,
);

const checkedLegTypes = computed<TransportLegType[]>(() =>
  TRANSPORT_LEG_TYPES.filter((type) => transportLegs[type].checked),
);

const payloadTransports = computed<Array<{ transport_type: TransportLegType; transport_tariff_id: number }>>(() => {
  if (payloadTransportMode.value !== "tariff") return [];
  const rows: Array<{ transport_type: TransportLegType; transport_tariff_id: number }> = [];
  for (const type of checkedLegTypes.value) {
    const tariffId = legPayloadTariffId(type);
    if (tariffId !== null) rows.push({ transport_type: type, transport_tariff_id: tariffId });
  }
  return rows;
});

const compositionChanged = computed<boolean>(() => {
  if (!loadedTransport.value) return false;
  return sortedKeys(form.items.map(itemCompositionKey)).join(",") !== loadedTransport.value.compositionKeys.join(",");
});

const tariffSelectionChanged = computed<boolean>(() => {
  if (!loadedTransport.value) return false;
  const keys = sortedKeys(
    (payloadTransportMode.value === "tariff" ? checkedLegTypes.value : []).flatMap((type) => {
      const tariffId = legTariffId(type);
      return tariffId === null ? [] : [`${type}|${tariffId}`];
    }),
  );
  if (keys.join(",") !== loadedTransport.value.tariffKeys.join(",")) return true;
  return payloadTransportMode.value === "tariff" && checkedLegTypes.value.some((type) => legTariffId(type) === null);
});

const modeChanged = computed<boolean>(() => {
  const loaded = loadedTransport.value;
  return loaded !== null && loaded.mode !== null && loaded.mode !== payloadTransportMode.value;
});

const willRecalculate = computed<boolean>(
  () => isEdit.value && (compositionChanged.value || tariffSelectionChanged.value || modeChanged.value),
);

const requiresFreshPricing = computed<boolean>(() => !isEdit.value || willRecalculate.value);

const freshLocoTransportPrice = computed<number | null>(() => {
  if (form.transport_mode === "pickup") return 0;
  if (form.transport_mode !== "tariff" || !checkedLegTypes.value.length) return null;
  let sum = 0;
  for (const type of checkedLegTypes.value) {
    const tariff = legTariff(type);
    if (legStatus(type) !== "ready" || !tariff) return null;
    sum += Number(tariff.price ?? 0);
  }
  return round2(sum);
});

const dppPreview = computed<number | null>(() => {
  let sum = 0;
  for (const it of form.items) {
    const total = itemFinalTotal(it);
    if (total === null) return null;
    sum += total;
  }
  return round2(sum);
});
const ppnPreview = computed<number | null>(() =>
  dppPreview.value === null ? null : round2(dppPreview.value * ppnRate.value),
);
const totalPreview = computed<number | null>(() =>
  dppPreview.value === null || ppnPreview.value === null ? null : round2(dppPreview.value + ppnPreview.value),
);

const transportBarErrors = computed<string[]>(() =>
  [serverError("transport_mode"), serverError("transports"), ...checkedLegTypes.value.map(legServerError)].filter(
    Boolean,
  ),
);

const priceSummary = computed<QuotationPriceSummaryData>(() => ({
  itemCount: form.items.length,
  totalVolume: totalQuantity.value,
  material: null,
  transport: null,
  dpp: dppPreview.value,
  ppnRate: ppnRate.value,
  ppn: ppnPreview.value,
  total: totalPreview.value,
}));

const refundSummary = computed<QuotationRefundSummary>(() => {
  const lines = form.items
    .filter((it) => itemRefundPerUnit(it) > 0)
    .map((it) => ({
      product_name: produkName(it.product_id),
      volume: Number(it.quantity || 0),
      refund: Number(it.refund || 0),
      other_cost: Number(it.other_cost || 0),
      refund_total: itemRefundTotal(it),
    }));
  return { lines, total: round2(lines.reduce((sum, line) => sum + line.refund_total, 0)) };
});

const pricingBlockers = computed<string[]>(() => {
  const blockers: string[] = [];
  if (!requiresFreshPricing.value) return blockers;
  if (itemsBasis.value === "mixed") blockers.push("Produk loco dan franco tidak boleh dalam satu penawaran.");
  if (itemsBasis.value === "missing") {
    blockers.push("Sebagian produk belum memiliki basis harga (loco/franco). Lengkapi di Periode Harga.");
  }
  if (itemsBasis.value === "loco") {
    if (!form.transport_mode) {
      blockers.push("Pilih moda angkutan (Kapal/Truck) atau Tanpa biaya transport.");
    } else if (form.transport_mode === "tariff") {
      if (!checkedLegTypes.value.length) blockers.push("Pilih minimal satu moda angkutan (Kapal/Truck).");
      for (const type of checkedLegTypes.value) {
        const leg = transportLegs[type];
        const label = transportLegLabel(type);
        if (!areaOptions(type).length) {
          blockers.push(`Belum ada tarif aktif untuk ${label}. Hubungi Logistik.`);
        } else if (!leg.transport_area_id || !leg.transporter_id || !leg.volume_id) {
          blockers.push(`Lengkapi wilayah, transportir, dan volume untuk ${label}.`);
        } else if (legStatus(type) === "unavailable") {
          blockers.push(`Tarif ${label} belum siap. Margin belum diisi Logistik.`);
        } else if (legStatus(type) !== "ready") {
          blockers.push(`Tarif ${label} tidak aktif. Pilih tarif lain.`);
        }
      }
    }
  }
  if (itemsBasis.value === "franco") {
    const missing = form.items.filter((it) => it.transport_price === null).map((it) => produkLabel(it.product_id));
    if (missing.length) blockers.push(`Margin transport belum diisi Logistik untuk: ${missing.join(", ")}.`);
  }
  return blockers;
});

const periodeOptions = computed(() => {
  const rank = (c: string) => (c === "active" ? 0 : c === "upcoming" ? 1 : 2);
  return [...pricePeriods.value]
    .filter((p) => p.category === "active" || p.category === "upcoming")
    .sort((a, b) => rank(a.category) - rank(b.category) || String(a.start_date).localeCompare(String(b.start_date)));
});

const periodeSelectList = computed(() => {
  const list = periodeOptions.value;
  const stored = form.masa_berlaku && form.sampai_dengan;
  const matched = list.some((p) => p.start_date === form.masa_berlaku && p.end_date === form.sampai_dengan);
  if (stored && !matched) {
    return [
      {
        id: "custom",
        category: "inactive",
        start_date: form.masa_berlaku,
        end_date: form.sampai_dengan,
        label: `${form.masa_berlaku} – ${form.sampai_dengan} (di luar daftar periode)`,
      },
      ...list,
    ];
  }
  return list;
});

const periodeIsChoice = computed(() => periodeSelectList.value.length > 1);

const selectedPeriodLabel = computed(() => {
  const p = periodeSelectList.value.find((x) => String(x.id) === String(selectedPeriodId.value));
  if (p) return p.label + (p.category === "upcoming" ? " · akan datang" : "");
  if (form.masa_berlaku) return `${form.masa_berlaku} s/d ${form.sampai_dengan}`;
  return "";
});

const selectedCustomer = computed(
  () => customers.value.find((c) => String(c.id_customer) === String(form.customer_id)) ?? null,
);
const typePengirimanTouched = ref(false);

function applyCustomerTypeDefault() {
  if (isEdit.value || typePengirimanTouched.value) return;
  const type = String(selectedCustomer.value?.customer_type ?? "").toUpperCase();
  if (type === "PROJECT" || type === "RETAIL") form.type_pengiriman = type;
}

const selectedContact = computed(
  () => customerContacts.value.find((c) => String(c.id) === String(form.customer_contact_id)) ?? null,
);

const produkById = computed<Record<string, any>>(() => {
  const m: Record<string, any> = {};
  for (const p of produks.value) m[String(p.id_produk)] = p;
  return m;
});

const selectedPeriodLabelText = computed(() => selectedPeriodLabel.value || form.masa_berlaku);

const sourceBranchOptions = computed<any[]>(() => {
  const options = [...cabangs.value];
  for (const saved of savedSourceBranches.value) {
    if (!options.some((option) => Number(option.id_cabang) === saved.id)) {
      options.push({ id_cabang: saved.id, nama_cabang: `${saved.name} (nonaktif)` });
    }
  }
  return options;
});

const selectedBranchName = computed<string>(
  () => sourceBranchOptions.value.find((c) => Number(c.id_cabang) === Number(form.branch_id))?.nama_cabang ?? "",
);

const hasOtherBranchItems = computed(
  () => form.branch_id !== "" && form.items.some((it) => Number(it.source_branch_id) !== Number(form.branch_id)),
);

const branchSelection = computed<number | "">({
  get: () => pendingBranchId.value ?? form.branch_id,
  set: (branchId) => {
    if (branchId === "") return;
    if (form.items.length === 0) form.branch_id = branchId;
    else pendingBranchId.value = branchId;
  },
});

function confirmBranchChange(): void {
  if (pendingBranchId.value === null) return;

  form.branch_id = pendingBranchId.value;
  form.items = [];
  openRefundRowKeys.value.clear();
  pendingBranchId.value = null;
}

const sectionEmptyCounts = computed(() => ({
  info: emptyRequiredCount(["customer_id", "customer_contact_id", "branch_id", "masa_berlaku", "sampai_dengan"]),
  delivery: emptyRequiredCount(["type_pengiriman", "metode"]),
  terms: emptyRequiredCount(["tipe_pembayaran", "toleransi_penyusutan", "dp_persen", "repayment_persen"]),
}));

const productDetail = computed<string>(() => {
  if (form.items.length === 0) return "Belum ada produk";
  if (v$.value.items.$invalid) return "Volume atau harga produk belum terisi";
  return pricingBlockers.value[0] ?? "";
});

const missingFieldCount = computed<number>(() => {
  const { info, delivery, terms } = sectionEmptyCounts.value;
  return info + delivery + terms + (productDetail.value === "" ? 0 : 1);
});

const phoneSubmitLabel = computed<string>(() => {
  if (!isEdit.value) return "Simpan Draft";
  return isEditingRejected.value ? "Simpan Perubahan" : "Update Draft";
});

const checklistItems = computed<QuotationFormChecklistItem[]>(() => {
  const { info, delivery, terms } = sectionEmptyCounts.value;

  return [
    {
      key: "info",
      label: "Informasi penawaran",
      anchor: "section-info",
      complete: info === 0,
      detail: sectionDetail(info),
    },
    {
      key: "product",
      label: "Produk dan harga",
      anchor: "section-product",
      complete: productDetail.value === "",
      detail: productDetail.value || "Lengkap",
    },
    {
      key: "delivery",
      label: "Pengiriman dan transport",
      anchor: "section-delivery",
      complete: delivery === 0,
      detail: sectionDetail(delivery),
    },
    { key: "terms", label: "Ketentuan", anchor: "section-terms", complete: terms === 0, detail: sectionDetail(terms) },
    { key: "notes", label: "Catatan dan syarat", anchor: "section-notes", complete: true, detail: "", optional: true },
  ];
});

const hasNotesContent = computed<boolean>(() => Boolean(form.catatan.trim() || form.syarat_ketentuan.trim()));

const hasOptionalTermsContent = computed<boolean>(() =>
  Boolean(form.order_method.trim() || form.abrasi.trim() || (isProenergi.value && form.acuan_pembayaran)),
);

const optionalTermsSummary = computed<string>(() =>
  [isProenergi.value ? "Acuan pembayaran" : "", "Metode pemesanan", "Abrasi"].filter(Boolean).join(", "),
);

const validationRules = computed(() => ({
  customer_id: { required: helpers.withMessage("Customer wajib diisi.", required) },
  customer_contact_id: { required: helpers.withMessage("Kontak tujuan wajib dipilih.", required) },
  branch_id: { required: helpers.withMessage("Cabang wajib dipilih.", required) },
  type_pengiriman: { required: helpers.withMessage("Type Pengiriman wajib dipilih.", required) },
  masa_berlaku: { required: helpers.withMessage("Periode harga wajib dipilih.", required) },
  sampai_dengan: {
    required: helpers.withMessage("Sampai dengan wajib diisi.", required),
    afterStart: helpers.withMessage(
      'Tanggal "Sampai Dengan" tidak boleh lebih awal dari "Masa Berlaku".',
      (value: string) => {
        if (!value || !form.masa_berlaku) return true;
        const mb = new Date(form.masa_berlaku).getTime();
        const sd = new Date(value).getTime();
        if (Number.isNaN(mb) || Number.isNaN(sd)) return true;
        return sd >= mb;
      },
    ),
  },
  metode: { required: helpers.withMessage("Metode wajib dipilih.", required) },
  tipe_pembayaran: { required: helpers.withMessage("Tipe pembayaran wajib dipilih.", required) },
  toleransi_penyusutan: { required: helpers.withMessage("Toleransi penyusutan wajib diisi.", required) },
  dp_persen: {
    requiredIfCustom: helpers.withMessage(
      "Persentase DP wajib diisi untuk tipe Custom.",
      requiredIf(() => form.tipe_pembayaran === "CUSTOM"),
    ),
  },
  repayment_persen: {
    requiredIfCustom: helpers.withMessage(
      "Persentase Repayment wajib diisi untuk tipe Custom.",
      requiredIf(() => form.tipe_pembayaran === "CUSTOM"),
    ),
  },
  items: {
    minLength: helpers.withMessage(
      "Minimal 1 item produk.",
      (val: QuotationItemLine[]) => Array.isArray(val) && val.length > 0,
    ),
    $each: helpers.forEach({
      product_id: { required: helpers.withMessage("Produk wajib dipilih.", required) },
      quantity: {
        positive: helpers.withMessage("Volume tiap produk wajib lebih dari 0.", (v: number | string) => Number(v) > 0),
      },
      unit_price: {
        positive: helpers.withMessage(
          "Harga per unit tiap item wajib lebih dari 0.",
          (v: number | string) => Number(v) > 0,
        ),
      },
    }),
  },
}));

const v$ = useVuelidate(validationRules, form);

watch(
  () => route.fullPath,
  () => {
    if (route.name === "forbidden" || route.name === "not-found") return;
    initializeForm();
  },
  { immediate: true },
);

watch(() => auth.user?.branch_id, applyDefaultBranch);

watch(hasNotesContent, (filled) => {
  if (filled) notesOpen.value = true;
});

watch(hasOptionalTermsContent, (filled) => {
  if (filled) optionalTermsOpen.value = true;
});

watch(selectedPeriodId, (id) => {
  if (id === "custom") return;
  const p = pricePeriods.value.find((x) => String(x.id) === String(id));
  form.masa_berlaku = p?.start_date ?? "";
  form.sampai_dengan = p?.end_date ?? "";
});

watch(
  () => form.customer_id,
  async (val) => {
    applyCustomerTypeDefault();
    await fetchCustomerContacts(val);
    if (
      form.customer_contact_id &&
      !customerContacts.value.some((c) => String(c.id) === String(form.customer_contact_id))
    ) {
      form.customer_contact_id = "";
    }
  },
);

watch(itemsBasis, (basis, previousBasis) => {
  if (basis === "franco") form.metode = "FRANCO";
  else if (previousBasis === "franco") form.metode = "";
});

watch(
  () => form.type_pengiriman,
  () => {
    if (form.metode && !metodeOptions.value.some((opt) => opt.value === form.metode)) form.metode = "";
  },
);

for (const type of TRANSPORT_LEG_TYPES) {
  watch(
    () => transportLegs[type].transport_area_id,
    () => reconcileLegTransporter(type),
  );
  watch(
    () => transportLegs[type].transporter_id,
    () => reconcileLegVolume(type),
  );
}

function emptyRequiredCount(fields: string[]): number {
  const fieldRules = v$.value as unknown as Record<string, { $invalid: boolean }>;
  return fields.filter((field) => fieldRules[field]?.$invalid).length;
}

function goToSection(anchor: string): void {
  if (anchor === "section-notes") notesOpen.value = true;

  const delay = checklistSheetOpen.value ? CHECKLIST_SHEET_CLOSE_MS : 0;
  checklistSheetOpen.value = false;
  nextTick(() => {
    setTimeout(() => document.getElementById(anchor)?.scrollIntoView({ behavior: "smooth", block: "start" }), delay);
  });
}

function sectionDetail(emptyCount: number): string {
  return emptyCount === 0 ? "Lengkap" : `${emptyCount} isian wajib kosong`;
}

function resetLocalState() {
  Object.assign(form, createDefaultForm());
  typePengirimanTouched.value = false;
  selectedPeriodId.value = "";
  clonedFromNomor.value = null;
  isEditingExpiredPeriod.value = false;
  loadedDisplayStatus.value = null;
  clearSavedTariffs();
  for (const type of TRANSPORT_LEG_TYPES) resetLeg(type);
  loadedTransport.value = null;
  serverErrors.value = {};
  lastPayloadLegTypes.value = [];
  recalcConfirmOpen.value = false;
  openRefundRowKeys.value.clear();
  pendingBranchId.value = null;
  notesOpen.value = false;
  optionalTermsOpen.value = false;
  checklistSheetOpen.value = false;
  v$.value.$reset();
}

function applyDefaultBranch() {
  if (isEdit.value || route.query.clone_from || form.branch_id !== "") return;

  const userBranchId = auth.user?.branch_id;
  if (userBranchId == null || !cabangs.value.some((c) => Number(c.id_cabang) === Number(userBranchId))) return;

  form.branch_id = Number(userBranchId);
}

async function initializeForm() {
  resetLocalState();
  activeBrand.value = isEdit.value || route.query.clone_from ? null : defaultCreateBrand(auth.can);
  await Promise.all([fetchSelects(), fetchTransportTariffs()]);
  if (!isEdit.value) {
    const defaultPeriod = periodeOptions.value[0];
    if (defaultPeriod) selectedPeriodId.value = String(defaultPeriod.id);

    if (route.query.clone_from) {
      await fetchCloneSource(String(route.query.clone_from));
    } else {
      if (route.query.customer_id) form.customer_id = String(route.query.customer_id);
      applyDefaultBranch();
    }
  } else {
    await fetchQuotation();
  }
}

async function fetchSelects() {
  try {
    const [cusData, cabData, prdData, ppData] = await Promise.all([
      axios.get("/api/customers", { params: { as_list: true } }),
      axios.get("/api/cabangs", { params: { as_list: 1 } }),
      axios.get("/api/produks", { params: { with: "ukuran", per_page: 1000 } }),
      axios.get("/api/price-periods"),
    ]);
    customers.value = cusData.data.data || cusData.data;
    cabangs.value = cabData.data.data || cabData.data;
    produks.value = prdData.data.data || prdData.data;
    pricePeriods.value = ppData.data.data || ppData.data;
  } catch {
    notifyError("Gagal", "Gagal memuat data master");
  }
}

async function fetchCustomerContacts(customerId: number | string) {
  if (!customerId) {
    customerContacts.value = [];
    return;
  }
  customerContactsLoading.value = true;
  try {
    const { data } = await axios.get(`/api/customers/${customerId}/contacts`);
    customerContacts.value = Array.isArray(data) ? data : (data.data ?? []);
  } catch {
    customerContacts.value = [];
    notifyError("Gagal", "Gagal memuat kontak customer");
  } finally {
    customerContactsLoading.value = false;
  }
}

async function fetchTransportTariffs() {
  try {
    await loadTransportTariffs();
  } catch {
    notifyError("Gagal", "Gagal memuat tarif transport");
  }
}

async function fetchPeriodPriceRows(periodId: string | number): Promise<any[]> {
  const { data } = await axios.get("/api/product-prices", { params: { price_period_id: periodId, as_list: 1 } });
  return data.data || data || [];
}

async function fetchQuotation() {
  try {
    const { data: body } = await axios.get<ApiResponse<any>>(`${QUOTATION_API_BASE}/${idParam.value}`);
    const data = body.data;
    activeBrand.value = data.brand;

    isEditingExpiredPeriod.value = isDateExpired(data.sampai_dengan);
    loadedDisplayStatus.value = data.display_status ?? data.status ?? null;
    ppnRate.value = Number(data.ppn_rate ?? DEFAULT_PPN_RATE);
    selectedPeriodId.value = data.price_period_id != null ? String(data.price_period_id) : "";

    Object.assign(form, {
      nomor_penawaran: data.nomor_penawaran,
      customer_id: data.customer_id ? String(data.customer_id) : "",
      customer_contact_id: data.customer_contact?.id_contact ? String(data.customer_contact.id_contact) : "",
      branch_id: data.branch_id,
      masa_berlaku: data.masa_berlaku,
      sampai_dengan: data.sampai_dengan,

      type_pengiriman: data.type_pengiriman || "",
      metode: data.metode || "",
      lokasi_pengiriman: data.lokasi_pengiriman || "",
      keterangan: data.keterangan || "",

      tipe_pembayaran: data.tipe_pembayaran || "",
      acuan_pembayaran: data.acuan_pembayaran || "",
      dp_persen: formatInt(data.dp_persen),
      dp_keterangan: data.dp_keterangan || "",
      repayment_persen: formatInt(data.repayment_persen),
      repayment_hari: formatInt(data.repayment_hari),
      order_method: data.order_method || "",
      toleransi_penyusutan: toleranceFromApi(data.toleransi_penyusutan),
      abrasi: data.abrasi || "",

      catatan: data.catatan || "",
      syarat_ketentuan: data.syarat_ketentuan || "",
      lampiran_tambahan: data.lampiran_tambahan || "",
    });

    const savedBranchById = new Map<number, string>();
    for (const it of data.items) {
      const branch = it.source_branch;
      if (branch?.id != null) savedBranchById.set(Number(branch.id), branch.nama_cabang ?? `#${branch.id}`);
    }
    savedSourceBranches.value = [...savedBranchById].map(([id, name]) => ({ id, name }));

    form.items = data.items.map((it: any) => ({
      product_id: it.product_id ? String(it.product_id) : "",
      source_branch_id: it.source_branch_id != null ? String(it.source_branch_id) : "",
      product_price_id: it.product_price_id ?? null,
      source_name: it.source_branch?.nama_cabang ?? "",
      quantity: Number(it.quantity ?? 0),
      unit_price: Number(it.unit_price ?? 0),
      harga_price_list: Number(it.price_list ?? 0),
      cogs_basis: it.cogs_basis ?? null,
      transport_price: null,
      saved_transport_price: Number(it.transport_price ?? 0),
      refund: Number(it.refund ?? 0),
      other_cost: Number(it.other_cost ?? 0),
    }));
    applySourceTransports(data, true);

    if (data.price_period_id != null) {
      const rows = await fetchPeriodPriceRows(data.price_period_id).catch(() => [] as any[]);
      for (const item of form.items) {
        const row = rows.find((r) => r.id === item.product_price_id);
        if (row && row.transport_price != null) item.transport_price = Number(row.transport_price);
      }
    }
  } catch (e: any) {
    if (redirectToErrorPage(router, e.response?.status)) return;
    notifyError("Gagal", "Gagal memuat data penawaran");
  }
}

async function fetchCloneSource(cloneFromId: string) {
  try {
    const { data: body } = await axios.get<ApiResponse<any>>(`${QUOTATION_API_BASE}/${cloneFromId}`);
    const data = body.data;
    activeBrand.value = data.brand;
    clonedFromNomor.value = data.nomor_penawaran || null;

    form.customer_id = data.customer_id ? String(data.customer_id) : "";
    form.customer_contact_id = data.customer_contact?.id_contact ? String(data.customer_contact.id_contact) : "";
    form.branch_id = data.branch_id;

    form.type_pengiriman = data.type_pengiriman || "";
    typePengirimanTouched.value = true;
    form.metode = data.metode || "";
    form.lokasi_pengiriman = data.lokasi_pengiriman || "";
    form.keterangan = data.keterangan || "";

    form.tipe_pembayaran = data.tipe_pembayaran || "";
    form.acuan_pembayaran = data.acuan_pembayaran || "";
    form.dp_persen = formatInt(data.dp_persen);
    form.dp_keterangan = data.dp_keterangan || "";
    form.repayment_persen = formatInt(data.repayment_persen);
    form.repayment_hari = formatInt(data.repayment_hari);
    form.order_method = data.order_method || "";
    form.toleransi_penyusutan = toleranceFromApi(data.toleransi_penyusutan);
    form.abrasi = data.abrasi || "";

    form.catatan = data.catatan || "";
    form.syarat_ketentuan = data.syarat_ketentuan || "";
    form.lampiran_tambahan = data.lampiran_tambahan || "";

    await remapClonedItems(Array.isArray(data.items) ? data.items : []);
    applySourceTransports(data, false);

    success(
      "Data Dimuat",
      `Data dari penawaran ${data.nomor_penawaran} berhasil disalin ke form ini. Periksa kembali item & periode harga sebelum menyimpan.`,
    );
  } catch {
    activeBrand.value = defaultCreateBrand(auth.can);
    notifyError("Gagal", "Gagal memuat data penawaran sumber untuk disalin.");
  }
}

async function remapClonedItems(oldItems: any[]) {
  const targetPeriodId = selectedPeriodId.value;
  if (!targetPeriodId || targetPeriodId === "custom") {
    form.items = [];
    return;
  }

  try {
    const rows = await fetchPeriodPriceRows(targetPeriodId);
    const rowByPriceId = new Map<string, any>();
    const rowsByProductBranch = new Map<string, any[]>();
    for (const r of rows) {
      rowByPriceId.set(String(r.id), r);
      const key = `${r.product_id}:${r.branch_id}`;
      rowsByProductBranch.set(key, [...(rowsByProductBranch.get(key) ?? []), r]);
    }

    const remapped: QuotationItemLine[] = [];
    const skipped: string[] = [];
    const otherBranch: string[] = [];

    for (const it of oldItems) {
      if (Number(it.source_branch_id) !== Number(form.branch_id)) {
        otherBranch.push(it.product?.nama_produk || `#${it.product_id}`);
        continue;
      }

      const candidates = rowsByProductBranch.get(`${it.product_id}:${it.source_branch_id}`) ?? [];
      const row =
        rowByPriceId.get(String(it.product_price_id)) ?? (candidates.length === 1 ? candidates[0] : undefined);
      if (!row) {
        skipped.push(it.product?.nama_produk || `#${it.product_id}`);
        continue;
      }
      const harga =
        isProenergi.value && Number(row.price_list_pe) > 0 ? Number(row.price_list_pe) : Number(row.price_list);
      remapped.push({
        product_id: String(it.product_id ?? ""),
        source_branch_id: it.source_branch_id != null ? String(it.source_branch_id) : "",
        product_price_id: row.id,
        source_name: it.source_branch?.nama_cabang ?? "",
        quantity: Number(it.quantity ?? 0),
        unit_price: Number(it.unit_price ?? 0) || harga,
        harga_price_list: harga || 0,
        cogs_basis: row.cogs_basis ?? null,
        transport_price: row.transport_price == null ? null : Number(row.transport_price),
        saved_transport_price: null,
        refund: Number(it.refund ?? 0),
        other_cost: Number(it.other_cost ?? 0),
      });
    }

    form.items = remapped;

    const reasons = [
      skipped.length ? `Tidak tersedia di periode harga aktif: ${skipped.join(", ")}.` : "",
      otherBranch.length ? `Memakai harga cabang lain: ${otherBranch.join(", ")}.` : "",
    ].filter(Boolean);

    if (reasons.length) {
      notifyError("Sebagian Item Tidak Bisa Dibawa", `${reasons.join(" ")} Tambahkan lewat "Atur Produk".`);
    }
  } catch {
    form.items = [];
    notifyError("Gagal", "Gagal mencocokkan item penawaran ke periode harga aktif.");
  }
}

function openItemsModal() {
  if (form.branch_id === "") {
    notifyError("Cabang belum dipilih", "Pilih cabang dulu sebelum memilih produk.");
    return;
  }
  if (!selectedPeriodId.value || selectedPeriodId.value === "custom") {
    notifyError("Periode belum siap", "Pilih periode harga dulu sebelum memilih produk.");
    return;
  }
  itemsModalOpen.value = true;
}

function removeItem(index: number) {
  const [removed] = form.items.splice(index, 1);
  if (removed) openRefundRowKeys.value.delete(refundRowKey(removed));
  serverErrors.value = Object.fromEntries(
    Object.entries(serverErrors.value).filter(([key]) => !key.startsWith("items.")),
  );
}

function onItemsSaved(items: QuotationItemLine[]) {
  form.items = items.map((x) => ({ ...x }));
  const keptKeys = new Set(form.items.map(refundRowKey));
  openRefundRowKeys.value = new Set([...openRefundRowKeys.value].filter((key) => keptKeys.has(key)));
  itemsModalOpen.value = false;
}

function fieldError(field: string): string {
  const f = (v$.value as any)[field];
  return f?.$error ? (f.$errors[0]?.$message?.toString() ?? "") : "";
}

function inputClass(field: string): string {
  return (v$.value as any)[field]?.$error ? "input-error" : "";
}

function collectErrorMessages(): string[] {
  const msgs: string[] = [];
  const push = (m?: string) => {
    if (m && !msgs.includes(m)) msgs.push(m);
  };

  for (const e of v$.value.$errors) push(e.$message?.toString());

  const eachErrors = (v$.value.items as any)?.$each?.$response?.$errors ?? [];
  for (const rowError of eachErrors) {
    if (!rowError) continue;
    for (const field of Object.keys(rowError)) {
      for (const er of rowError[field]) push(er?.$message?.toString());
    }
  }
  return msgs;
}

async function submitForm() {
  serverErrors.value = {};
  if (isEditingExpiredPeriod.value) {
    notifyError(
      "Tidak Bisa Disimpan",
      'Periode harga penawaran ini sudah tidak aktif. Gunakan tombol "Buat Penawaran Baru dari Ini" di atas.',
    );
    return;
  }
  if (!selectedPeriodId.value || selectedPeriodId.value === "custom") {
    notifyError("Periode belum dipilih", "Pilih periode harga yang aktif untuk penawaran ini.");
    return;
  }
  const valid = await v$.value.$validate();
  if (!valid) {
    notifyError("Validasi Gagal", "Periksa kembali isian berikut:", { items: collectErrorMessages() });
    return;
  }
  if (pricingBlockers.value.length) {
    notifyError("Harga Transport Belum Siap", "Periksa kembali isian berikut:", { items: pricingBlockers.value });
    return;
  }
  if (willRecalculate.value) {
    recalcConfirmOpen.value = true;
    return;
  }
  await saveQuotation();
}

function confirmRecalculate() {
  recalcConfirmOpen.value = false;
  saveQuotation();
}

async function saveQuotation() {
  loading.value = true;
  lastPayloadLegTypes.value = payloadTransports.value.map((row) => row.transport_type);
  try {
    const payloadItems = form.items.map((it) => ({
      product_id: Number(it.product_id),
      source_branch_id: Number(it.source_branch_id),
      product_price_id: Number(it.product_price_id),
      quantity: Number(it.quantity),
      unit_price: Number(it.unit_price),
      refund: Number(it.refund || 0),
      other_cost: Number(it.other_cost || 0),
    }));

    const payload = {
      customer_id: Number(form.customer_id),
      customer_contact_id: Number(form.customer_contact_id),
      branch_id: form.branch_id,
      price_period_id: Number(selectedPeriodId.value),

      type_pengiriman: form.type_pengiriman,
      metode: form.metode,
      transport_mode: payloadTransportMode.value,
      transports: payloadTransports.value,
      items: payloadItems,
      lokasi_pengiriman: form.lokasi_pengiriman,
      keterangan: form.keterangan,

      tipe_pembayaran: form.tipe_pembayaran,
      ...(isProenergi.value ? { acuan_pembayaran: form.acuan_pembayaran } : {}),
      dp_persen: parseInt((form.dp_persen || "0").replace(/\./g, ""), 10) || 0,
      dp_keterangan: form.dp_keterangan,
      repayment_persen: parseInt((form.repayment_persen || "0").replace(/\./g, ""), 10) || 0,
      repayment_hari: parseInt((form.repayment_hari || "0").replace(/\./g, ""), 10) || 0,
      order_method: form.order_method,
      toleransi_penyusutan: form.toleransi_penyusutan,
      abrasi: form.abrasi,

      catatan: form.catatan,
      syarat_ketentuan: form.syarat_ketentuan,
      lampiran_tambahan: form.lampiran_tambahan,
      ...(isEdit.value ? {} : { brand: activeBrand.value }),
    };

    if (isEdit.value) {
      const { data: body } = await axios.put<QuotationUpdateResponse>(
        `${QUOTATION_API_BASE}/${idParam.value}`,
        payload,
      );
      if (body.meta?.transport_recalculated === true) {
        warning("Penawaran Diupdate", body.message || "Harga transport dihitung ulang mengikuti tarif terbaru.");
      } else {
        success("Berhasil", body.message || "Penawaran berhasil diupdate.");
      }
      router.push({ name: "quotations.show", params: { id: idParam.value } });
    } else {
      const { data: body } = await axios.post<ApiResponse<{ id: number }>>(QUOTATION_API_BASE, payload);
      success("Berhasil", body.message || "Penawaran berhasil dibuat.");
      router.push({ name: "quotations.show", params: { id: body.data.id } });
    }
  } catch (e: any) {
    if (e.response?.status === 422 && e.response.data.errors) {
      applyServerErrors(e.response.data.errors);
      const items = Object.values(e.response.data.errors).flat() as string[];
      notifyError("Validasi Backend Gagal", "Perbaiki data berikut:", { items });
    } else if (e.response?.status === 409) {
      notifyError("Gagal", e.response.data?.message || "Penawaran tidak bisa diubah.");
      router.push({ name: "quotations.show", params: { id: idParam.value } });
    } else {
      notifyError("Gagal", actionErrorMessage(e, "Gagal menyimpan penawaran."));
    }
  } finally {
    loading.value = false;
  }
}

function applyServerErrors(errors: Record<string, string[]>) {
  serverErrors.value = Object.fromEntries(Object.entries(errors).map(([key, messages]) => [key, messages[0] ?? ""]));
  openRefundRowsWithErrors();
  openFoldedSectionsWithErrors();
}

function openFoldedSectionsWithErrors() {
  if (OPTIONAL_TERMS_FIELDS.some((field) => serverError(field))) optionalTermsOpen.value = true;
  if (NOTES_FIELDS.some((field) => serverError(field))) notesOpen.value = true;
}

function serverError(key: string): string {
  return serverErrors.value[key] ?? "";
}

function legServerError(type: TransportLegType): string {
  const index = lastPayloadLegTypes.value.indexOf(type);
  if (index === -1) return "";
  return serverError(`transports.${index}.transport_tariff_id`) || serverError(`transports.${index}.transport_type`);
}

function itemServerError(index: number): string {
  return serverError(`items.${index}.product_price_id`);
}

function refundRowKey(it: QuotationItemLine): string {
  return `${it.product_id}-${it.source_branch_id}-${it.product_price_id ?? "none"}`;
}

function refundPanelId(it: QuotationItemLine): string {
  return `refund-panel-${refundRowKey(it)}`;
}

function isRefundRowOpen(it: QuotationItemLine): boolean {
  return openRefundRowKeys.value.has(refundRowKey(it));
}

function toggleRefundRow(it: QuotationItemLine) {
  const key = refundRowKey(it);
  if (!openRefundRowKeys.value.delete(key)) openRefundRowKeys.value.add(key);
}

function openRefundRowsWithErrors() {
  form.items.forEach((it, index) => {
    if (serverError(`items.${index}.refund`) || serverError(`items.${index}.other_cost`)) {
      openRefundRowKeys.value.add(refundRowKey(it));
    }
  });
}

function emptyLeg(): TransportLegState {
  return { checked: false, transporter_id: "", transport_area_id: "", volume_id: "" };
}

function resetLeg(type: TransportLegType, patch: Partial<TransportLegState> = {}) {
  Object.assign(transportLegs[type], emptyLeg(), patch);
}

function onLegToggle(type: TransportLegType, checked: boolean) {
  if (!checked) resetLeg(type);
  transportLegs[type].checked = checked;
  form.transport_mode = checkedLegTypes.value.length ? "tariff" : "";
}

function onPickupToggle(checked: boolean) {
  if (checked) {
    for (const type of TRANSPORT_LEG_TYPES) resetLeg(type);
    form.transport_mode = "pickup";
  } else {
    form.transport_mode = "";
  }
}

function sortedKeys(keys: string[]): string[] {
  return [...keys].sort();
}

function itemCompositionKey(it: QuotationItemLine): string {
  return `${Number(it.product_id)}|${Number(it.source_branch_id)}|${Number(it.product_price_id)}`;
}

function metodeOption(value: keyof typeof METODE_LABELS): { value: string; code: string; label: string } {
  return { value, code: value === "FRANCO" ? "Franco" : value, label: METODE_LABELS[value] };
}

function selectTypePengiriman(value: string) {
  typePengirimanTouched.value = true;
  form.type_pengiriman = value;
}

function legSelectionChanged(type: TransportLegType): boolean {
  if (!loadedTransport.value) return true;
  const loaded = loadedTransport.value.legs[type];
  const leg = transportLegs[type];
  if (!loaded) return leg.checked;
  return (
    !leg.checked ||
    leg.transporter_id !== loaded.transporter_id ||
    leg.transport_area_id !== loaded.transport_area_id ||
    leg.volume_id !== loaded.volume_id
  );
}

function legTariffId(type: TransportLegType): number | null {
  if (isEdit.value && !legSelectionChanged(type)) return loadedTransport.value?.legs[type]?.transport_tariff_id ?? null;
  return legStatus(type) === "ready" ? (legTariff(type)?.id ?? null) : null;
}

function legPayloadTariffId(type: TransportLegType): number | null {
  const selectedId = legTariffId(type);
  if (!isEdit.value || legSelectionChanged(type) || !requiresFreshPricing.value) return selectedId;
  return legStatus(type) === "ready" ? (legTariff(type)?.id ?? selectedId) : selectedId;
}

function legTariff(type: TransportLegType): TransportTariffOption | null {
  const leg = transportLegs[type];
  if (!leg.checked) return null;
  return tariffFor(type, leg.transport_area_id, leg.transporter_id, leg.volume_id);
}

function legStatus(type: TransportLegType): TransportLegStatus {
  const tariff = legTariff(type);
  if (!tariff || isSavedTariff(tariff)) return "idle";
  return tariff.available ? "ready" : "unavailable";
}

function reconcileLegVolume(type: TransportLegType) {
  const leg = transportLegs[type];
  if (!leg.checked) return;
  const options = volumeOptions(type, leg.transport_area_id, leg.transporter_id);
  if (!options.some((opt) => opt.value === leg.volume_id)) leg.volume_id = "";
  if (!leg.volume_id && options.length === 1) leg.volume_id = options[0].value;
}

function reconcileLegTransporter(type: TransportLegType) {
  const leg = transportLegs[type];
  if (!leg.checked) return;
  const options = transporterOptions(type, leg.transport_area_id);
  if (!options.some((opt) => opt.value === leg.transporter_id)) leg.transporter_id = "";
  if (!leg.transporter_id && options.length === 1) leg.transporter_id = options[0].value;
  reconcileLegVolume(type);
}

function applySourceTransports(data: any, asLoadedState: boolean) {
  const rows: SavedLegRow[] = Array.isArray(data.transports) ? data.transports : [];
  const legs: Record<TransportLegType, LoadedTransportLeg | null> = { VESSEL: null, TRUCK: null };

  clearSavedTariffs();
  for (const type of TRANSPORT_LEG_TYPES) resetLeg(type);
  for (const row of rows) {
    const type = row.transport_type;
    const selection = {
      transporter_id: String(row.transporter_id ?? ""),
      transport_area_id: String(row.transport_area_id ?? ""),
      volume_id: String(row.volume_id ?? ""),
    };
    if (asLoadedState) {
      registerSavedTariff(row);
      resetLeg(type, { checked: true, ...selection });
      legs[type] = { ...selection, transport_tariff_id: Number(row.transport_tariff_id) };
    } else if (hasActiveTariff(type, selection.transport_area_id, selection.transporter_id, selection.volume_id)) {
      resetLeg(type, { checked: true, ...selection });
    } else {
      resetLeg(type, { checked: true });
      warning(
        "Tarif Tidak Tersedia",
        `Tarif ${transportLegLabel(type)} pada penawaran sumber sudah tidak aktif. Pilih ulang wilayah, transportir, dan volume.`,
      );
    }
  }

  form.transport_mode = itemsBasis.value === "franco" ? "" : (data.transport_mode ?? (rows.length ? "tariff" : ""));

  if (asLoadedState) {
    loadedTransport.value = {
      basis: data.transport_basis ?? null,
      mode: data.transport_mode ?? null,
      compositionKeys: sortedKeys(form.items.map(itemCompositionKey)),
      tariffKeys: sortedKeys(rows.map((row) => `${row.transport_type}|${row.transport_tariff_id}`)),
      legs,
    };
  }
}

function itemTransportPrice(it: QuotationItemLine): number | null {
  if (!requiresFreshPricing.value) return it.saved_transport_price ?? 0;
  if (itemsBasis.value === "franco") return it.transport_price;
  if (itemsBasis.value === "loco") return freshLocoTransportPrice.value;
  return null;
}

function itemFinalPrice(it: QuotationItemLine): number | null {
  const transport = itemTransportPrice(it);
  return transport === null ? null : round2(Number(it.unit_price) + transport);
}

function itemFinalTotal(it: QuotationItemLine): number | null {
  const finalPrice = itemFinalPrice(it);
  return finalPrice === null ? null : round2(Number(it.quantity) * finalPrice);
}

function itemRefundPerUnit(it: QuotationItemLine): number {
  return round2(Number(it.refund || 0) + Number(it.other_cost || 0));
}

function itemRefundTotal(it: QuotationItemLine): number {
  return round2(itemRefundPerUnit(it) * Number(it.quantity || 0));
}

function goBack() {
  router.push({ name: "quotations.index" });
}

function openCloneFromCurrentEdit() {
  router.push({ name: "quotations.create", query: { clone_from: String(idParam.value) } });
}

function openNewContactForm() {
  if (!form.customer_id) return;
  newContactError.value = null;
  Object.assign(newContactForm, { full_name: "", position: "", phone: "", mobile: "", email: "" });
  newContactOpen.value = true;
}

async function submitNewContact() {
  newContactError.value = null;
  if (!newContactForm.full_name.trim()) {
    newContactError.value = "Nama wajib diisi.";
    return;
  }
  newContactSaving.value = true;
  try {
    const { data } = await axios.post(`/api/customers/${form.customer_id}/contacts`, {
      full_name: newContactForm.full_name.trim(),
      position: newContactForm.position.trim() || null,
      phone: newContactForm.phone.trim() || null,
      mobile: newContactForm.mobile.trim() || null,
      email: newContactForm.email.trim() || null,
    });
    customerContacts.value.push(data);
    form.customer_contact_id = String(data.id);
    newContactOpen.value = false;
    success("Berhasil", "Kontak berhasil ditambahkan.");
  } catch (e: any) {
    if (e.response?.status === 422) {
      const errors = e.response?.data?.errors || {};
      newContactError.value = (Object.values(errors)[0] as string[])?.[0] || "Periksa kembali input Anda.";
    } else {
      newContactError.value = e.response?.data?.message ?? "Gagal menyimpan kontak.";
    }
  } finally {
    newContactSaving.value = false;
  }
}

function isDateExpired(dateStr: string | null | undefined): boolean {
  if (!dateStr) return false;
  const end = new Date(dateStr);
  const today = new Date(new Date().toDateString());
  return end < today;
}

function produkName(id: string | number): string {
  const p = produkById.value[String(id)];
  return p ? p.nama_produk : `#${id}`;
}

function produkSize(id: string | number): string {
  const ukuran = produkById.value[String(id)]?.ukuran;
  if (!ukuran?.nama_ukuran) return "";
  return `${ukuran.nama_ukuran}${ukuran.satuan?.nama_satuan ? " " + ukuran.satuan.nama_satuan : ""}`;
}

function itemFieldError(index: number, field: "quantity" | "unit_price"): string {
  const items = v$.value.items as any;
  if (!items?.$dirty) return "";
  const rowErrors = items.$each?.$response?.$errors?.[index]?.[field] ?? [];
  return rowErrors[0]?.$message?.toString() ?? "";
}

function produkLabel(id: string | number): string {
  const p = produkById.value[String(id)];
  if (!p) return `#${id}`;
  const uk = p.ukuran?.nama_ukuran
    ? ` · ${p.ukuran.nama_ukuran}${p.ukuran?.satuan?.nama_satuan ? " " + p.ukuran.satuan.nama_satuan : ""}`
    : "";
  return `${p.nama_produk}${uk}`;
}

function formatNumeric(obj: any, field: any, e: Event) {
  const raw = (e.target as HTMLInputElement).value.replace(/[^\d]/g, "");
  const num = parseInt(raw, 10);
  obj[field] = isNaN(num) ? "" : num.toLocaleString("id-ID");
}

const isZeroTolerance = computed<boolean>(() => form.toleransi_penyusutan === 0);

function toleranceFromApi(v: number | string | null | undefined): number | null {
  if (v === null || v === undefined || v === "") return null;
  const num = Number(v);
  return Number.isNaN(num) ? null : num;
}

function formatInt(v: number | string | null | undefined): string {
  const n = typeof v === "string" ? parseInt(v.replace(/\D/g, ""), 10) : (v ?? 0);
  return Number.isFinite(n) ? (n as number).toLocaleString("id-ID") : "";
}
</script>
