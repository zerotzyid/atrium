import React, { useContext, useEffect, useState } from 'react';
import Spinner from '@/components/elements/Spinner';
import useFlash from '@/plugins/useFlash';
import Can from '@/components/elements/Can';
import CreateBackupButton from '@/components/server/backups/CreateBackupButton';
import FlashMessageRender from '@/components/FlashMessageRender';
import BackupRow from '@/components/server/backups/BackupRow';
import getServerBackups, { Context as ServerBackupContext } from '@/api/swr/getServerBackups';
import { ServerContext } from '@/state/server';
import ServerContentBlock from '@/components/elements/ServerContentBlock';
import Pagination from '@/components/elements/Pagination';
import { Card, SectionLabel } from '@/components/ui/Card';
import ServerPageHeader from '@/components/server/ServerPageHeader';

const BackupContainer = () => {
    const { page, setPage } = useContext(ServerBackupContext);
    const { clearFlashes, clearAndAddHttpError } = useFlash();
    const { data: backups, error, isValidating } = getServerBackups();

    const backupLimit = ServerContext.useStoreState((state) => state.server.data!.featureLimits.backups);

    useEffect(() => {
        if (!error) {
            clearFlashes('backups');

            return;
        }

        clearAndAddHttpError({ error, key: 'backups' });
    }, [error]);

    if (!backups || (error && isValidating)) {
        return <Spinner size={'large'} centered />;
    }

    return (
        <ServerContentBlock title={'Backups'}>
            <ServerPageHeader
                chip={'Backup'}
                title={'Backup'}
                description={'Kelola cadangan server dan pemulihan data.'}
                actions={
                    <Can action={'backup.create'}>
                        {backupLimit > 0 && backupLimit > backups.backupCount && <CreateBackupButton />}
                    </Can>
                }
            />
            <FlashMessageRender byKey={'backups'} className={'mb-4'} />
            {backupLimit > 0 && backups.backupCount > 0 && (
                <Card className={'p-4 mb-3'}>
                    <div className={'flex justify-between text-sm mb-2'}>
                        <span className={'text-muted'}>Slot backup</span>
                        <span className={'mono text-ink'}>
                            {backups.backupCount} / {backupLimit}
                        </span>
                    </div>
                    <div className={'h-1 w-full rounded bg-surface2 overflow-hidden'}>
                        <div
                            className={'h-full rounded bg-ink'}
                            style={{ width: `${(backups.backupCount / backupLimit) * 100}%` }}
                        />
                    </div>
                </Card>
            )}
            <Pagination data={backups} onPageSelect={setPage}>
                {({ items }) =>
                    !items.length ? (
                        !backupLimit ? null : (
                            <Card className={'p-8 text-center text-sm text-muted'}>
                                {page > 1
                                    ? 'Tidak ada backup lain untuk ditampilkan, coba kembali ke halaman sebelumnya.'
                                    : 'Belum ada backup untuk server ini.'}
                            </Card>
                        )
                    ) : (
                        <Card className={'overflow-hidden'}>
                            {items.map((backup) => (
                                <BackupRow key={backup.uuid} backup={backup} />
                            ))}
                        </Card>
                    )
                }
            </Pagination>
            {backupLimit === 0 && (
                <Card className={'p-8 text-center text-sm text-muted'}>
                    Backup tidak dapat dibuat untuk server ini karena limit backup diatur ke 0.
                </Card>
            )}
            {backupLimit > 0 && backups.backupCount > 0 && (
                <p className={'mt-3 text-xs text-muted'}>
                    {backups.backupCount} dari {backupLimit} backup telah dibuat untuk server ini.
                </p>
            )}
        </ServerContentBlock>
    );
};

export default () => {
    const [page, setPage] = useState<number>(1);
    return (
        <ServerBackupContext.Provider value={{ page, setPage }}>
            <BackupContainer />
        </ServerBackupContext.Provider>
    );
};