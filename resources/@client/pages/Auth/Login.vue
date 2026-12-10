<template>
  <div :class="[
    'relative min-h-screen overflow-hidden bg-white dark:bg-darkmode-800 lg:dark:bg-darkmode-600',
    'before:hidden before:lg:block before:content-[\'\'] before:w-[57%] before:-mt-[28%] before:-mb-[16%] before:-ml-[13%] before:absolute before:inset-y-0 before:left-0 before:transform before:rotate-[-4.5deg] before:bg-primary/20 before:rounded-[100%] before:z-20 before:dark:bg-darkmode-400',
    'after:hidden after:lg:block after:content-[\'\'] after:w-[57%] after:-mt-[20%] after:-mb-[13%] after:-ml-[13%] after:absolute after:inset-y-0 after:left-0 before:transform after:rotate-[-4.5deg] after:bg-primary after:rounded-[100%] after:z-20 after:dark:bg-darkmode-700',
  ]">
    <ThemeSwitcher />

    <div class="absolute inset-0 bg-center bg-cover bg-no-repeat"
      :style="{ backgroundImage: `url(${bgLogin})` }"></div>

    <div class="absolute inset-0 bg-white/80 dark:bg-darkmode-800/90 lg:dark:bg-white/80"></div>

    <div class="relative z-30 flex min-h-screen flex-col lg:grid lg:grid-cols-2">
      <header
        class="relative flex h-[290px] shrink-0 flex-col items-center justify-center overflow-hidden px-6 pb-8 text-center md:h-[480px] md:pb-12 lg:hidden">
        <div aria-hidden="true"
          class="absolute bottom-0 left-1/2 h-[200%] w-[210%] -translate-x-1/2 -rotate-2 rounded-[50%] bg-primary/20 dark:bg-darkmode-400">
        </div>
        <div aria-hidden="true"
          class="absolute bottom-3 left-1/2 h-[200%] w-[210%] -translate-x-1/2 rounded-[50%] bg-primary dark:bg-darkmode-700 md:bottom-5">
        </div>

        <img class="relative w-64 -intro-y md:w-[400px]" :src="logoUrll" alt="CRS Logo" />

        <p class="relative -mt-10 text-sm text-white/80 -intro-y md:-mt-16 md:text-base dark:text-slate-300">
          Integrated Operational System<span class="hidden md:inline"> for Crushed Stone</span>
        </p>
      </header>

      <div class="relative hidden min-h-screen flex-col px-16 lg:flex">
        <a href="#" class="flex items-center pt-10 -intro-x">
          <img class="w-28" :src="logoUrl" alt="Logo" />
        </a>

        <div class="my-auto">
          <img class="w-[60%] max-w-md -mt-16 -intro-x" :src="logoUrll" alt="CRS Logo" />

          <div class="mt-5 max-w-xs text-lg leading-relaxed text-white/80 -intro-x xl:max-w-none dark:text-slate-300">
            Integrated Operational System
            for Crushed Stone
          </div>

          <div class="mt-10 text-sm text-white/60 -intro-x">
            Secure access for authorized users only.
          </div>
        </div>
      </div>

      <div
        class="relative -mt-6 flex flex-col items-center px-7 pb-10 md:-mt-7 lg:mt-0 lg:min-h-screen lg:justify-center lg:px-16 lg:py-10">
        <div
          class="relative z-10 w-full max-w-[500px] rounded-3xl bg-white px-6 py-7 shadow-xl dark:bg-darkmode-600 md:px-8 md:py-9 lg:max-w-[460px] lg:rounded-2xl lg:bg-white/70 lg:py-10 lg:backdrop-blur-md lg:dark:bg-darkmode-600/80">
          <h2 class="text-2xl font-bold intro-x lg:text-3xl">
            Sign In
          </h2>

          <p v-if="errorMsg" class="mt-3 text-red-500">
            {{ errorMsg }}
          </p>

          <form @submit.prevent="onSubmit" class="mt-5 intro-x md:mt-6 lg:mt-8">
            <FormInput v-model="email" type="text" name="email" autocomplete="username" placeholder="Email"
              class="block min-w-full rounded-xl px-4 py-3 lg:rounded-md" @blur="v$.email.$touch()" />
            <small v-if="v$.email.$error" class="text-caption !text-rose-600">
              {{ v$.email.$errors[0].$message }}
            </small>

            <div class="relative mt-4">
              <FormInput v-model="password" :type="showPassword ? 'text' : 'password'" name="password"
                autocomplete="current-password" placeholder="Password"
                class="block min-w-full rounded-xl px-4 py-3 pr-12 lg:rounded-md"
                @blur="v$.password.$touch()" />

              <button type="button" @click="showPassword = !showPassword"
                class="absolute inset-y-0 right-0 flex items-center px-3 text-slate-500 hover:text-slate-700">
                <Lucide :icon="showPassword ? 'EyeOff' : 'Eye'" class="w-5 h-5" />
              </button>
            </div>
            <small v-if="v$.password.$error" class="text-caption !text-rose-600">
              {{ v$.password.$errors[0].$message }}
            </small>

            <div class="mt-4 flex text-xs text-slate-600 dark:text-darkmode-300 sm:text-sm">
              <div class="mr-auto flex items-center">
                <FormCheck.Input v-model="remember" id="remember-me" type="checkbox" class="mr-2 border" />
                <label for="remember-me" class="cursor-pointer select-none">
                  Remember me
                </label>
              </div>
            </div>

            <div class="mt-5 lg:mt-8">
              <Button type="submit" variant="primary" :disabled="isLoading"
                class="w-full rounded-xl px-4 py-3 lg:w-32 lg:rounded-md">
                <span v-if="isLoading" class="inline-flex items-center justify-center gap-2">
                  <Lucide icon="Loader2" class="h-4 w-4 animate-spin" />
                  Masuk…
                </span>
                <span v-else>Login</span>
              </Button>
            </div>
          </form>

          <div
            class="mt-6 text-center text-xs text-slate-500 dark:text-darkmode-300 md:hidden lg:mt-16 lg:block lg:text-left lg:text-sm lg:text-slate-600 lg:dark:text-darkmode-500">
            © 2025 Tri Daya Selaras
            <span class="lg:hidden"> · v1.0</span>
            <span class="hidden text-primary dark:text-slate-200 lg:inline"> | Version 1.0</span>
          </div>
        </div>

        <p class="mt-10 hidden text-center text-sm text-slate-500 md:block lg:hidden">
          Secure access for authorized users only.
        </p>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, onMounted } from 'vue'
