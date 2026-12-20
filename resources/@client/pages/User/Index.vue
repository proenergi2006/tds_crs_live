<template>
  <div class="page-content-wrapper">
    <div class="flex flex-col gap-4 intro-y">
      <PageHeader
        variant="index"
        title="User Management"
        description="Kelola akun pengguna, role, cabang, status aktif, dan reset password."
      >
        <template #action>
          <Button variant="primary" class="inline-flex items-center gap-2" @click="openCreate">
            <Lucide icon="Plus" class="w-4 h-4" />
            Add New User
          </Button>
        </template>
      </PageHeader>

      <DataTable
        numbered
        v-model:search="searchQuery"
        v-model:per-page="perPage"
        :loading="loading"
        :empty="users.length === 0"
        min-width="960px"
        :colspan="7"
        :show-footer="true"
        :show-toolbar="true"
        :total="totalRecords"
        :current-page="currentPage"
        :total-pages="totalPages"
        search-placeholder="Search name, email, role..."
        loading-text="Loading users..."
        empty-description="No users found."
        @page-change="goToPage"
      >
        <template #head>
          <Table.Th>User</Table.Th>
          <Table.Th class="w-36">No Telepon</Table.Th>
          <Table.Th class="w-32">Cabang</Table.Th>
          <Table.Th class="w-40">Role</Table.Th>
          <Table.Th class="w-32 text-center">Status</Table.Th>
          <Table.Th class="w-36 text-center">Actions</Table.Th>
        </template>

        <template #body>
          <Table.Tr v-for="(user, idx) in users" :key="user.id" class="hover:bg-subtle transition">
            <DataTableNumberCell :index="idx" />

            <Table.Td>
              <div class="flex items-center gap-3">
                <div
                  :data-identity-row-avatar="user.id"
                  class="flex justify-center items-center bg-primary-subtle rounded-full w-10 h-10 font-semibold text-primary-text shrink-0"
                >
                  {{ getInitials(user.name) }}
                </div>
                <div class="min-w-0">
                  <div class="text-body-strong">
                    <span class="line-clamp-2" :title="user.name">{{ user.name }}</span>
                  </div>
                  <div class="text-caption break-words">
                    <span class="line-clamp-2" :title="user.email">{{ user.email }}</span>
                  </div>
                </div>
              </div>
            </Table.Td>

            <Table.Td>{{ user.no_telepon || "-" }}</Table.Td>
            <Table.Td>
              <span class="line-clamp-2" :title="user.cabang?.nama_cabang || '-'">{{
                user.cabang?.nama_cabang || "-"
              }}</span>
            </Table.Td>
            <Table.Td>
              <span class="line-clamp-2" :title="user.primary_role?.name || '-'">{{
                user.primary_role?.name || "-"
              }}</span>
            </Table.Td>

            <Table.Td class="text-center">
              <Badge size="sm" :variant="statusBadgeVariant(user.is_active)">
                {{ user.is_active ? "Active" : "Inactive" }}
              </Badge>
            </Table.Td>

            <Table.Td class="text-center">
              <RowActions
                :primary="{ label: 'Edit', icon: 'Edit', onClick: () => openEdit(user) }"
                :actions="userActions(user)"
              />
            </Table.Td>
          </Table.Tr>
        </template>

        <template #cards>
          <DataCard
            v-for="user in users"
            :key="user.id"
            :title="user.name"
            :subtitle="user.email"
            :fields="userFields(user)"
          >
            <template #status>
              <Badge size="sm" :variant="statusBadgeVariant(user.is_active)">
                {{ user.is_active ? "Active" : "Inactive" }}
              </Badge>
            </template>

            <template #actions>
              <RowActions
                :primary="{ label: 'Edit', icon: 'Edit', onClick: () => openEdit(user) }"
                :actions="userActions(user)"
              />
            </template>
          </DataCard>
        </template>
      </DataTable>
    </div>

    <Dialog v-model:open="createModal">
      <Dialog.Panel class="p-0 w-full max-w-lg overflow-hidden">
        <div class="bg-subtle px-6 py-4 border-line border-b">
          <h3 class="text-section-title">
            {{ isEdit ? "Edit User" : "Add New User" }}
          </h3>
          <p class="mt-1 text-body">Lengkapi data user di bawah ini.</p>
        </div>

        <div class="p-6">
          <p v-if="formError" class="bg-danger-subtle mb-4 px-3 py-2 rounded-lg text-danger-text text-body">
            {{ formError }}
          </p>

          <div class="space-y-4">
            <div>
              <FormInput
                v-model="form.name"
                placeholder="Name"
                :class="getFieldError('name') ? 'border-danger-border' : ''"
              />
              <small v-if="getFieldError('name')" class="text-caption !text-danger-text">{{
                getFieldError("name")
              }}</small>
            </div>

            <div>
              <FormInput
                v-model="form.email"
                placeholder="Email"
                :class="getFieldError('email') ? 'border-danger-border' : ''"
              />
              <small v-if="getFieldError('email')" class="text-caption !text-danger-text">{{
                getFieldError("email")
              }}</small>
            </div>

            <FormInput v-model="form.no_telepon" placeholder="No Telepon" />

            <div v-if="!isEdit">
              <FormInput
                v-model="form.password"
                type="password"
                placeholder="Password"
                :class="getFieldError('password') ? 'border-danger-border' : ''"
              />
              <small v-if="getFieldError('password')" class="text-caption !text-danger-text">{{
                getFieldError("password")
              }}</small>
            </div>

            <div>
              <FormSelect v-model="form.id_cabang" :class="getFieldError('id_cabang') ? 'border-danger-border' : ''">
                <option disabled value="">— Select Cabang —</option>
                <option v-for="c in cabangOptions" :key="c.id_cabang" :value="c.id_cabang">
                  {{ c.nama_cabang }}
                </option>
              </FormSelect>
              <small v-if="getFieldError('id_cabang')" class="text-caption !text-danger-text">{{
                getFieldError("id_cabang")
              }}</small>
            </div>

            <div>
              <label class="block mb-1 text-form-label">Roles</label>
              <Combobox
                :model-value="form.role_ids"
                :options="roleOptions"
                multiple
                placeholder="Pilih satu atau lebih role..."
                :invalid="Boolean(getFieldError('role_ids'))"
                @update:model-value="(val) => (form.role_ids = Array.isArray(val) ? val.map(String) : [])"
              />
              <small v-if="getFieldError('role_ids')" class="text-caption !text-danger-text">{{
                getFieldError("role_ids")
              }}</small>
            </div>

            <div v-if="form.role_ids.length > 1">
              <label class="block mb-1 text-form-label">Role Utama</label>
              <FormSelect v-model="form.primary_role_id">
                <option v-for="r in primaryRoleOptions" :key="r.id" :value="String(r.id)">
                  {{ r.name }}
                </option>
              </FormSelect>
              <small class="block text-caption">Menentukan brand & tab dashboard default untuk user ini.</small>
            </div>

            <label class="flex items-center px-3 py-3 border border-line rounded-lg">
              <FormCheck.Input v-model="form.is_active" type="checkbox" class="mr-3" />
              <span class="text-body">Active User</span>
            </label>
          </div>
        </div>

        <div class="flex justify-end gap-2 bg-surface px-6 py-4 border-line border-t">
          <Button variant="outline-secondary" @click="cancelModal">Cancel</Button>
          <Button variant="primary" :loading="formLoading" @click="isEdit ? submitEdit() : submitCreate()">
            {{ isEdit ? "Save Changes" : "Create User" }}
          </Button>
        </div>
      </Dialog.Panel>
    </Dialog>

    <Dialog v-model:open="resetModal">
      <Dialog.Panel class="p-0 w-full max-w-md overflow-hidden">
        <div class="bg-subtle px-6 py-4 border-line border-b">
          <h3 class="text-section-title">Reset Password</h3>
          <p class="mt-1 text-body">
            Reset password untuk user:
            <span class="text-body-strong">{{ resetForm.name }}</span>
          </p>
        </div>

        <div class="space-y-4 p-6">
          <FormInput v-model="resetForm.password" type="text" placeholder="Masukkan password baru" />

          <div class="flex gap-2">
            <Button variant="outline-secondary" class="w-full" @click="generatePassword"> Generate Password </Button>
          </div>

          <div class="bg-warning-subtle px-3 py-2 rounded-lg text-warning-text text-body">
            Password baru akan langsung menggantikan password lama user.
          </div>
        </div>

        <div class="flex justify-end gap-2 bg-surface px-6 py-4 border-line border-t">
          <Button variant="outline-secondary" @click="resetModal = false">Cancel</Button>
          <Button variant="primary" :loading="resetLoading" @click="submitResetPassword"> Reset Password </Button>
        </div>
      </Dialog.Panel>
    </Dialog>

    <ConfirmDialog
      :open="impersonateModal"
      icon="UserCog"
      icon-class="bg-warning-subtle text-warning-text"
      variant="primary"
      :title="`Masuk sebagai ${impersonateTarget?.name}?`"
      :description="`Anda akan melihat dan bertindak dengan akses ${impersonateTarget?.name}. Sesi ini berlaku 2 jam dan bisa diakhiri kapan saja lewat tombol Kembali ke Admin.`"
      confirm-text="Ya, masuk sebagai"
      :loading="impersonateLoading"
      @close="cancelImpersonate"
      @confirm="submitImpersonate"
    />

    <ConfirmDialog
      :open="activeModal"
      :title="activeTarget?.is_active ? 'Nonaktifkan User' : 'Aktifkan User'"
      :description="
        activeTarget?.is_active
          ? `${activeTarget?.name} tidak akan bisa login dan semua sesinya akan diakhiri.`
          : `${activeTarget?.name} akan bisa login kembali.`
      "
      :confirm-text="activeTarget?.is_active ? 'Ya, nonaktifkan' : 'Ya, aktifkan'"
      :variant="activeTarget?.is_active ? 'danger' : 'success'"
      :loading="activeLoading"
      @close="cancelActive"
      @confirm="submitActive"
    />
  </div>
