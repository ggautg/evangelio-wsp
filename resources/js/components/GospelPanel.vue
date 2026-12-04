<script setup>
import { formatDateTime } from '../format';

defineProps({
    gospel: { type: Object, default: null },
    stats: { type: Object, required: true },
    error: { type: String, default: null },
    loading: { type: Boolean, default: false },
    sending: { type: Boolean, default: false },
    refreshing: { type: Boolean, default: false },
});

defineEmits(['refresh', 'send', 'go-friends']);
</script>

<template>
    <section class="grid items-start gap-6 lg:grid-cols-[minmax(0,1fr)_320px]">
        <article class="card relative overflow-hidden p-6 sm:p-10">
            <div class="pointer-events-none absolute -right-20 -top-20 h-64 w-64 rounded-full bg-gold/10 blur-2xl"></div>

            <header class="relative">
                <p class="eyebrow">Evangelio del día</p>
                <h1 class="mt-2 font-serif text-3xl font-semibold leading-tight text-ink sm:text-[2.1rem]">
                    {{ gospel?.liturgical_title || 'Preparando el evangelio…' }}
                </h1>
                <p class="mt-1 text-sm capitalize text-ink-soft">{{ gospel?.date_label || '—' }}</p>
                <p v-if="gospel?.reference" class="mt-3 text-sm font-semibold text-brand">
                    {{ gospel.reference }}
                </p>
            </header>

            <div v-if="loading && !gospel" class="mt-8 animate-pulse space-y-3">
                <div class="h-4 w-11/12 rounded bg-paper-deep"></div>
                <div class="h-4 w-full rounded bg-paper-deep"></div>
                <div class="h-4 w-10/12 rounded bg-paper-deep"></div>
                <div class="h-4 w-9/12 rounded bg-paper-deep"></div>
                <div class="h-4 w-11/12 rounded bg-paper-deep"></div>
            </div>

            <div v-else-if="gospel" class="relative mt-7">
                <span class="absolute -left-1 -top-7 font-serif text-6xl leading-none text-gold/30">“</span>
                <div class="whitespace-pre-line font-serif text-[1.08rem] leading-8 text-ink/90 sm:text-[1.15rem] sm:leading-9">
                    {{ gospel.gospel_text }}
                </div>
                <p class="mt-7 flex flex-wrap items-center gap-x-2 gap-y-1 text-[11px] uppercase tracking-[0.14em] text-ink-soft">
                    <span>Fuente: {{ gospel.source }}</span>
                    <span aria-hidden="true">·</span>
                    <span>Actualizado {{ formatDateTime(gospel.fetched_at) }}</span>
                </p>
            </div>

            <div v-else class="mt-8 rounded-2xl border border-brand/15 bg-brand/5 p-5">
                <p class="font-medium text-brand">No se pudo descargar el evangelio.</p>
                <p class="mt-1 text-sm leading-relaxed text-ink-soft">
                    {{ error || 'Intentá de nuevo en unos segundos.' }}
                </p>
                <button type="button" class="btn-ghost mt-4" @click="$emit('refresh')">
                    Reintentar
                </button>
            </div>
        </article>

        <aside class="space-y-4">
            <div class="card grid grid-cols-3 divide-x divide-black/5 px-2 py-1 text-center">
                <div class="px-2 py-3">
                    <p class="font-serif text-2xl text-ink">{{ stats.active_friends }}</p>
                    <p class="text-[10px] font-semibold uppercase tracking-[0.16em] text-ink-soft">Activos</p>
                </div>
                <div class="px-2 py-3">
                    <p class="font-serif text-2xl text-ink">{{ stats.sent_today }}</p>
                    <p class="text-[10px] font-semibold uppercase tracking-[0.16em] text-ink-soft">Hoy</p>
                </div>
                <div class="px-2 py-3">
                    <p class="font-serif text-2xl text-ink">{{ stats.replies_today }}</p>
                    <p class="text-[10px] font-semibold uppercase tracking-[0.16em] text-ink-soft">Respuestas</p>
                </div>
            </div>

            <div class="card overflow-hidden">
                <div class="bg-brand p-5 text-paper">
                    <p class="text-[10px] font-semibold uppercase tracking-[0.24em] text-gold-soft">Compartir</p>
                    <h2 class="mt-2 font-serif text-xl">Enviar a mis amigos</h2>
                    <p class="mt-1 text-sm leading-relaxed text-paper/75">
                        {{
                            stats.active_friends
                                ? `${stats.active_friends} personas reciben el evangelio.`
                                : 'Todavía no agregaste amigos.'
                        }}
                    </p>

                    <button
                        v-if="stats.active_friends"
                        type="button"
                        class="btn mt-4 w-full bg-paper text-brand hover:bg-white"
                        :disabled="sending || !gospel"
                        @click="$emit('send')"
                    >
                        <span
                            v-if="sending"
                            class="h-4 w-4 animate-spin rounded-full border-2 border-brand/30 border-t-brand"
                        ></span>
                        {{ sending ? 'Enviando…' : 'Enviar por WhatsApp' }}
                    </button>
                    <button
                        v-else
                        type="button"
                        class="btn mt-4 w-full border border-paper/30 text-paper hover:bg-paper/10"
                        @click="$emit('go-friends')"
                    >
                        Agregar amigos
                    </button>

                    <p v-if="stats.active_friends && !gospel" class="mt-2 text-xs text-gold-soft">
                        Esperá a que cargue el evangelio.
                    </p>
                </div>

                <button
                    type="button"
                    class="flex w-full items-center justify-center gap-2 border-t border-black/5 px-5 py-3 text-sm font-medium text-ink-soft transition hover:text-brand disabled:cursor-not-allowed disabled:opacity-60"
                    :disabled="refreshing"
                    @click="$emit('refresh')"
                >
                    <span
                        v-if="refreshing"
                        class="h-3.5 w-3.5 animate-spin rounded-full border-2 border-ink-soft/30 border-t-ink-soft"
                    ></span>
                    <span v-else aria-hidden="true">↻</span>
                    {{ refreshing ? 'Actualizando…' : 'Actualizar texto' }}
                </button>
            </div>

            <p class="px-2 text-xs leading-relaxed text-ink-soft">
                El envío es manual: sale cuando tocás el botón.
            </p>
        </aside>
    </section>
</template>
