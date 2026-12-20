import { reactive, ref, type Ref } from "vue";

import { useNotification } from "@/components/SystemDesign/Notification/useNotification";
import { createResourceApi } from "@/utils/resourceApi";

import type { CustomerContactRecord } from "../types";

export interface ContactFormState {
  id: number | null;
  full_name: string;
  position: string;
  phone: string;
  mobile: string;
  email: string;
}

export function formatOfficePhone(raw: string | null | undefined): string {
  const digits = (raw ?? "").replace(/\D/g, "").slice(0, 12);
  return digits.length <= 3 ? digits : `(${digits.slice(0, 3)}) ${digits.slice(3)}`;
}

export function groupMobileDigits(raw: string | null | undefined): string {
  return (raw ?? "")
    .replace(/\D/g, "")
    .slice(0, 14)
    .replace(/(\d{4})(?=\d)/g, "$1 ");
}

function stripPhoneDigits(raw: string | null | undefined): string {
  return (raw ?? "").replace(/\D/g, "");
}

function applyFormattedInput(event: Event, formatFn: (raw: string) => string, assign: (value: string) => void): void {
  const target = event.target as HTMLInputElement;
  const caret = target.selectionStart ?? target.value.length;
  const digitsBeforeCaret = target.value.slice(0, caret).replace(/\D/g, "").length;

  const formatted = formatFn(target.value);
  assign(formatted);
  target.value = formatted;

  let pos = 0;
  let seen = 0;
  while (pos < formatted.length && seen < digitsBeforeCaret) {
    if (/\d/.test(formatted[pos])) seen++;
    pos++;
  }
  target.setSelectionRange(pos, pos);
}

export function useCustomerContacts(idCustomer: number, readonly: Ref<boolean>) {
  const { success, error: notifyError } = useNotification();
  const customerContactsApi = createResourceApi(`/customers/${idCustomer}/contacts`);

  const contactsLoading = ref(true);
  const customerContacts = ref<CustomerContactRecord[]>([]);

  const contactFormOpen = ref(false);
  const contactFormMode = ref<"create" | "edit">("create");
  const contactFormSaving = ref(false);
  const contactFormError = ref<string | null>(null);
  const contactFormErrors = ref<Record<string, string[]>>({});
  const editingContactRecord = ref<CustomerContactRecord | null>(null);
  const contactForm = reactive<ContactFormState>({
    id: null,
    full_name: "",
    position: "",
    phone: "",
    mobile: "",
    email: "",
  });

  const deleteContactDialogOpen = ref(false);
  const deleteContactTarget = ref<CustomerContactRecord | null>(null);
  const deleteContactLoading = ref(false);

  async function fetchCustomerContacts(): Promise<void> {
    contactsLoading.value = true;
    try {
      const { data } = await customerContactsApi.getAll();
      customerContacts.value = Array.isArray(data) ? data : [];
    } catch (e: any) {
      notifyError("Gagal", e.response?.data?.message ?? "Gagal memuat kontak customer.");
    } finally {
      contactsLoading.value = false;
    }
  }

  function onContactPhoneInput(event: Event): void {
    applyFormattedInput(event, formatOfficePhone, (value) => {
      contactForm.phone = value;
    });
  }

  function onContactMobileInput(event: Event): void {
    applyFormattedInput(event, groupMobileDigits, (value) => {
      contactForm.mobile = value;
    });
  }

  function resetContactForm(): void {
    contactFormError.value = null;
    contactFormErrors.value = {};
    Object.assign(contactForm, { id: null, full_name: "", position: "", phone: "", mobile: "", email: "" });
  }

  function openCreateContact(): void {
    if (readonly.value) return;
    contactFormMode.value = "create";
    editingContactRecord.value = null;
    resetContactForm();
    contactFormOpen.value = true;
  }

  function openEditContact(contact: CustomerContactRecord): void {
    if (readonly.value) return;
    contactFormMode.value = "edit";
    editingContactRecord.value = contact;
    resetContactForm();
    Object.assign(contactForm, {
      id: contact.id,
      full_name: contact.full_name,
      position: contact.position ?? "",
      phone: formatOfficePhone(contact.phone),
      mobile: groupMobileDigits(contact.mobile),
      email: contact.email ?? "",
    });
    contactFormOpen.value = true;
  }

  function closeContactForm(): void {
    contactFormOpen.value = false;
  }

  async function submitContactForm(): Promise<void> {
    if (readonly.value) return;

    contactFormError.value = null;
    contactFormErrors.value = {};

    if (!contactForm.full_name.trim()) {
      contactFormError.value = "Nama wajib diisi.";
      return;
    }

    if (!contactForm.phone.trim() && !contactForm.mobile.trim() && !contactForm.email.trim()) {
      contactFormError.value = "Minimal salah satu dari Telepon, Ponsel, atau Email wajib diisi.";
      return;
    }

    const payload = {
      full_name: contactForm.full_name.trim(),
      position: contactForm.position.trim() || null,
      phone: stripPhoneDigits(contactForm.phone) || null,
      mobile: stripPhoneDigits(contactForm.mobile) || null,
      email: contactForm.email.trim() || null,
    };

    contactFormSaving.value = true;
    try {
      if (contactFormMode.value === "edit" && contactForm.id) {
        const { data } = await customerContactsApi.update(contactForm.id, payload);
        const index = customerContacts.value.findIndex((c) => c.id === data.id);
        if (index !== -1) customerContacts.value[index] = data;
        success("Berhasil", "Kontak berhasil diperbarui.");
      } else {
        const { data } = await customerContactsApi.store(payload);
        customerContacts.value.push(data);
        success("Berhasil", "Kontak berhasil ditambahkan.");
      }
      contactFormOpen.value = false;
    } catch (e: any) {
      if (e.response?.status === 422) {
        contactFormErrors.value = e.response?.data?.errors || {};
        contactFormError.value =
          (Object.values(contactFormErrors.value)[0]?.[0] as string) || "Periksa kembali input Anda.";
      } else {
        contactFormError.value = e.response?.data?.message ?? "Gagal menyimpan kontak.";
      }
    } finally {
      contactFormSaving.value = false;
    }
  }

  function confirmDeleteContact(contact: CustomerContactRecord): void {
    if (readonly.value) return;
    deleteContactTarget.value = contact;
    deleteContactDialogOpen.value = true;
  }

  async function performDeleteContact(): Promise<void> {
    const target = deleteContactTarget.value;
    if (readonly.value || !target) return;

    deleteContactLoading.value = true;
    try {
      await customerContactsApi.destroy(target.id);
      customerContacts.value = customerContacts.value.filter((c) => c.id !== target.id);
      success("Berhasil", "Kontak berhasil dihapus.");
      deleteContactDialogOpen.value = false;
      deleteContactTarget.value = null;
      contactFormOpen.value = false;
    } catch (e: any) {
      notifyError("Gagal", e.response?.data?.message ?? "Gagal menghapus kontak.");
    } finally {
      deleteContactLoading.value = false;
    }
  }

  return {
    contactsLoading,
    customerContacts,
    contactFormOpen,
    contactFormMode,
    contactFormSaving,
    contactFormError,
    editingContactRecord,
    contactForm,
    deleteContactDialogOpen,
    deleteContactTarget,
    deleteContactLoading,
    fetchCustomerContacts,
    onContactPhoneInput,
    onContactMobileInput,
    openCreateContact,
    openEditContact,
    closeContactForm,
    submitContactForm,
    confirmDeleteContact,
    performDeleteContact,
  };
}
