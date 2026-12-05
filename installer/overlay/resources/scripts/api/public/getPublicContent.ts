import http from '@/api/http';

export interface PublicContent {
    name: string;
}

export const getPublicContent = async (): Promise<PublicContent> => {
    const { data } = await http.get('/api/public/content');

    return data.data || data || { name: '' };
};