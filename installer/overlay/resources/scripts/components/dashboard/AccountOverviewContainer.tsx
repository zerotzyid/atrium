import * as React from 'react';
import UpdatePasswordForm from '@/components/dashboard/forms/UpdatePasswordForm';
import UpdateEmailAddressForm from '@/components/dashboard/forms/UpdateEmailAddressForm';
import ConfigureTwoFactorForm from '@/components/dashboard/forms/ConfigureTwoFactorForm';
import PageContentBlock from '@/components/elements/PageContentBlock';
import MessageBox from '@/components/MessageBox';
import FlashMessageRender from '@/components/FlashMessageRender';
import { useLocation } from 'react-router-dom';

export default () => {
    const { state } = useLocation<undefined | { twoFactorRedirect?: boolean }>();

    return (
        <PageContentBlock title={'Account'}>
            {state?.twoFactorRedirect && (
                <MessageBox title={'2-Factor Required'} type={'error'}>
                    Your account must have two-factor authentication enabled in order to continue.
                </MessageBox>
            )}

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
                        Akun
                    </span>
                    <h1 className='text-2xl font-semibold tracking-tight mt-2 text-[var(--text)]'>Pengaturan akun</h1>
                    <p className='text-[var(--text-muted)]'>Profil, keamanan, dan preferensi.</p>
                </div>

                <div className='grid lg:grid-cols-3 gap-3'>
                    <div
                        className='rounded-xl border p-5'
                        style={{ background: 'var(--surface)', borderColor: 'var(--border)' }}
                    >
                        <div className='text-[11px] tracking-[0.08em] uppercase text-[var(--text-muted)] mb-3'>
                            Profil
                        </div>
                        <FlashMessageRender byKey={'account:email'} css={{ marginBottom: '1rem' } as any} />
                        <UpdateEmailAddressForm />
                    </div>
                    <div
                        className='rounded-xl border p-5'
                        style={{ background: 'var(--surface)', borderColor: 'var(--border)' }}
                    >
                        <div className='text-[11px] tracking-[0.08em] uppercase text-[var(--text-muted)] mb-3'>
                            Ganti password
                        </div>
                        <FlashMessageRender byKey={'account:password'} css={{ marginBottom: '1rem' } as any} />
                        <UpdatePasswordForm />
                    </div>
                    <div
                        className='rounded-xl border p-5'
                        style={{ background: 'var(--surface)', borderColor: 'var(--border)' }}
                    >
                        <div className='text-[11px] tracking-[0.08em] uppercase text-[var(--text-muted)] mb-3'>
                            Autentikasi dua langkah
                        </div>
                        <ConfigureTwoFactorForm />
                    </div>
                </div>
            </div>
        </PageContentBlock>
    );
};
