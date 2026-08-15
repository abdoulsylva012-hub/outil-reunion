<script setup>
import { Head, Link } from '@inertiajs/vue3';

defineProps({
    canLogin: Boolean,
    canRegister: Boolean,
});
</script>

<template>
    <Head title="Outil Réunion" />

    <main class="min-h-screen bg-gradient-to-br from-sky-50 via-indigo-50 to-rose-50 text-slate-900">
        <div class="absolute inset-x-0 top-0 -z-0 h-[32rem] overflow-hidden">
            <div class="absolute left-1/2 top-[-14rem] h-[34rem] w-[34rem] -translate-x-1/2 rounded-full bg-fuchsia-300/70 blur-3xl"></div>
            <div class="absolute right-0 top-12 h-72 w-72 rounded-full bg-cyan-300/70 blur-3xl"></div>
        </div>

        <div class="relative z-10 mx-auto flex min-h-screen max-w-7xl flex-col px-6 lg:px-8">
            <header class="mt-5 flex items-center justify-between rounded-2xl border border-white/80 bg-white/75 px-4 py-3 shadow-lg shadow-indigo-200/40 backdrop-blur sm:px-6">
                <Link :href="'/'" class="flex items-center gap-3 text-lg font-bold tracking-tight text-slate-900">
                    <span class="flex size-10 items-center justify-center rounded-xl bg-gradient-to-br from-indigo-500 to-fuchsia-500 text-white shadow-lg shadow-indigo-400/40">
                        <svg class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3M4 11h16M6 5h12a2 2 0 0 1 2 2v11a2 2 0 0 1-2-2V7a2 2 0 0 1 2-2Z" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="m9 16 2 2 4-5" />
                        </svg>
                    </span>
                    Outil Réunion
                </Link>

                <nav v-if="canLogin" class="flex items-center gap-3">
                    <Link :href="route('login')" class="rounded-lg px-4 py-2 text-sm font-semibold text-slate-600 transition hover:bg-indigo-50 hover:text-indigo-700">Se connecter</Link>
                    <Link v-if="canRegister" :href="route('register')" class="rounded-lg bg-gradient-to-r from-indigo-600 to-fuchsia-600 px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:from-indigo-500 hover:to-fuchsia-500">Créer un compte</Link>
                </nav>
            </header>

            <section class="grid flex-1 items-center gap-14 py-16 lg:grid-cols-[1.1fr_0.9fr] lg:py-24">
                <div>
                    <p class="inline-flex items-center gap-2 rounded-full border border-indigo-200 bg-white/80 px-3 py-1 text-sm font-semibold text-indigo-700 shadow-sm">Planifiez vos réunions sans friction</p>
                    <h1 class="mt-6 max-w-3xl text-4xl font-bold tracking-tight text-slate-900 sm:text-6xl">Les bonnes réunions commencent par une <span class="bg-gradient-to-r from-indigo-600 to-fuchsia-600 bg-clip-text text-transparent">organisation simple.</span></h1>
                    <p class="mt-6 max-w-2xl text-lg leading-8 text-slate-600">Centralisez les participants, les disponibilités et les salles pour trouver rapidement le meilleur créneau.</p>

                    <div class="mt-9 flex flex-wrap gap-4">
                        <Link v-if="canLogin" :href="route('login')" class="inline-flex items-center gap-2 rounded-lg bg-gradient-to-r from-indigo-600 to-fuchsia-600 px-5 py-3 text-sm font-semibold text-white shadow-lg shadow-indigo-400/30 transition hover:from-indigo-500 hover:to-fuchsia-500">
                            Accéder à l’espace
                            <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14m-6-6 6 6-6 6" /></svg>
                        </Link>
                        <Link v-if="canRegister" :href="route('register')" class="inline-flex items-center rounded-lg border border-indigo-200 bg-white/80 px-5 py-3 text-sm font-semibold text-indigo-700 shadow-sm transition hover:border-indigo-300 hover:bg-white">S’inscrire</Link>
                    </div>

                    <div class="mt-12 grid grid-cols-1 gap-5 sm:grid-cols-3">
                        <div class="rounded-xl bg-white/70 p-4 shadow-sm"><p class="text-2xl font-bold text-indigo-700">1 espace</p><p class="mt-1 text-sm text-slate-500">pour tout suivre</p></div>
                        <div class="rounded-xl bg-white/70 p-4 shadow-sm"><p class="text-2xl font-bold text-fuchsia-700">3 rôles</p><p class="mt-1 text-sm text-slate-500">selon vos besoins</p></div>
                        <div class="rounded-xl bg-white/70 p-4 shadow-sm"><p class="text-2xl font-bold text-cyan-700">0 oubli</p><p class="mt-1 text-sm text-slate-500">avec les rappels</p></div>
                    </div>
                </div>

                <div class="rounded-3xl border border-white bg-white/85 p-5 shadow-2xl shadow-indigo-300/40 backdrop-blur sm:p-7">
                    <div class="flex items-center justify-between border-b border-indigo-100 pb-5">
                        <div><p class="font-semibold text-slate-900">Réunion d’équipe</p><p class="mt-1 text-sm text-slate-500">Cette semaine · 60 minutes</p></div>
                        <span class="rounded-full bg-amber-100 px-3 py-1 text-xs font-semibold text-amber-700">En vote</span>
                    </div>
                    <div class="space-y-4 py-6">
                        <div class="flex items-center gap-3 rounded-xl bg-cyan-50 p-4"><span class="flex size-9 items-center justify-center rounded-lg bg-cyan-200 text-cyan-800">1</span><div><p class="text-sm font-semibold text-slate-800">Invitez les participants</p><p class="text-xs text-slate-500">Ajoutez les membres concernés.</p></div></div>
                        <div class="flex items-center gap-3 rounded-xl bg-indigo-50 p-4"><span class="flex size-9 items-center justify-center rounded-lg bg-indigo-200 text-indigo-800">2</span><div><p class="text-sm font-semibold text-slate-800">Collectez les votes</p><p class="text-xs text-slate-500">Chaque invité indique ses disponibilités.</p></div></div>
                        <div class="flex items-center gap-3 rounded-xl bg-emerald-50 p-4"><span class="flex size-9 items-center justify-center rounded-lg bg-emerald-200 text-emerald-800">3</span><div><p class="text-sm font-semibold text-slate-800">Confirmez le créneau</p><p class="text-xs text-slate-500">Choisissez une salle disponible.</p></div></div>
                    </div>
                    <div class="rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm font-medium text-emerald-800">Une vue claire, de l’invitation à la confirmation.</div>
                </div>
            </section>

            <footer class="border-t border-indigo-100 py-6 text-center text-sm text-slate-500">Outil Réunion · Organisez, votez, confirmez.</footer>
        </div>
    </main>
</template>
