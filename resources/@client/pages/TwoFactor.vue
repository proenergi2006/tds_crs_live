<template>
  <div
    class="p-3 sm:px-8 relative min-h-screen bg-primary xl:bg-surface"
  >
    <div class="container z-10 sm:px-10 mx-auto flex items-center justify-center min-h-screen">
      <div class="bg-surface p-5 sm:p-8 rounded-lg shadow-md w-full sm:w-3/4 lg:w-1/2">
        <h2 class="text-2xl sm:text-3xl mb-6 text-center break-words">Two-Factor Authentication</h2>
        <div class="flex justify-center gap-2 mb-6">
          <input
            v-for="(_, i) in digits"
            :key="i"
            v-model="digits[i]"
            @input="onDigitInput(i, $event)"
            @keydown="onKeydown(i, $event)"
            ref="inputs"
            type="text"
            inputmode="numeric"
            pattern="\d*"
            maxlength="1"
            class="h-12 w-full min-w-0 max-w-12 flex-1 text-center text-xl border border-line-input bg-surface text-ink rounded focus:outline-none focus:ring"
          />
        </div>
        <Button
          type="button"
          variant="primary"
          class="w-full"
          :loading="loading"
          @click="onVerify"
        >
          Verify
        </Button>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, onMounted, nextTick } from 'vue'
import { useRouter, useRoute } from 'vue-router'
import axios from 'axios'
import Swal from 'sweetalert2'
import Button from '@/components/Base/Button'
const router = useRouter()
const route  = useRoute()
const userId = Number(route.query.user_id || 0)
if (!userId) {
  router.replace({ name: 'login' })
}
const digits = ref<string[]>(Array(6).fill(''))
const inputs = ref<HTMLInputElement[]>([])
const loading = ref(false)
onMounted(() => {
  nextTick(() => inputs.value[0]?.focus())
})

function onDigitInput(i: number, e: Event) {
  const el = e.target as HTMLInputElement
  const v = el.value.replace(/\D/g, '')
  digits.value[i] = v.slice(-1)
  if (v && i < digits.value.length - 1) {
    nextTick(() => inputs.value[i + 1]?.focus())
  }
  if (digits.value.every(d => d !== '')) {
    onVerify()
  }
}
function onKeydown(i: number, e: KeyboardEvent) {
  if (e.key === 'Backspace' && !digits.value[i] && i > 0) {
    nextTick(() => {
      digits.value[i - 1] = ''
      inputs.value[i - 1]?.focus()
    })
  }
}
async function onVerify() {
  const code = digits.value.join('')
  if (code.length !== digits.value.length) {
    return Swal.fire('Error', 'Masukkan semua 6 digit kode', 'error')
  }
  loading.value = true 
  try {
    const { data } = await axios.post('/api/two-factor', {
      user_id: userId,
      code,
    })
    localStorage.setItem('access_token', data.access_token)
    axios.defaults.headers.common['Authorization'] = `Bearer ${data.access_token}`
    router.push({ name: 'dashboard-overview-1' })
    digits.value = Array(6).fill('')
    nextTick(() => inputs.value[0]?.focus())
  } catch (err: any) {
    Swal.fire('Error', err.response?.data?.message || 'Kode 2FA salah', 'error')
      digits.value = Array(6).fill('')
      nextTick(() => inputs.value[0]?.focus())
  }finally {
    loading.value = false  
  }
}
</script>
