<template>
    <div class="relative min-h-screen px-3 py-3 sm:px-8 bg-primary xl:bg-surface">
      <div class="container mx-auto flex min-h-screen items-center justify-center py-3">
        <div class="w-full max-w-md p-5 sm:p-8 bg-surface rounded-lg shadow-md">
          <h2 class="text-2xl font-bold mb-4 text-center">Forgot Password</h2>
          <p v-if="message" class="mb-4 break-words text-success-text">{{ message }}</p>
          <form @submit.prevent="onSubmit" class="space-y-4">
            <div>
              <label for="email" class="block mb-1 font-medium">Email</label>
              <input
                id="email"
                v-model="email"
                type="email"
                required
                class="w-full px-4 py-2 border border-line-input bg-surface text-ink rounded focus:outline-none focus:ring"
                placeholder="you@example.com"
              />
            </div>
            <p v-if="error" class="text-danger-text text-sm break-words">{{ error }}</p>
            <button
              type="submit"
              :disabled="loading"
              class="w-full px-4 py-2 font-medium text-ink-on-solid bg-primary rounded hover:bg-primary-hover disabled:opacity-50"
            >
              {{ loading ? 'Sending...' : 'Send Reset Link' }}
            </button>
          </form>
          <p class="mt-4 text-center text-sm">
            <router-link :to="{ name: 'login' }" class="text-primary-text hover:underline">
              Back to login
            </router-link>
          </p>
        </div>
      </div>
    </div>
  </template>
  
  <script setup lang="ts">
  import { ref } from 'vue'
  import axios from 'axios'
  
  const email = ref('')
  const loading = ref(false)
  const error = ref('')
  const message = ref('')
  
  async function onSubmit() {
    error.value = ''
    message.value = ''
    loading.value = true
    try {
      const res = await axios.post('/api/forgot-password', { email: email.value })
      message.value = res.data.message || 'Reset link sent! Check your inbox.'
    } catch (e: any) {
      error.value = e.response?.data?.errors?.email?.[0] || e.response?.data?.message || 'Failed to send reset link'
    } finally {
      loading.value = false
    }
  }
  </script>
    