<script setup lang="ts">
import { Head, Link, router, useForm, useHttp } from '@inertiajs/vue3';
import { computed, onBeforeUnmount, ref, watch } from 'vue';
import { chatRetryDelay, useChatPolling } from '@/lib/chatPolling';
import { create, show, updates } from '@/routes/chats';
import { Button } from '@/shared/ui';
import { chatStatusLabels, type ChatList } from '@/types/chat';

const props = defineProps<ChatList & { isStaff: boolean }>();

const chats = ref(props.chats);
const showQuestionForm = ref(false);
const refreshing = ref(false);
const question = useForm({ subject: '', content: '' });
const updatesRequest = useHttp<{}, ChatList>();
const chatsInOrder = computed(() =>
    props.isStaff
        ? [...chats.value].sort(
              (first, second) =>
                  Number(second.status === 'waiting') -
                  Number(first.status === 'waiting'),
          )
        : chats.value,
);

watch(
    () => props.chats,
    (list) => {
        chats.value = list;
    },
);

useChatPolling(async () => {
    if (refreshing.value || question.processing) {
        return;
    }
    let retry: number | undefined;
    try {
        const list = await updatesRequest.get(updates.url(), {
            onHttpException: (response) => {
                retry = chatRetryDelay(response);
            },
        });
        if (list) {
            chats.value = list.chats;
        }
    } catch {
        // Keep the current queue if a background request fails.
    }
    return retry;
});

onBeforeUnmount(() => updatesRequest.cancel());

function submitQuestion(): void {
    if (!question.processing) {
        question.post(create.url());
    }
}

function refreshQueue(): void {
    if (updatesRequest.processing || refreshing.value) {
        return;
    }
    refreshing.value = true;
    router.reload({
        only: ['chats'],
        onFinish: () => {
            refreshing.value = false;
        },
    });
}
</script>

<template>
    <section class="flex w-full min-w-0 flex-col gap-10">
        <Head title="Техподдержка" />

        <header class="island island-gradient-light island-banner">
            <div class="flex min-w-0 flex-col gap-4">
                <h1 class="font-semibold wrap-anywhere">Техподдержка</h1>
                <p class="text-(--color-second)">
                    {{
                        isStaff
                            ? 'Следите за очередью и отвечайте на вопросы пользователей.'
                            : 'Задайте вопрос и отслеживайте ответ в своих обращениях.'
                    }}
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-4">
                <Button
                    v-if="!isStaff"
                    :aria-expanded="showQuestionForm"
                    aria-controls="support-question"
                    @click="showQuestionForm = !showQuestionForm"
                >
                    {{ showQuestionForm ? 'Скрыть форму' : 'Задать вопрос' }}
                </Button>
                <Button
                    variant="secondary"
                    :disabled="refreshing || updatesRequest.processing"
                    @click="refreshQueue"
                >
                    Обновить
                </Button>
            </div>
        </header>

        <form
            v-if="!isStaff && showQuestionForm"
            id="support-question"
            class="flex flex-col gap-4 rounded-[24px] border border-(--color-disabled) bg-(--color-surface) p-6 sm:p-8"
            @submit.prevent="submitQuestion"
        >
            <h2 class="text-h3 font-semibold">Новое обращение</h2>
            <label for="support-subject" class="text-p font-semibold"
                >Тема</label
            >
            <input
                id="support-subject"
                v-model="question.subject"
                v-focus
                maxlength="255"
                required
                class="text-p rounded-[12px] border border-(--color-stroke-soft) bg-(--color-base) px-4 py-3 focus-visible:outline-2 focus-visible:outline-(--color-accent)"
            />
            <p
                v-if="question.errors.subject"
                role="alert"
                class="text-(--color-error)"
            >
                {{ question.errors.subject }}
            </p>
            <label for="support-content" class="text-p font-semibold"
                >Вопрос</label
            >
            <textarea
                id="support-content"
                v-model="question.content"
                rows="4"
                maxlength="4000"
                required
                class="text-p resize-y rounded-[12px] border border-(--color-stroke-soft) bg-(--color-base) px-4 py-3 focus-visible:outline-2 focus-visible:outline-(--color-accent)"
            />
            <p
                v-if="question.errors.content"
                role="alert"
                class="text-(--color-error)"
            >
                {{ question.errors.content }}
            </p>
            <Button
                type="submit"
                class="self-end"
                :disabled="
                    question.processing ||
                    !question.subject.trim() ||
                    !question.content.trim()
                "
            >
                {{ question.processing ? 'Отправляем…' : 'Отправить вопрос' }}
            </Button>
        </form>

        <section
            class="flex min-w-0 flex-col gap-6"
            aria-labelledby="support-list-title"
        >
            <h2 id="support-list-title" class="font-semibold">
                {{ isStaff ? 'Очередь обращений' : 'Ваши обращения' }}
            </h2>
            <ul v-if="chatsInOrder.length" class="grid gap-4">
                <li v-for="chat in chatsInOrder" :key="chat.id" class="min-w-0">
                    <Link
                        :href="show(chat.id)"
                        class="flex flex-col items-start gap-4 rounded-[24px] border border-(--color-disabled) bg-(--color-surface) p-6 transition-colors hover:border-(--color-stroke-soft) hover:bg-(--color-mid) focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-(--color-accent) sm:flex-row sm:justify-between sm:p-8"
                    >
                        <div class="flex max-w-full min-w-0 flex-col gap-2">
                            <h3 class="font-semibold wrap-anywhere">
                                {{ chat.name ?? `Обращение №${chat.id}` }}
                            </h3>
                            <p
                                v-if="chat.last_message"
                                class="line-clamp-2 wrap-anywhere text-(--color-second)"
                            >
                                {{
                                    chat.last_message.is_mine
                                        ? 'Вы'
                                        : (chat.last_message.author ??
                                          'Система')
                                }}:
                                {{ chat.last_message.content }}
                            </p>
                            <p v-else class="text-(--color-second)">
                                Пока нет сообщений
                            </p>
                            <p
                                v-if="
                                    chat.is_assigned || chat.status !== 'closed'
                                "
                                class="text-small wrap-anywhere text-(--color-second)"
                            >
                                {{
                                    chat.is_assigned
                                        ? `Ответственный: ${chat.assignee_name ?? 'Недоступен'}`
                                        : 'Без ответственного'
                                }}
                            </p>
                        </div>
                        <span
                            class="text-small shrink-0 rounded-full px-4 py-2 font-semibold"
                            :class="
                                chat.status === 'waiting'
                                    ? 'bg-(--color-accent) text-(--color-text-light)'
                                    : 'bg-(--color-chip) text-(--color-primary)'
                            "
                        >
                            {{ chatStatusLabels[chat.status] }}
                        </span>
                    </Link>
                </li>
            </ul>

            <div
                v-else
                class="rounded-[24px] border border-dashed border-(--color-stroke-soft) bg-(--color-surface) p-8 text-center"
            >
                <p class="text-(--color-second)">
                    {{
                        isStaff
                            ? 'Очередь пока пуста.'
                            : 'У вас пока нет обращений.'
                    }}
                </p>
            </div>
        </section>
    </section>
</template>