</template>

<script setup lang="ts">
import { ref, reactive, computed, onMounted, watch } from "vue";
import { useVuelidate } from "@vuelidate/core";
import { helpers, required, email, requiredIf } from "@vuelidate/validators";
import { debounce } from "lodash";
import axios from "axios";

import Button from "@/components/Base/Button";
import Table from "@/components/Base/Table";
import Lucide from "@/components/Base/Lucide";
import { FormInput, FormSelect, FormCheck } from "@/components/Base/Form";
import { Dialog } from "@/components/Base/Headless";
import Badge from "@/components/SystemDesign/Data/Badge.vue";
import DataCard, { type DataCardField } from "@/components/SystemDesign/Data/DataCard.vue";
import DataTable from "@/components/SystemDesign/Data/DataTable.vue";
import DataTableNumberCell from "@/components/SystemDesign/Data/DataTableNumberCell.vue";
import RowActions, { type RowAction } from "@/components/SystemDesign/Data/RowActions.vue";
import ConfirmDialog from "@/components/SystemDesign/Dialog/ConfirmDialog.vue";
import Combobox, { type SelectOption } from "@/components/SystemDesign/Form/Combobox.vue";
import PageHeader from "@/components/SystemDesign/Page/PageHeader.vue";
import { useNotification } from "@/components/SystemDesign/Notification/useNotification";
import { useAuthStore } from "@/stores/auth";
import { useIdentitySwitchStore } from "@/stores/identitySwitch";
import { createResourceApi } from "@/utils/resourceApi.js";
import type { BadgeVariant } from "@/components/SystemDesign/Data/badge";
import type { BranchListOption } from "@/types";

