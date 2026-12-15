<template>
  <CardSection title="Matrix Permission" flush class="my-4">
    <template #meta>
      <span class="text-caption">Setiap baris permission, setiap kolom role.</span>
    </template>

    <div v-if="isLoading" class="flex items-center justify-center py-24 text-ink-tertiary">
      <Lucide icon="Loader" class="mr-2 h-5 w-5 animate-spin" />
      Memuat permission matrix...
    </div>

    <template v-else>
      <div class="overflow-hidden border border-line bg-surface shadow-sm">
        <div class="relative overflow-x-auto">
          <table class="w-full min-w-max border-collapse">
            <thead class="bg-subtle">
              <tr>
                <th class="sticky left-0 z-sticky w-44 border border-line bg-subtle px-3 py-3 text-left align-bottom md:w-52">
                  <FormInput v-model="searchQuery" placeholder="Cari permission yang tersedia..." class="!py-1.5 text-xs">
                    <template #icon><Lucide icon="Search" class="h-3.5 w-3.5" /></template>
                  </FormInput>
                </th>
                <th v-for="role in roles" :key="role.id"
                  class="w-10 border border-line px-1 py-3 text-center align-bottom text-caption font-semibold uppercase tracking-wider text-ink-tertiary">
                  <span class="mx-auto block w-fit [writing-mode:vertical-rl] rotate-180 whitespace-nowrap leading-tight"
                    :title="role.name">{{ role.name }}</span>
                </th>
              </tr>
            </thead>

            <tbody>
              <template v-for="group in filteredPermissionGroups" :key="group.module">
                <tr class="bg-muted">
                  <td class="sticky left-0 z-sticky border border-line bg-muted px-3 py-2">
                    <span class="text-overline">
                      {{ group.module }}
                    </span>
                  </td>
                  <td class="border border-line" :colspan="roles.length"></td>
                </tr>

                <tr v-for="perm in group.permissions" :key="perm.id" class="group transition">
                  <td class="sticky left-0 z-sticky border border-line bg-surface px-3 py-3 group-hover:bg-subtle">
                    <div class="break-words text-body-strong">{{ perm.name }}</div>
                  </td>
                  <td v-for="role in roles" :key="role.id" class="border border-line px-3 py-3 text-center group-hover:bg-subtle">
                    <input type="checkbox" class="h-4 w-4 cursor-pointer rounded border-line-input"
                      :checked="matrix[perm.id]?.[role.id] ?? false"
                      @change="toggle(perm.id, role.id, ($event.target as HTMLInputElement).checked)" />
                  </td>
                </tr>
              </template>
            </tbody>
          </table>
        </div>
      </div>
    </template>
  </CardSection>

  <div v-if="!isLoading"
    class="sticky bottom-0 z-sticky mt-4 flex flex-col gap-3 rounded-lg border border-line bg-surface px-4 py-3 shadow-md sm:flex-row sm:items-center sm:justify-between">
    <span class="min-w-0 text-body">
      <template v-if="isDirty">
        <span class="font-semibold text-warning-text">{{ changedRoleCount }} role</span>
        memiliki perubahan yang belum disimpan.
      </template>
      <template v-else>
        Tidak ada perubahan.
      </template>
    </span>

    <div class="flex flex-wrap items-center gap-2">
      <Button variant="outline-secondary" :disabled="isSaving" class="inline-flex items-center gap-2"
        @click="requestRefresh">
        <Lucide icon="RefreshCw" class="h-4 w-4" />
        Muat ulang
      </Button>

      <Button variant="primary" :disabled="!isDirty || isSaving" class="inline-flex items-center gap-2"
        @click="saveChanges">
        <Lucide v-if="isSaving" icon="Loader" class="h-4 w-4 animate-spin" />
        Save Changes
      </Button>
    </div>
  </div>

  <ConfirmDialog :open="confirmRefreshOpen" title="Buang perubahan?"
    description="Ada perubahan yang belum disimpan. Memuat ulang akan membuang perubahan tersebut." confirm-text="Buang dan muat ulang"
    variant="warning" @close="confirmRefreshOpen = false" @confirm="confirmRefresh" />
</template>

<script setup lang="ts">
import { ref, computed, onMounted } from 'vue'
import axios from 'axios'
import ConfirmDialog from '@/components/SystemDesign/Dialog/ConfirmDialog.vue'
import CardSection from '@/components/SystemDesign/Page/CardSection.vue'
import Button from '@/components/Base/Button'
import { FormInput } from '@/components/Base/Form'
import Lucide from '@/components/Base/Lucide'
import { createResourceApi } from '@/utils/resourceApi.js'
import { useNotification } from '@/components/SystemDesign/Notification/useNotification'

