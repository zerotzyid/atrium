import http from '@/api/http';

export interface Ticket {
    id: number;
    subject: string;
    category: string;
    priority: string;
    status: string;
    last_reply_at?: string | null;
    created_at?: string;
    replies_count?: number;
    replies?: TicketReply[];
}

export interface TicketReply {
    id: number;
    ticket_id: number;
    user_id: number | null;
    is_staff: boolean;
    body: string;
    created_at?: string;
    user?: { username: string } | null;
}

export const getTickets = async (): Promise<Ticket[]> => {
    const { data } = await http.get('/api/client/tickets');
    return data.data || data;
};

export const getTicket = async (id: number): Promise<Ticket> => {
    const { data } = await http.get(`/api/client/tickets/${id}`);
    return data.data || data;
};

export const createTicket = async (payload: {
    subject: string;
    category: string;
    priority?: string;
    body: string;
}): Promise<Ticket> => {
    const { data } = await http.post('/api/client/tickets', payload);
    return data.data || data;
};

export const replyTicket = async (id: number, body: string): Promise<TicketReply> => {
    const { data } = await http.post(`/api/client/tickets/${id}/replies`, { body });
    return data.data || data;
};

export const closeTicket = async (id: number): Promise<Ticket> => {
    const { data } = await http.post(`/api/client/tickets/${id}/close`);
    return data.data || data;
};