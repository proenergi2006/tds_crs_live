<template>
  <FormModal
    :open="open"
    :title="mode === 'create' ? 'Tambah Kontak' : 'Edit Kontak'"
    description="Data kontak penanggung jawab customer."
    :loading="saving"
    :error="error"
    :submit-text="mode === 'create' ? 'Tambah' : 'Simpan'"
    :submit-icon="mode === 'create' ? 'PlusCircle' : 'Save'"
    @close="emit('close')"
    @submit="emit('submit')"
  >
    <div class="space-y-3">
      <div v-if="mode === 'edit' && !readonly" class="flex justify-end">
        <Button
          size="sm"
          variant="soft-danger"
          class="inline-flex max-md:min-h-11 items-center gap-2"
          @click="editingContact && emit('confirm-delete', editingContact)"
        >
          <Lucide icon="Trash2" class="h-4 w-4" />
          Hapus Kontak
        </Button>
      </div>
      <div>
        <FormLabel>Nama Lengkap *</FormLabel>
        <FormInput v-model="form.full_name" placeholder="Nama lengkap" />
      </div>
      <div>
        <FormLabel>Posisi/Jabatan</FormLabel>
        <FormInput v-model="form.position" placeholder="Contoh: Finance Manager" />
      </div>
      <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
        <div>
          <FormLabel>Telepon</FormLabel>
          <FormInput
            :value="form.phone"
            inputmode="tel"
            placeholder="cth. (021) 5551234"
            @input="emit('phone-input', $event)"
          />
        </div>
        <div>
          <FormLabel>Ponsel</FormLabel>
          <FormInput
            :value="form.mobile"
            inputmode="numeric"
            placeholder="cth. 0812 3456 7890"
            @input="emit('mobile-input', $event)"
          />
        </div>
      </div>
      <div>
        <FormLabel>Email</FormLabel>
        <FormInput v-model="form.email" type="email" placeholder="nama@email.com" />
      </div>
    </div>

    <DeleteRecordDialog
      :open="deleteDialogOpen"
      title="Hapus Kontak"
      :description="`Kontak ${deleteTarget?.full_name ?? ''} akan dihapus permanen.`"
      :loading="deleteLoading"
      @close="emit('close-delete')"
      @confirm="emit('perform-delete')"
    />
  </FormModal>
</template>

<script setup lang="ts">
import Button from "@/components/Base/Button";
import Lucide from "@/components/Base/Lucide";
import { FormInput, FormLabel } from "@/components/Base/Form";
import DeleteRecordDialog from "@/components/SystemDesign/Dialog/DeleteRecordDialog.vue";
import FormModal from "@/components/SystemDesign/Form/FormModal.vue";

import type { ContactFormState } from "../../composables/useCustomerContacts";
import type { CustomerContactRecord } from "../../types";

defineProps<{
  open: boolean;
  mode: "create" | "edit";
  saving: boolean;
  error: string | null;
  readonly: boolean;
  form: ContactFormState;
  editingContact: CustomerContactRecord | null;
  deleteDialogOpen: boolean;
  deleteTarget: CustomerContactRecord | null;
  deleteLoading: boolean;
}>();

const emit = defineEmits<{
  (e: "close"): void;
  (e: "submit"): void;
  (e: "phone-input", event: Event): void;
  (e: "mobile-input", event: Event): void;
  (e: "confirm-delete", contact: CustomerContactRecord): void;
  (e: "close-delete"): void;
  (e: "perform-delete"): void;
}>();
</script>
