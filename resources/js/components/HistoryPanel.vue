<script setup>
import { formatDateTime } from '../format';

defineProps({
    messages: { type: Array, default: () => [] },
    loading: { type: Boolean, default: false },
});

const statusStyles = {
    sent: 'bg-emerald-100 text-emerald-800',
    failed: 'bg-red-100 text-red-700',
    pending: 'bg-amber-100 text-amber-800',
};
</script>

<template>
    <section class="card overflow-hidden">
        <div class="flex flex-wrap items-end justify-between gap-3 p-6 sm:p-8">
            <div>
                <p class="eyebrow">Registro</p>
                <h2 class="mt-1 font-serif text-2xl font-semibold">Historial de envíos</h2>
                <p class="mt-1 text-sm text-ink-soft">Los últimos 100 mensajes enviados a tus amigos.</p>
            </div>
            <span class="rounded-full bg-paper-deep px-3 py-1 text-xs font-semibold text-ink-soft">
                {{ messages.length }} registros
            </span>
        </div>

        <div v-if="loading && !messages.length" class="space-y-3 px-6 pb-8 sm:px-8">
            <div v-for="index in 4" :key="index" class="h-12 animate-pulse rounded-xl bg-paper-deep"></div>
        </div>

        <div v-else-if="messages.length" class="overflow-x-auto">
            <table class="w-full min-w-[640px] text-left text-sm">
                <thead class="bg-paper-deep/50 text-[10px] uppercase tracking-[0.16em] text-ink-soft">
                    <tr>
                        <th class="px-6 py-3 font-semibold sm:px-8">Evangelio</th>
                        <th class="px-4 py-3 font-semibold">Amigo</th>
                        <th class="px-4 py-3 font-semibold">Estado</th>
                        <th class="px-6 py-3 font-semibold sm:px-8">Enviado</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-black/5">
                    <tr v-for="message in messages" :key="message.id" class="align-top transition hover:bg-paper/40">
                        <td class="whitespace-nowrap px-6 py-3.5 font-medium sm:px-8">
                            {{ message.gospel_date || '—' }}
                        </td>
                        <td class="px-4 py-3.5">
                            <p class="font-medium">{{ message.friend?.name || '—' }}</p>
                            <p class="text-xs text-ink-soft">{{ message.friend ? `+${message.friend.phone}` : '' }}</p>
                        </td>
                        <td class="px-4 py-3.5">
                            <span
                                class="inline-flex rounded-full px-2.5 py-1 text-[11px] font-semibold"
                                :class="statusStyles[message.status] || statusStyles.pending"
                            >
                                {{ message.status_label }}
                            </span>
                            <p v-if="message.error" class="mt-1 max-w-[16rem] text-xs leading-relaxed text-brand">
                                {{ message.error }}
                            </p>
                        </td>
                        <td class="whitespace-nowrap px-6 py-3.5 text-xs text-ink-soft sm:px-8">
                            {{ formatDateTime(message.sent_at) }}
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div v-else class="px-6 pb-10 text-center sm:px-8">
            <p class="font-serif text-lg">Todavía no hay envíos.</p>
            <p class="mt-1 text-sm text-ink-soft">Cuando envíes el evangelio, cada mensaje queda registrado acá.</p>
        </div>
    </section>
</template>
