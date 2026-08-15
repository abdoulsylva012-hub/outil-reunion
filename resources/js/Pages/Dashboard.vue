<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, router } from '@inertiajs/vue3';
import { computed, onMounted, reactive, ref, watch } from 'vue';

const props = defineProps({
    mesReunions: { type: Array, default: () => [] },
    invitations: { type: Array, default: () => [] },
    nextVoteDeadline: { type: String, default: null },
    canCreateMeeting: { type: Boolean, default: false },
});

const countdown = ref('');

function formatRemaining(ms) {
    const totalSeconds = Math.max(0, Math.floor(ms / 1000));
    const s = totalSeconds % 60;
    const m = Math.floor(totalSeconds / 60) % 60;
    const h = Math.floor(totalSeconds / 3600);

    const pad = (n) => String(n).padStart(2, '0');
    return `${pad(h)}h ${pad(m)}m ${pad(s)}s`;
}

let timer = null;
function startGlobalCountdown() {
    stopGlobalCountdown();
    if (!props.nextVoteDeadline) {
        countdown.value = '';
        return;
    }

    const target = new Date(props.nextVoteDeadline);

    const tick = () => {
        const now = new Date();
        const ms = target.getTime() - now.getTime();
        countdown.value = formatRemaining(ms);
    };

    tick();
    timer = setInterval(tick, 1000);
}

function stopGlobalCountdown() {
    if (timer) {
        clearInterval(timer);
        timer = null;
    }
}

watch(
    () => props.nextVoteDeadline,
    () => startGlobalCountdown(),
    { immediate: true }
);

onMounted(() => startGlobalCountdown());

function vote(meetingId) {
    router.visit(route('reunions.vote', meetingId));
}

function createMeeting() {
    router.visit(route('reunions.create'));
}
</script>

<template>
    <Head title="Dashboard" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center justify-between">
                <h2 class="text-xl font-semibold leading-tight text-gray-800 dark:text-gray-200">Dashboard</h2>
                <button
                    v-if="canCreateMeeting"
                    type="button"
                    class="rounded-md bg-indigo-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-indigo-500 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo-600"
                    @click="createMeeting"
                >
                    Créer une réunion
                </button>
            </div>
        </template>

        <div class="py-8">
            <div class="mx-auto max-w-7xl sm:px-6 lg:px-8">
                <div class="mb-6 overflow-hidden bg-white shadow-sm sm:rounded-lg dark:bg-gray-800">
                    <div class="p-6 text-gray-900 dark:text-gray-100">
                        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                            <div class="text-base font-medium">Compte à rebours deadline vote</div>
                            <div class="text-lg font-semibold" v-if="countdown">{{ countdown }}</div>
                            <div class="text-sm text-gray-500 dark:text-gray-400" v-else>Pas de vote en cours</div>
                        </div>
                    </div>
                </div>

                <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                    <section>
                        <h3 class="mb-3 text-sm font-semibold text-gray-700 dark:text-gray-300">Mes réunions</h3>
                        <div class="space-y-3">
                            <div
                                v-for="m in mesReunions"
                                :key="m.id"
                                class="overflow-hidden bg-white shadow-sm sm:rounded-lg dark:bg-gray-800"
                            >
                                <div class="p-5">
                                    <div class="flex items-start justify-between gap-4">
                                        <div>
                                            <div class="text-base font-semibold text-gray-900 dark:text-gray-100">
                                                {{ m.titre }}
                                            </div>
                                            <div class="mt-2 text-sm">
                                                <span
                                                    :class="['inline-flex items-center rounded-full px-3 py-1 text-xs font-medium', m.statusBadge.class]"
                                                >
                                                    {{ m.statusBadge.label }}
                                                </span>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="mt-4 text-sm text-gray-600 dark:text-gray-300">
                                        <div v-if="m.showVote" class="font-medium">
                                            En attente de vote
                                        </div>
                                        <div v-else>
                                            {{ m.finalSlot || 'En attente de vote' }}
                                        </div>
                                    </div>

                                    <div class="mt-4 flex items-center justify-end">
                                        <button
                                            v-if="m.showVote"
                                            type="button"
                                            class="rounded bg-indigo-600 px-4 py-2 text-white hover:bg-indigo-700"
                                            @click="vote(m.id)"
                                        >
                                            Voter
                                        </button>
                                        <div v-else class="text-sm text-gray-500 dark:text-gray-400">&nbsp;</div>
                                    </div>
                                </div>
                            </div>

                            <div v-if="mesReunions.length === 0" class="text-gray-500 dark:text-gray-400">Aucune réunion.</div>
                        </div>
                    </section>

                    <section>
                        <h3 class="mb-3 text-sm font-semibold text-gray-700 dark:text-gray-300">Invitations</h3>
                        <div class="space-y-3">
                            <div
                                v-for="m in invitations"
                                :key="m.id"
                                class="overflow-hidden bg-white shadow-sm sm:rounded-lg dark:bg-gray-800"
                            >
                                <div class="p-5">
                                    <div class="flex items-start justify-between gap-4">
                                        <div>
                                            <div class="text-base font-semibold text-gray-900 dark:text-gray-100">
                                                {{ m.titre }}
                                            </div>
                                            <div class="mt-2 text-sm">
                                                <span
                                                    :class="['inline-flex items-center rounded-full px-3 py-1 text-xs font-medium', m.statusBadge.class]"
                                                >
                                                    {{ m.statusBadge.label }}
                                                </span>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="mt-4 text-sm text-gray-600 dark:text-gray-300">
                                        <div v-if="m.showVote" class="font-medium">
                                            En attente de vote
                                        </div>
                                        <div v-else>
                                            {{ m.finalSlot || 'En attente de vote' }}
                                        </div>
                                    </div>

                                    <div class="mt-4 flex items-center justify-end">
                                        <button
                                            v-if="m.showVote"
                                            type="button"
                                            class="rounded bg-indigo-600 px-4 py-2 text-white hover:bg-indigo-700"
                                            @click="vote(m.id)"
                                        >
                                            Voter
                                        </button>
                                        <div v-else class="text-sm text-gray-500 dark:text-gray-400">Vote enregistré</div>
                                    </div>
                                </div>
                            </div>

                            <div v-if="invitations.length === 0" class="text-gray-500 dark:text-gray-400">Aucune invitation.</div>
                        </div>
                    </section>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>