import { useRouter, useRoute } from 'vue-router'
import { useVuelidate } from '@vuelidate/core'
import { required, email as emailRule } from '@vuelidate/validators'
import axios from 'axios'
import { FormInput, FormCheck } from '@/components/Base/Form'
import Button from '@/components/Base/Button'
import Lucide from '@/components/Base/Lucide'
import ThemeSwitcher from '@/components/ThemeSwitcher'
import { useNotification } from '@/components/SystemDesign/Notification/useNotification'
import { useAuthStore } from '@/stores/auth'
import { useLoginTransitionStore } from '@/stores/loginTransition'
import logoUrl from '@/assets/images/tds-crs-new.png'
import logoUrll from '@/assets/images/putih-tulisan-atas.png'
import bgLogin from '@/assets/images/bg-quary.png'

const email = ref('')
const password = ref('')
const remember = ref(false)
const errorMsg = ref('')
const showPassword = ref(false)
const isLoading = ref(false)

const router = useRouter()
const route = useRoute()
const auth = useAuthStore()
const loginTransition = useLoginTransitionStore()
const notification = useNotification()

const rules = {
  email: { required, email: emailRule },
  password: { required },
}
const v$ = useVuelidate(rules, { email, password })

onMounted(() => {
  if (route.name === 'login' && route.query.logged_out === '1') {
    notification.success('You have been logged out')
    router.replace({ name: 'login', query: {} })
  }

  const savedEmail = localStorage.getItem('remember_email')
  if (savedEmail) {
    email.value = savedEmail
    remember.value = true
  }
})

async function onSubmit() {
  errorMsg.value = ''

  const valid = await v$.value.$validate()
  if (!valid) return

  isLoading.value = true

  try {
    const { data } = await axios.post('/api/login', {
      email: email.value,
      password: password.value,
      remember: remember.value,
    })

    if (data.two_factor_required) {
      isLoading.value = false
      return router.push({
        name: 'two-factor',
        query: { user_id: String(data.user_id) }
      })
    }

    if (remember.value) {
      localStorage.setItem('remember_email', email.value)
    } else {
      localStorage.removeItem('remember_email')
    }

    auth.setToken(data.access_token)

    await loginTransition.run()
  } catch (e: any) {
    errorMsg.value = e.response?.data?.message || 'Login gagal, silakan cek email dan password Anda.'
  } finally {
    isLoading.value = false
  }
}
</script>