const roleApi = createResourceApi('/roles')

interface Permission {
  id: number
  name: string
  module: string
  description: string
}

interface PermissionGroup {
  module: string
  permissions: Permission[]
}

interface RoleItem {
  id: number
  name: string
  is_active: boolean
}

const { success, error } = useNotification()

const isLoading = ref(true)
const isSaving = ref(false)
const confirmRefreshOpen = ref(false)

const permissionGroups = ref<PermissionGroup[]>([])
const roles = ref<RoleItem[]>([])
const searchQuery = ref('')

const matrix = ref<Record<number, Record<number, boolean>>>({})
const originalMatrix = ref<Record<number, Record<number, boolean>>>({})

const filteredPermissionGroups = computed((): PermissionGroup[] => {
  const query = searchQuery.value.trim().toLowerCase()
  if (!query) return permissionGroups.value

  return permissionGroups.value
    .map(group => ({
      ...group,
      permissions: group.permissions.filter(p => p.name.toLowerCase().includes(query)),
    }))
    .filter(group => group.permissions.length > 0)
})

const allPermIds = computed(() =>
  permissionGroups.value.flatMap(g => g.permissions.map(p => p.id))
)

const isDirty = computed(() =>
  JSON.stringify(matrix.value) !== JSON.stringify(originalMatrix.value)
)

const changedRoleCount = computed(() =>
  roles.value.filter(role => {
    const roleId = role.id
    return allPermIds.value.some(
      permId =>
        (matrix.value[permId]?.[roleId] ?? false) !==
        (originalMatrix.value[permId]?.[roleId] ?? false),
    )
  }).length
)

function toggle(permId: number, roleId: number, checked: boolean) {
  if (!matrix.value[permId]) matrix.value[permId] = {}
  matrix.value[permId][roleId] = checked
}

function getPermissionIdsForRole(
  roleId: number,
  src: Record<number, Record<number, boolean>>,
): number[] {
  return allPermIds.value.filter(permId => src[permId]?.[roleId] === true)
}

function snapshotMatrix(): Record<number, Record<number, boolean>> {
  return JSON.parse(JSON.stringify(matrix.value))
}

async function loadData() {
  isLoading.value = true
  try {
    const [permRes, roleRes] = await Promise.all([
      axios.get('/api/permissions'),
      roleApi.getAll({ as_list: true }),
    ])

    permissionGroups.value = permRes.data.data as PermissionGroup[]
    roles.value = (roleRes.data as RoleItem[]).filter(r => r.id !== 1)

    permissionGroups.value.forEach(group => {
      group.permissions.forEach(perm => {
        matrix.value[perm.id] = {}
        roles.value.forEach(role => {
          matrix.value[perm.id][role.id] = false
        })
      })
    })

    await Promise.all(
      roles.value.map(async role => {
        const { data } = await axios.get(`/api/roles/${role.id}/permissions`)
          ; (data.data as number[]).forEach(permId => {
            if (matrix.value[permId]) {
              matrix.value[permId][role.id] = true
            }
          })
      }),
    )

    originalMatrix.value = snapshotMatrix()
  } catch {
    error('Gagal', 'Gagal memuat permission matrix')
  } finally {
    isLoading.value = false
  }
}

function requestRefresh() {
  if (isDirty.value) {
    confirmRefreshOpen.value = true
    return
  }

  loadData()
}

function confirmRefresh() {
  confirmRefreshOpen.value = false
  loadData()
}

async function saveChanges() {
  if (!isDirty.value || isSaving.value) return

  const changedRoles = roles.value.filter(role => {
    const roleId = role.id
    return allPermIds.value.some(
      permId =>
        (matrix.value[permId]?.[roleId] ?? false) !==
        (originalMatrix.value[permId]?.[roleId] ?? false),
    )
  })

  isSaving.value = true
  try {
    await Promise.all(
      changedRoles.map(role =>
        axios.put(`/api/roles/${role.id}/permissions`, {
          permission_ids: getPermissionIdsForRole(role.id, matrix.value),
        }),
      ),
    )

    originalMatrix.value = snapshotMatrix()
    success('Permissions berhasil disimpan')
  } catch {
    error('Gagal', 'Gagal menyimpan permissions')
  } finally {
    isSaving.value = false
  }
}

onMounted(loadData)
</script>