interface Role {
  id: number;
  name: string;
}

interface User {
  id: number;
  name: string;
  email: string;
  no_telepon: string | null;
  is_active: boolean;
  id_cabang: number | null;
  primary_role?: Role;
  roles?: Role[];
  cabang?: Pick<BranchListOption, "id_cabang" | "nama_cabang">;
}

const userApi = createResourceApi("/users");
const roleApi = createResourceApi("/roles");
const cabangApi = createResourceApi("/cabangs");
const { success, error } = useNotification();
const auth = useAuthStore();
const identitySwitch = useIdentitySwitchStore();

const allUsers = ref<User[]>([]);
const rolesList = ref<Role[]>([]);
const roleOptions = computed<SelectOption[]>(() =>
  rolesList.value.map((r) => ({ value: String(r.id), label: r.name })),
);
const cabangList = ref<BranchListOption[]>([]);
const savedCabang = ref<User["cabang"] | null>(null);
const loading = ref(false);

const searchQuery = ref("");
const perPage = ref(10);
const currentPage = ref(1);

const form = reactive({
  id: 0,
  name: "",
  email: "",
  no_telepon: "",
  password: "",
  role_ids: [] as string[],
  primary_role_id: null as string | null,
  id_cabang: null as number | null,
  is_active: true,
});
const isEdit = ref(false);
const formError = ref<string | null>(null);
const formLoading = ref(false);
const createModal = ref(false);

