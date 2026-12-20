<template>
  <div v-if="loading" class="flex justify-center items-center gap-3 min-h-[220px] text-ink-tertiary">
    <Lucide icon="Loader2" class="w-6 h-6 animate-spin" />
    <span class="text-body">Memuat Review Sales...</span>
  </div>

  <div v-else class="space-y-4">
    <Alert v-if="props.isUnderReview" variant="soft-warning"> Tab ini terkunci, verifikasi sedang berjalan. </Alert>

    <div
      v-if="loadFailed"
      class="bg-danger-subtle px-4 py-3 border border-danger-border rounded-lg text-body !text-danger-text"
    >
      Gagal memuat Review Sales.
    </div>

    <template v-else-if="locked">
      <div class="grid grid-cols-1 items-stretch gap-4 lg:grid-cols-3">
        <CardSection class="lg:col-span-2" title="Catatan">
          <p v-if="notes?.trim()" class="text-body whitespace-pre-line break-words">{{ notes }}</p>
          <p v-else class="text-body text-ink-tertiary">Belum ada catatan</p>
        </CardSection>

        <CardSection title="Lampiran">
          <template #meta>
            <span class="text-caption">{{ attachmentCountLabel }}</span>
          </template>

          <ul class="space-y-2">
            <li
              v-for="file in existingAttachmentFiles"
              :key="file.id"
              class="flex items-center gap-3 bg-subtle px-3 py-2 border border-line rounded-lg"
            >
              <Lucide icon="FileText" class="w-5 h-5 text-ink-tertiary shrink-0" />
              <a
                :href="file.url"
                target="_blank"
                class="block flex-1 min-w-0 text-body !text-primary-text underline truncate"
              >
                {{ file.name }}
              </a>
            </li>
            <li v-if="!existingAttachmentFiles.length" class="text-body text-ink-tertiary">Belum ada lampiran</li>
          </ul>
        </CardSection>
      </div>

      <CardSection title="Review Sales">
        <template #meta>
          <span class="text-caption">{{ listDescription }}</span>
        </template>

        <ol class="lg:columns-2 lg:gap-x-7">
          <li
            v-for="item in reviewAnswers"
            :key="item.question_code"
            class="flex gap-3 py-3 border-line border-b break-inside-avoid"
          >
            <span class="w-6 text-caption text-right shrink-0">{{ item.order }}</span>
            <div class="flex-1 min-w-0">
              <p class="text-caption break-words">{{ item.question }}</p>
              <p class="text-body-strong whitespace-pre-line break-words">{{ item.answer || "-" }}</p>
            </div>
          </li>
        </ol>
      </CardSection>
    </template>

    <template v-else>
      <div class="grid grid-cols-1 items-stretch gap-4 lg:grid-cols-3">
        <CardSection class="lg:col-span-2" title="Catatan">
          <FormTextarea
            v-model="notes"
            rows="4"
            :auto-resize="true"
            :disabled="saving"
            aria-label="Catatan"
            placeholder="Narasi hubungan customer, riwayat bisnis, dsb."
          />
        </CardSection>

        <CardSection title="Lampiran">
          <template #meta>
            <span class="text-caption">{{ attachmentCountLabel }}</span>
          </template>

          <FileUploadField
            :model-value="pendingFiles"
            multiple
            :existing-files="existingAttachmentFiles"
            accept=".jpg,.jpeg,.png,.pdf,.zip,.rar"
            :max-size-mb="10"
            choose-text="Pilih lampiran"
            empty-text="Belum ada lampiran diunggah"
            @update:model-value="handleFilesSelected"
            @remove-existing="handleRemoveExisting"
            @error="(msg: string) => notifyError('Gagal', msg)"
          />
        </CardSection>
      </div>

      <CardSection title="Review Sales">
        <template #meta>
          <span class="text-caption">{{ listDescription }}</span>
        </template>

        <ol class="lg:columns-2 lg:gap-x-6">
          <li v-for="item in reviewAnswers" :key="item.question_code" class="flex gap-3 pb-3 break-inside-avoid">
            <span class="w-6 pt-0.5 text-caption text-right shrink-0">{{ item.order }}</span>
            <div class="flex-1 min-w-0 space-y-1">
              <label
                :for="`sales-review-${item.question_code}`"
                class="block text-caption !text-ink-secondary break-words"
              >
                {{ item.question }}
              </label>
              <FormTextarea
                v-if="item.field_type === 'shorttext'"
                :id="`sales-review-${item.question_code}`"
                v-model="item.answer"
                rows="1"
                :auto-resize="true"
                :disabled="saving"
                @keydown.enter="blockEnter"
              />
              <FormTextarea
                v-else
                :id="`sales-review-${item.question_code}`"
                v-model="item.answer"
                rows="2"
                :auto-resize="true"
                :disabled="saving"
              />
            </div>
          </li>
        </ol>
      </CardSection>

      <div
        class="sticky bottom-0 z-10 flex items-center justify-between gap-3 rounded-lg border border-line bg-surface px-4 py-3 shadow-md"
      >
        <div class="flex flex-wrap items-center gap-x-2">
          <span v-if="reviewedAt" class="text-caption">Terakhir disimpan {{ formatReviewedAt(reviewedAt) }}</span>
          <span v-if="dirty" class="text-caption !text-warning-text">
            {{ reviewedAt ? "· " : "" }}ada perubahan belum disimpan
          </span>
        </div>
        <Button
          variant="primary"
          class="inline-flex items-center gap-2 max-md:min-h-11"
          :disabled="!dirty || saving"
          @click="saveReview"
        >
          <Lucide v-if="saving" icon="Loader2" class="w-4 h-4 animate-spin" />
          Simpan Review
        </Button>
      </div>
    </template>
  </div>
