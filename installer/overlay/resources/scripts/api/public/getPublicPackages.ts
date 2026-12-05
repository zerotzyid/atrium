import http from '@/api/http';

export interface PublicPackage {
    id: number;
    name: string;
    description?: string | null;
    price: number;
    period?: string | null;
    memory: number;
    cpu: number;
    disk: number;
    allocations?: number | null;
    backups?: number | null;
}

export const getPublicPackages = async (): Promise<PublicPackage[]> => {
    const { data } = await http.get('/api/public/packages');

    return data.data || data || [];
};