const rules = {
  name: { required: helpers.withMessage("Nama wajib diisi", required) },
  email: {
    required: helpers.withMessage("Email wajib diisi", required),
    email: helpers.withMessage("Format email tidak valid", email),
  },
  password: {
    required: helpers.withMessage(
      "Password wajib diisi",
      requiredIf(() => !isEdit.value),
    ),
  },
  role_ids: { required: helpers.withMessage("Minimal satu role wajib dipilih", (v: string[]) => v.length > 0) },
  id_cabang: { required: helpers.withMessage("Cabang wajib dipilih", required) },
};

const v$ = useVuelidate(rules, form);

const resetModal = ref(false);
const resetLoading = ref(false);
const resetForm = reactive({ id: 0, name: "", password: "" });

const activeModal = ref(false);
const activeLoading = ref(false);
const activeTarget = ref<User | null>(null);

const impersonateModal = ref(false);
const impersonateTarget = ref<User | null>(null);
const impersonateLoading = ref(false);

const filteredUsers = computed(() => {
  const query = searchQuery.value.trim().toLowerCase();

  if (!query) return allUsers.value;

  return allUsers.value.filter((item) => {
    return [item.name, item.email, item.no_telepon, item.primary_role?.name, item.cabang?.nama_cabang].some((value) =>
      String(value || "")
        .toLowerCase()
        .includes(query),
    );
  });
});

const totalRecords = computed(() => filteredUsers.value.length);

const totalPages = computed(() => Math.max(1, Math.ceil(totalRecords.value / perPage.value)));

const users = computed(() => {
  const start = (currentPage.value - 1) * perPage.value;
  return filteredUsers.value.slice(start, start + perPage.value);
});

const canImpersonate = computed((): boolean => auth.can("admin.users.impersonate"));

const primaryRoleOptions = computed(() => rolesList.value.filter((r) => form.role_ids.includes(String(r.id))));

const cabangOptions = computed(() => {
  const options = cabangList.value.map((c) => ({ id_cabang: c.id_cabang, nama_cabang: c.nama_cabang }));
  const saved = savedCabang.value;
  if (saved && !options.some((option) => option.id_cabang === saved.id_cabang)) {
    options.push({ id_cabang: saved.id_cabang, nama_cabang: `${saved.nama_cabang} (nonaktif)` });
  }
  return options;
});