</template>

<script setup lang="ts">
import { computed, onMounted, ref } from "vue";
import axios from "axios";

import Alert from "@/components/Base/Alert";
import Button from "@/components/Base/Button";
import { FormTextarea } from "@/components/Base/Form";
import Lucide from "@/components/Base/Lucide";
import FileUploadField from "@/components/SystemDesign/Form/FileUploadField.vue";
import { useNotification } from "@/components/SystemDesign/Notification/useNotification";
import CardSection from "@/components/SystemDesign/Page/CardSection.vue";

interface ReviewAnswer {
  question_code: string;
  question: string;
  answer: string | null;
  order: number;
  field_type: "shorttext" | "longtext";
}

interface ReviewAttachment {
  path: string;
  url: string;
  original_name: string;
}

const props = withDefaults(defineProps<{ idCustomer: number; isUnderReview: boolean; readonly?: boolean }>(), {
  readonly: false,
});

const emit = defineEmits<{ (e: "saved"): void }>();

const { success, error: notifyError } = useNotification();

const reviewAnswers = ref<ReviewAnswer[]>([]);
const attachments = ref<ReviewAttachment[]>([]);
const notes = ref<string | null>(null);
const reviewedAt = ref<string | null>(null);
const loading = ref(true);
const loadFailed = ref<boolean>(false);
const saving = ref(false);
const pendingFiles = ref<File | File[] | null>(null);
const snapshot = ref<string>("");

const locked = computed<boolean>(() => props.isUnderReview || props.readonly);

const existingAttachmentFiles = computed(() =>
  attachments.value.map((a, index) => ({ id: index, name: a.original_name, url: a.url })),
);

const dirty = computed<boolean>(() => !locked.value && serializeEditable() !== snapshot.value);

const attachmentCountLabel = computed<string>(() => `${attachments.value.length} file`);

