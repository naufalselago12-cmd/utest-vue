<script setup lang="ts">
import { ref } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { Eye, EyeOff, Loader2, UserPlus } from 'lucide-vue-next';
import AuthLayout from '@/Layouts/AuthLayout.vue';

const showPassword = ref(false);

const form = useForm({
    'register-nama-lengkap': '',
    'register-jenis-kelamin': '',
    'register-username': '',
    'register-password': '',
    'register-tgl-lahir': '',
    'register-no-telpon': '',
    'register-email': '',
    'register-alamat': '',
});

const submit = () => {
    form.post('/register-act');
};
</script>

<template>
    <Head title="Daftar Akun" />

    <AuthLayout subtitle="Daftarkan diri Anda untuk mengikuti rangkaian tes psikotes online.">
        <div class="mb-6">
            <h2 class="text-2xl font-bold text-slate-900">Pendaftaran Peserta</h2>
            <p class="mt-1 text-sm text-slate-500">Silakan lengkapi data berikut untuk memulai tes.</p>
        </div>

        <form class="space-y-4" @submit.prevent="submit">
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-12">
                <div class="sm:col-span-8">
                    <label for="register-nama-lengkap" class="mb-1.5 block text-sm font-medium text-slate-700">
                        Nama Lengkap
                    </label>
                    <input
                        id="register-nama-lengkap"
                        v-model="form['register-nama-lengkap']"
                        type="text"
                        required
                        autofocus
                        placeholder="Masukkan Nama Lengkap"
                        class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm text-slate-900 outline-none transition focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20"
                    />
                </div>
                <div class="sm:col-span-4">
                    <label for="register-jenis-kelamin" class="mb-1.5 block text-sm font-medium text-slate-700">
                        Jenis Kelamin
                    </label>
                    <select
                        id="register-jenis-kelamin"
                        v-model="form['register-jenis-kelamin']"
                        required
                        class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-900 outline-none transition focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20"
                    >
                        <option value="">Pilih</option>
                        <option value="Laki-Laki">Laki-Laki</option>
                        <option value="Perempuan">Perempuan</option>
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label for="register-username" class="mb-1.5 block text-sm font-medium text-slate-700">
                        Username
                    </label>
                    <input
                        id="register-username"
                        v-model="form['register-username']"
                        type="text"
                        required
                        placeholder="Masukkan Username"
                        class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm text-slate-900 outline-none transition focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20"
                    />
                    <p v-if="form.errors['register-username']" class="mt-1 text-xs text-red-600">
                        {{ form.errors['register-username'] }}
                    </p>
                </div>
                <div>
                    <label for="register-password" class="mb-1.5 block text-sm font-medium text-slate-700">
                        Password
                    </label>
                    <div class="relative">
                        <input
                            id="register-password"
                            v-model="form['register-password']"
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
                    <p v-if="form.errors['register-password']" class="mt-1 text-xs text-red-600">
                        {{ form.errors['register-password'] }}
                    </p>
                </div>
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label for="register-tgl-lahir" class="mb-1.5 block text-sm font-medium text-slate-700">
                        Tanggal Lahir
                    </label>
                    <input
                        id="register-tgl-lahir"
                        v-model="form['register-tgl-lahir']"
                        type="date"
                        required
                        class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm text-slate-900 outline-none transition focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20"
                    />
                </div>
                <div>
                    <label for="register-no-telpon" class="mb-1.5 block text-sm font-medium text-slate-700">
                        No Telepon
                    </label>
                    <input
                        id="register-no-telpon"
                        v-model="form['register-no-telpon']"
                        type="text"
                        required
                        placeholder="08xxxxxxxxx"
                        class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm text-slate-900 outline-none transition focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20"
                    />
                    <p v-if="form.errors['register-no-telpon']" class="mt-1 text-xs text-red-600">
                        {{ form.errors['register-no-telpon'] }}
                    </p>
                </div>
            </div>

            <div>
                <label for="register-email" class="mb-1.5 block text-sm font-medium text-slate-700">
                    Email
                </label>
                <input
                    id="register-email"
                    v-model="form['register-email']"
                    type="email"
                    required
                    placeholder="Masukkan Email"
                    class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm text-slate-900 outline-none transition focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20"
                />
                <p v-if="form.errors['register-email']" class="mt-1 text-xs text-red-600">
                    {{ form.errors['register-email'] }}
                </p>
            </div>

            <div>
                <label for="register-alamat" class="mb-1.5 block text-sm font-medium text-slate-700">
                    Alamat
                </label>
                <textarea
                    id="register-alamat"
                    v-model="form['register-alamat']"
                    rows="2"
                    required
                    placeholder="Masukkan Alamat"
                    class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm text-slate-900 outline-none transition focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20"
                />
            </div>

            <p class="text-xs leading-relaxed text-slate-500">
                Akun berhak dinonaktifkan oleh admin psikotes online, dan nilai tes tidak dapat diganggu gugat.
            </p>

            <button
                type="submit"
                :disabled="form.processing"
                class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-700 disabled:cursor-not-allowed disabled:opacity-60"
            >
                <Loader2 v-if="form.processing" class="h-4 w-4 animate-spin" />
                <UserPlus v-else class="h-4 w-4" />
                <span>{{ form.processing ? 'Mendaftar...' : 'Daftar Sekarang' }}</span>
            </button>
        </form>

        <p class="mt-6 text-center text-sm text-slate-600">
            Sudah punya akun?
            <Link href="/login" class="font-semibold text-indigo-600 hover:text-indigo-700">
                Masuk di sini
            </Link>
        </p>
    </AuthLayout>
</template>
