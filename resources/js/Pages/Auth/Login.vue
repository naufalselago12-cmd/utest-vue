<script setup lang="ts">
import { ref } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { Eye, EyeOff, Loader2, LogIn } from 'lucide-vue-next';
import AuthLayout from '@/Layouts/AuthLayout.vue';

const showPassword = ref(false);

const form = useForm({
    'login-username': '',
    'login-password': '',
});

const submit = () => {
    form.post('/login-act');
};
</script>

<template>
    <Head title="Login" />

    <AuthLayout subtitle="Masuk ke akun Anda untuk mengakses portal asesmen atau panel admin.">
        <div class="mb-6">
            <h2 class="text-2xl font-bold text-slate-900">Selamat Datang di Utest</h2>
            <p class="mt-1 text-sm text-slate-500">Silakan masuk ke akun Anda dan mulai tes.</p>
        </div>

        <form class="space-y-4" @submit.prevent="submit">
            <div>
                <label for="login-username" class="mb-1.5 block text-sm font-medium text-slate-700">
                    Username
                </label>
                <input
                    id="login-username"
                    v-model="form['login-username']"
                    type="text"
                    required
                    autofocus
                    placeholder="Masukkan Username"
                    class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm text-slate-900 outline-none transition focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20"
                />
            </div>

            <div>
                <label for="login-password" class="mb-1.5 block text-sm font-medium text-slate-700">
                    Password
                </label>
                <div class="relative">
                    <input
                        id="login-password"
                        v-model="form['login-password']"
                        :type="showPassword ? 'text' : 'password'"
                        required
                        placeholder="············"
                        class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 pr-10 text-sm text-slate-900 outline-none transition focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20"
                    />
                    <button
                        type="button"
                        class="absolute inset-y-0 right-0 flex items-center px-3 text-slate-400 hover:text-slate-600"
                        @click="showPassword = !showPassword"
                    >
                        <EyeOff v-if="showPassword" class="h-4 w-4" />
                        <Eye v-else class="h-4 w-4" />
                    </button>
                </div>
            </div>

            <button
                type="submit"
                :disabled="form.processing"
                class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-700 disabled:cursor-not-allowed disabled:opacity-60"
            >
                <Loader2 v-if="form.processing" class="h-4 w-4 animate-spin" />
                <LogIn v-else class="h-4 w-4" />
                <span>{{ form.processing ? 'Memproses...' : 'Masuk' }}</span>
            </button>
        </form>

        <p class="mt-6 text-center text-sm text-slate-600">
            Belum punya akun?
            <Link href="/register" class="font-semibold text-indigo-600 hover:text-indigo-700">
                Daftar di sini
            </Link>
        </p>
    </AuthLayout>
</template>