const listDescription = computed<string>(() => {
  const base = locked.value ? "14 pertanyaan review KYC" : "Jawaban Marketing untuk 14 pertanyaan review KYC";
  return reviewedAt.value ? `${base} · terakhir disimpan ${formatReviewedAt(reviewedAt.value)}` : base;
});

onMounted(fetchReview);

function formatReviewedAt(value: string | null) {
  if (!value) return null;
  try {
    return new Date(value).toLocaleString("id-ID", {
      day: "2-digit",
      month: "short",
      year: "numeric",
      hour: "2-digit",
      minute: "2-digit",
    });
  } catch {
    return value;
  }
}

function blockEnter(event: KeyboardEvent): void {
  if (!event.isComposing) event.preventDefault();
}

function serializeEditable(): string {
  return JSON.stringify({
    answers: reviewAnswers.value.map(({ question_code, answer }) => ({ question_code, answer: answer ?? "" })),
    notes: notes.value ?? "",
  });
}

function takeSnapshot(): void {
  snapshot.value = serializeEditable();
}

async function fetchReview() {
  loading.value = true;
  loadFailed.value = false;
  try {
    const { data } = await axios.get(`/api/customers/${props.idCustomer}/review`);
    reviewAnswers.value = data?.review_answers ?? [];
    attachments.value = data?.review_attachments ?? [];
    notes.value = data?.notes ?? null;
    reviewedAt.value = data?.reviewed_at ?? null;
    takeSnapshot();
  } catch (e: any) {
    loadFailed.value = true;
    notifyError("Gagal", e.response?.data?.message ?? "Gagal memuat Review Sales.");
  } finally {
    loading.value = false;
  }
}

async function saveReview() {
  if (locked.value) return;

  saving.value = true;
  try {
    const payload = {
      review_answers: reviewAnswers.value.map(({ question_code, answer }) => ({ question_code, answer })),
      notes: notes.value,
    };
    const { data } = await axios.post(`/api/customers/${props.idCustomer}/review`, payload);
    reviewAnswers.value = data?.review_answers ?? reviewAnswers.value;
    notes.value = data?.notes ?? notes.value;
    reviewedAt.value = data?.reviewed_at ?? reviewedAt.value;
    takeSnapshot();
    success("Berhasil", "Review Sales tersimpan.");
    emit("saved");
  } catch (e: any) {
    if (e.response?.status === 409) {
      notifyError("Gagal", "Tab ini terkunci — KYC sudah diajukan.");
    } else {
      notifyError("Gagal", e.response?.data?.message ?? "Gagal menyimpan Review Sales.");
    }
  } finally {
    saving.value = false;
  }
}

async function uploadAttachment(file: File) {
  if (locked.value) return;

  const formData = new FormData();
  formData.append("file", file);

  try {
    const { data } = await axios.post(`/api/customers/${props.idCustomer}/review-attachment`, formData);
    attachments.value.push({ path: data.path, url: data.url, original_name: data.original_name });
  } catch (e: any) {
    if (e.response?.status === 409) {
      notifyError("Gagal", "Tab ini terkunci — KYC sudah diajukan.");
    } else {
      notifyError("Gagal", e.response?.data?.message ?? "Gagal mengunggah lampiran.");
    }
  }
}

async function deleteAttachment(index: number) {
  if (locked.value) return;

  try {
    await axios.delete(`/api/customers/${props.idCustomer}/review-attachment/${index}`);
    attachments.value.splice(index, 1);
  } catch (e: any) {
    notifyError("Gagal", e.response?.data?.message ?? "Gagal menghapus lampiran.");
  }
}

async function handleFilesSelected(value: File | File[] | null) {
  const files = Array.isArray(value) ? value : value ? [value] : [];
  for (const file of files) {
    await uploadAttachment(file);
  }
  pendingFiles.value = null;
}

function handleRemoveExisting(file: { id?: string | number; name: string; url?: string }) {
  if (file.id === undefined || file.id === null) return;
  deleteAttachment(Number(file.id));
}
</script>
