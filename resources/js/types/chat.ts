export type ChatMessage = {
    id: number;
    content: string;
    author: string | null;
    is_mine: boolean;
    created_at: string | null;
};

export const chatStatusLabels = {
    closed: 'Закрыто',
    waiting: 'Ждёт ответа',
    answered: 'Поддержка ответила',
    open: 'Открыто',
} as const;

export type ChatSummary = {
    id: number;
    name: string | null;
    status: keyof typeof chatStatusLabels;
    assignee_name: string | null;
    is_assigned: boolean;
    can_reply: boolean;
    can_claim: boolean;
    can_release: boolean;
};

export type ChatHistory = {
    messages: ChatMessage[];
    has_more: boolean;
    chat: ChatSummary;
};

export type ChatList = {
    chats: (ChatSummary & { last_message: ChatMessage | null })[];
};