onMounted(() => {
  fetchData();
  fetchRolesList();
  fetchCabangList();
});

watch(searchQuery, debounce(resetToFirstPage, 300));
watch(perPage, resetToFirstPage);

watch(
  () => form.role_ids,
  (roleIds) => {
    if (form.primary_role_id && roleIds.includes(form.primary_role_id)) return;
    form.primary_role_id = roleIds[0] ?? null;
  },
);

async function fetchData() {
  loading.value = true;
  try {
    const { data } = await userApi.getAll({ as_list: true });
    allUsers.value = Array.isArray(data) ? data : [];
  } catch {
    allUsers.value = [];
  } finally {
    loading.value = false;
  }
}

async function fetchRolesList() {
  try {
    const { data } = await roleApi.getAll({ per_page: 1000 });
    rolesList.value = data.data;
  } catch {}
}

async function fetchCabangList() {
  try {
    const { data } = await cabangApi.getAll({ as_list: 1 });
    cabangList.value = Array.isArray(data?.data) ? data.data : [];
  } catch {}
}

function goToPage(page: number) {
  if (page < 1 || page > totalPages.value) return;
  currentPage.value = page;
}

function resetToFirstPage() {
  currentPage.value = 1;
}

function getFieldError(field: keyof typeof rules) {
  return v$.value[field]?.$errors[0]?.$message?.toString() || "";
}

function openCreate() {
  isEdit.value = false;
  savedCabang.value = null;
  formError.value = null;
  Object.assign(form, {
    id: 0,
    name: "",
    email: "",
    no_telepon: "",
    password: "",
    role_ids: [],
    primary_role_id: null,
    id_cabang: null,
    is_active: true,
  });
  v$.value.$reset();
  createModal.value = true;
}

function openEdit(user: User) {
  isEdit.value = true;
  savedCabang.value = user.cabang ?? null;
  formError.value = null;
  Object.assign(form, {
    id: user.id,
    name: user.name,
    email: user.email,
    no_telepon: user.no_telepon || "",
    password: "",
    role_ids: (user.roles ?? []).map((r) => String(r.id)),
    primary_role_id: user.primary_role ? String(user.primary_role.id) : null,
    id_cabang: user.id_cabang,
    is_active: user.is_active,
  });
  v$.value.$reset();
  createModal.value = true;
}

function buildRolePayload() {
  return {
    role_ids: form.role_ids.map(Number),
    primary_role_id: form.primary_role_id ? Number(form.primary_role_id) : null,
  };
}

async function submitCreate() {
  const isValid = await v$.value.$validate();
  if (!isValid) {
    error("Gagal", "Periksa kembali data yang wajib diisi");
    return;
  }

  formLoading.value = true;
  try {
    await userApi.store({ ...form, ...buildRolePayload() });
    await fetchData();
    createModal.value = false;
    success("Berhasil", "User berhasil dibuat");
  } catch (e: any) {
    formError.value = e.response?.data?.message || "Failed to create user";
  } finally {
    formLoading.value = false;
  }
}

async function submitEdit() {
  const isValid = await v$.value.$validate();
  if (!isValid) {
    error("Gagal", "Periksa kembali data yang wajib diisi");
    return;
  }

  formLoading.value = true;
  try {
    await userApi.update(form.id, { ...form, ...buildRolePayload() });
    await fetchData();
    createModal.value = false;
    success("Berhasil", "User berhasil diperbarui");
  } catch (e: any) {
    formError.value = e.response?.data?.message || "Failed to update user";
  } finally {
    formLoading.value = false;
  }
}

function cancelModal() {
  createModal.value = false;
}

function openResetPassword(user: User) {
  resetForm.id = user.id;
  resetForm.name = user.name;
  resetForm.password = "";
  resetModal.value = true;
}

