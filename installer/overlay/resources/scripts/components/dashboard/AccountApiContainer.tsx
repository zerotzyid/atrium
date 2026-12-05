import React, { useEffect, useState } from 'react';
import CreateApiKeyForm from '@/components/dashboard/forms/CreateApiKeyForm';
import getApiKeys, { ApiKey } from '@/api/account/getApiKeys';
import { FontAwesomeIcon } from '@fortawesome/react-fontawesome';
import { faKey, faTrashAlt } from '@fortawesome/free-solid-svg-icons';
import deleteApiKey from '@/api/account/deleteApiKey';
import FlashMessageRender from '@/components/FlashMessageRender';
import { format } from 'date-fns';
import PageContentBlock from '@/components/elements/PageContentBlock';
import { Dialog } from '@/components/elements/dialog';
import { useFlashKey } from '@/plugins/useFlash';
import Code from '@/components/elements/Code';
import SpinnerOverlay from '@/components/elements/SpinnerOverlay';

export default () => {
    const [deleteIdentifier, setDeleteIdentifier] = useState('');
    const [keys, setKeys] = useState<ApiKey[]>([]);
    const [loading, setLoading] = useState(true);
    const { clearAndAddHttpError } = useFlashKey('account');

    useEffect(() => {
        getApiKeys()
            .then((keys) => setKeys(keys))
            .then(() => setLoading(false))
            .catch((error) => clearAndAddHttpError(error));
    }, []);

    const doDeletion = (identifier: string) => {
        setLoading(true);

        clearAndAddHttpError();
        deleteApiKey(identifier)
            .then(() => setKeys((s) => [...(s || []).filter((key) => key.identifier !== identifier)]))
            .catch((error) => clearAndAddHttpError(error))
            .then(() => {
                setLoading(false);
                setDeleteIdentifier('');
            });
    };

    return (
        <PageContentBlock title={'API Keys'}>
            <FlashMessageRender byKey={'account'} />
            <div className='space-y-5'>
                <div className='mb-2'>
                    <span
                        className='inline-flex items-center gap-2 text-[11px] px-2 py-1 rounded-full border'
                        style={{
                            borderColor: 'var(--border)',
                            background: 'var(--surface-2)',
                            color: 'var(--text-muted)',
                        }}
                    >
                        Akses
                    </span>
                    <h1 className='text-2xl font-semibold tracking-tight mt-2 text-[var(--text)]'>API Keys</h1>
                    <p className='text-[var(--text-muted)]'>
                        Kunci hanya ditampilkan sekali saat dibuat. Simpan di tempat aman.
                    </p>
                </div>

                <div className='grid lg:grid-cols-5 gap-3'>
                    <div
                        className='rounded-xl border p-5 lg:col-span-2'
                        style={{ background: 'var(--surface)', borderColor: 'var(--border)' }}
                    >
                        <div className='text-[11px] tracking-[0.08em] uppercase text-[var(--text-muted)] mb-3'>
                            Buat kunci baru
                        </div>
                        <CreateApiKeyForm onKeyCreated={(key) => setKeys((s) => [...s!, key])} />
                    </div>

                    <div
                        className='rounded-xl border lg:col-span-3 overflow-hidden relative'
                        style={{ background: 'var(--surface)', borderColor: 'var(--border)' }}
                    >
                        <SpinnerOverlay visible={loading} />
                        <Dialog.Confirm
                            title={'Delete API Key'}
                            confirm={'Delete Key'}
                            open={!!deleteIdentifier}
                            onClose={() => setDeleteIdentifier('')}
                            onConfirmed={() => doDeletion(deleteIdentifier)}
                        >
                            All requests using the <Code>{deleteIdentifier}</Code> key will be invalidated.
                        </Dialog.Confirm>
                        <div className='p-4 pb-2 text-[11px] tracking-[0.08em] uppercase text-[var(--text-muted)]'>
                            Daftar kunci
                        </div>
                        {keys.length === 0 ? (
                            <p className='px-4 py-8 text-center text-sm text-[var(--text-muted)]'>
                                {loading ? 'Memuat...' : 'Belum ada API key untuk akun ini.'}
                            </p>
                        ) : (
                            <div className='divide-y' style={{ borderColor: 'var(--border)' }}>
                                {keys.map((key) => (
                                    <div
                                        key={key.identifier}
                                        className='flex items-center gap-3 px-4 py-3'
                                        style={{ borderColor: 'var(--border)' }}
                                    >
                                        <div
                                            className='w-8 h-8 rounded-lg grid place-items-center shrink-0'
                                            style={{
                                                background: 'var(--surface-2)',
                                                border: '1px solid var(--border)',
                                            }}
                                        >
                                            <FontAwesomeIcon
                                                icon={faKey}
                                                className='text-[var(--text-muted)] text-sm'
                                            />
                                        </div>
                                        <div className='flex-1 min-w-0'>
                                            <p className='text-sm text-[var(--text)] truncate'>{key.description}</p>
                                            <p className='text-xs text-[var(--text-muted)]'>
                                                Terakhir dipakai:{' '}
                                                {key.lastUsedAt
                                                    ? format(key.lastUsedAt, 'MMM do, yyyy HH:mm')
                                                    : 'Belum pernah'}
                                            </p>
                                        </div>
                                        <code
                                            className='hidden md:block font-mono text-xs px-2 py-1 rounded'
                                            style={{ background: 'var(--surface-2)', color: 'var(--text)' }}
                                        >
                                            {key.identifier}
                                        </code>
                                        <button
                                            className='ml-2 w-8 h-8 grid place-items-center rounded-lg border transition-colors'
                                            style={{
                                                borderColor: 'var(--border)',
                                                background: 'var(--surface-2)',
                                                color: 'var(--text-muted)',
                                            }}
                                            onClick={() => setDeleteIdentifier(key.identifier)}
                                            aria-label='Hapus API key'
                                        >
                                            <FontAwesomeIcon
                                                icon={faTrashAlt}
                                                className='text-xs hover:text-[var(--danger)]'
                                            />
                                        </button>
                                    </div>
                                ))}
                            </div>
                        )}
                    </div>
                </div>
            </div>
        </PageContentBlock>
    );
};
