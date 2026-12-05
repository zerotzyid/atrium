import React, { useEffect, useState } from 'react';
import useSWR from 'swr';
import getServers from '@/api/getServers';
import { Card } from '@/components/ui/Card';
import PageHeader from '@/components/ui/PageHeader';
import { SkeletonCard } from '@/components/ui/Skeleton';
import ServerTable from '@/components/dashboard/ServerTable';
import Pagination from '@/components/elements/Pagination';
import useFlash from '@/plugins/useFlash';

const ServersContainer: React.FC = () => {
    const { clearAndAddHttpError } = useFlash();
    const [page, setPage] = useState(1);
    const { data, error } = useSWR(['servers-list', page], () => getServers({ page }), { revalidateOnFocus: false });

    useEffect(() => {
        if (error) clearAndAddHttpError({ key: 'servers', error });
    }, [error]);

    return (
        <div>
            <PageHeader
                chip={'Infrastruktur'}
                title={'Server'}
                description={'Daftar server Anda. Kelola daya, berkas, dan pengaturan dari halaman server.'}
            />
            {!data ? (
                <Card>
                    <SkeletonCard />
                </Card>
            ) : (
                <Pagination data={data} onPageSelect={setPage}>
                    {({ items }) => <ServerTable servers={items} showUsage />}
                </Pagination>
            )}
        </div>
    );
};

export default ServersContainer;