function generatePassword() {
  const chars = "ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnpqrstuvwxyz23456789!@#$";
  let result = "";
  for (let i = 0; i < 10; i++) {
    result += chars.charAt(Math.floor(Math.random() * chars.length));
  }
  resetForm.password = result;
}

async function submitResetPassword() {
  if (!resetForm.password) {
    return error("Gagal", "Password baru wajib diisi");
  }

  resetLoading.value = true;
  try {
    await axios.put(`/api/users/${resetForm.id}/reset-password`, { password: resetForm.password });

    resetModal.value = false;
    success("Password berhasil direset", `Password baru: ${resetForm.password}`);
  } catch (e: any) {
    error("Gagal", e.response?.data?.message || "Failed to reset password");
  } finally {
    resetLoading.value = false;
  }
}

function openActiveConfirm(user: User) {
  activeTarget.value = user;
  activeModal.value = true;
}

function cancelActive() {
  activeModal.value = false;
  activeTarget.value = null;
}

async function submitActive() {
  const target = activeTarget.value;
  if (!target) return;

  const nextActive = !target.is_active;
  activeLoading.value = true;
  try {
    const { data } = await axios.patch(`/api/users/${target.id}/active`, { is_active: nextActive });
    activeModal.value = false;
    activeTarget.value = null;
    success("Berhasil", data.message);
    await fetchData();
  } catch (e: any) {
    error("Gagal", e.response?.data?.message || "Gagal mengubah status user");
  } finally {
    activeLoading.value = false;
  }
}

function isImpersonateBlocked(user: User): boolean {
  return user.primary_role?.id === 1 || !user.is_active || Number(user.id) === Number(auth.user?.id);
}

function statusBadgeVariant(isActive: boolean): BadgeVariant {
  return isActive ? "soft-success" : "soft-danger";
}

function userFields(user: User): DataCardField[] {
  return [
    { label: "No Telepon", value: user.no_telepon || "-" },
    { label: "Cabang", value: user.cabang?.nama_cabang || "-" },
    { label: "Role", value: user.primary_role?.name || "-", wide: true },
  ];
}

function userActions(user: User): RowAction[] {
  const actions: RowAction[] = [
    { key: "reset-password", label: "Reset Password", icon: "KeyRound", onClick: () => openResetPassword(user) },
  ];
  if (canImpersonate.value) {
    actions.push({
      key: "impersonate",
      label: "Impersonate",
      icon: "LogIn",
      disabled: isImpersonateBlocked(user),
      onClick: () => openImpersonateConfirm(user),
    });
  }
  actions.push({
    key: "toggle-active",
    label: user.is_active ? "Nonaktifkan" : "Aktifkan",
    icon: user.is_active ? "UserX" : "UserCheck",
    danger: user.is_active,
    visible: Number(user.id) !== Number(auth.user?.id),
    onClick: () => openActiveConfirm(user),
  });
  return actions;
}

function openImpersonateConfirm(user: User) {
  impersonateTarget.value = user;
  impersonateModal.value = true;
}

function cancelImpersonate() {
  if (impersonateLoading.value) return;

  impersonateModal.value = false;
}

async function submitImpersonate() {
  const target = impersonateTarget.value;
  if (!target) return;

  impersonateLoading.value = true;
  try {
    await identitySwitch.run({
      direction: "enter",
      target: { id: target.id, name: target.name },
      requestToken: async () => {
        const { data } = await axios.post(`/api/users/${target.id}/impersonate`);
        impersonateModal.value = false;
        return data.access_token;
      },
    });
  } catch (e: any) {
    error("Gagal", e.response?.data?.message || "Gagal impersonate user");
  } finally {
    impersonateLoading.value = false;
  }
}

function getInitials(name: string) {
  if (!name) return "U";
  return name
    .split(" ")
    .slice(0, 2)
    .map((part) => part.charAt(0).toUpperCase())
    .join("");
}
</script>
