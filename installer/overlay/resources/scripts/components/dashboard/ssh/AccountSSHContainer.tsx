import React, { useEffect } from 'react';
import SpinnerOverlay from '@/components/elements/SpinnerOverlay';
import FlashMessageRender from '@/components/FlashMessageRender';
import PageContentBlock from '@/components/elements/PageContentBlock';
import { useSSHKeys } from '@/api/account/ssh-keys';
import { useFlashKey } from '@/plugins/useFlash';
import { format } from 'date-fns';
import CreateSSHKeyForm from '@/components/dashboard/ssh/CreateSSHKeyForm';
import DeleteSSHKeyButton from '@/components/dashboard/ssh/DeleteSSHKeyButton';
import { Card, SectionLabel } from '@/components/ui/Card';
import PageHeader from '@/components/ui/PageHeader';
import Icon from '@/components/ui/icons';

export default () => {
    const { clearAndAddHttpError } = useFlashKey('account');
    const { data, isValidating, error } = useSSHKeys({
        revalidateOnMount: true,
        revalidateOnFocus: false,
    });

    useEffect(() => {
        clearAndAddHttpError(error);
    }, [error]);

    return (
        <PageContentBlock title={'SSH Keys'}>
            <FlashMessageRender byKey={'account'} />
            <div className={'space-y-5'}>
                <PageHeader
                    chip={'Akses'}
                    title={'SSH Keys'}
                    description={'Kelola public key SSH untuk akses SFTP atau Git.'}
                />
                <div className={'grid lg:grid-cols-5 gap-3'}>
                    <Card className={'p-5 lg:col-span-2'}>
                        <SectionLabel className={'mb-3'}>Tambah SSH Key</SectionLabel>
                        <CreateSSHKeyForm />
                    </Card>
                    <Card className={'lg:col-span-3 overflow-hidden relative'}>
                        <SpinnerOverlay visible={!data && isValidating} />
                        <div className={'p-4 pb-2'}>
                            <SectionLabel>Daftar SSH Key</SectionLabel>
                        </div>
                        {!data || !data.length ? (
                            <p className={'px-4 py-8 text-center text-sm text-muted'}>
                                {!data ? 'Memuat...' : 'Belum ada SSH Key untuk akun ini.'}
                            </p>
                        ) : (
                            <div className={'divide-y border-t border-line'} style={{ borderColor: 'var(--border)' }}>
                                {data.map((key) => (
                                    <div
                                        key={key.fingerprint}
                                        className={'flex items-center gap-3 px-4 py-3 hover:bg-surface2 transition-colors'}
                                    >
                                        <div className={'w-8 h-8 rounded-lg grid place-items-center shrink-0 border border-line bg-surface2 text-muted'}>
                                            <Icon name={'key-round'} size={14} />
                                        </div>
                                        <div className={'flex-1 min-w-0'}>
                                            <p className={'text-sm font-medium text-ink truncate'}>{key.name}</p>
                                            <p className={'text-xs mt-0.5 mono text-muted truncate'}>
                                                SHA256:{key.fingerprint}
                                            </p>
                                            <p className={'text-[11px] mt-0.5 text-muted'}>
                                                Ditambahkan: {format(key.createdAt, 'MMM do, yyyy HH:mm')}
                                            </p>
                                        </div>
                                        <DeleteSSHKeyButton name={key.name} fingerprint={key.fingerprint} />
                                    </div>
                                ))}
                            </div>
                        )}
                    </Card>
                </div>
            </div>
        </PageContentBlock>
    );
};
