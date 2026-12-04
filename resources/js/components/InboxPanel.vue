<script setup>
import { ref } from 'vue';
import { api } from '../api';
import { formatDate, formatDateTime, initials } from '../format';

defineProps({
    replies: { type: Array, default: () => [] },
});

const emit = defineEmits(['deleted']);

const busyId = ref(null);
const error = ref('');

async function remove(reply) {
    if (!window.confirm('¿Eliminar esta respuesta del historial?')) {
        return;
    }

    busyId.value = reply.id;
    error.value = '';

    try {
        await api.deleteReply(reply.id);
        emit('deleted');
    } catch (exception) {
        error.value = exception.message;
    } finally {
        busyId.value = null;
    }
}
</script>

<template>
    <section class="card p-6 sm:p-8">
        <div class="flex flex-wrap items-end justify-between gap-3">
            <div>
                <p class="eyebrow">Bandeja de entrada</p>
                <h2 class="mt-1 font-serif text-2xl font-semibold">Respuestas de mis amigos</h2>
                <p class="mt-1 text-sm text-ink-soft">
                    Guardamos la primera respuesta de cada amigo por día.
                </p>
            </div>
            <span class="rounded-full bg-paper-deep px-3 py-1 text-xs font-semibold text-ink-soft">
                {{ replies.length }} respuestas
            </span>
        </div>

        <p v-if="error" class="mt-4 rounded-xl border border-brand/20 bg-brand/5 px-3 py-2 text-sm text-brand">
            {{ error }}
        </p>

        <ul v-if="replies.length" class="mt-6 space-y-3">
            <li
                v-for="reply in replies"
                :key="reply.id"
                class="rounded-2xl border border-black/5 bg-white/70 p-4 transition hover:border-brand/15"
            >
                <div class="flex items-center gap-3">
                    <div class="grid h-9 w-9 shrink-0 place-items-center rounded-full bg-paper-deep font-serif text-xs font-semibold text-brand">
                        {{ initials(reply.friend?.name) }}
                    </div>
                    <div class="min-w-0 flex-1">
                        <p class="truncate text-sm font-medium">
                            {{ reply.friend?.name || 'Número desconocido' }}
                        </p>
                        <p class="text-xs text-ink-soft">+{{ reply.phone }}</p>
                    </div>
                    <div class="flex shrink-0 flex-col items-end gap-1">
                        <time class="text-[11px] text-ink-soft">{{ formatDateTime(reply.received_at) }}</time>
                        <button
                            type="button"
                            class="text-[11px] font-medium text-ink-soft transition hover:text-brand disabled:opacity-50"
                            :disabled="busyId === reply.id"
                            @click="remove(reply)"
                        >
                            {{ busyId === reply.id ? 'Borrando…' : 'Eliminar' }}
                        </button>
                    </div>
                </div>

                <p class="mt-3 whitespace-pre-line text-sm leading-relaxed text-ink">{{ reply.body }}</p>

                <p v-if="reply.message?.gospel_date" class="mt-2 text-[10px] uppercase tracking-[0.14em] text-ink-soft">
                    En respuesta al evangelio del {{ formatDate(reply.message.gospel_date) }}
                </p>
            </li>
        </ul>

        <div v-else class="mt-8 rounded-2xl border border-dashed border-black/10 bg-white/50 p-8 text-center">
            <p class="font-serif text-lg">Sin respuestas por ahora.</p>
            <p class="mt-1 text-sm text-ink-soft">
                Cuando un amigo conteste por WhatsApp, su mensaje va a aparecer acá.
            </p>
        </div>
    </section>
</template>
