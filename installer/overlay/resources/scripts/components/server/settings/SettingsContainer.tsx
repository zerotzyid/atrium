import React from 'react';
import { ServerContext } from '@/state/server';
import { useStoreState } from 'easy-peasy';
import RenameServerBox from '@/components/server/settings/RenameServerBox';
import FlashMessageRender from '@/components/FlashMessageRender';
import Can from '@/components/elements/Can';
import ReinstallServerBox from '@/components/server/settings/ReinstallServerBox';
import ServerContentBlock from '@/components/elements/ServerContentBlock';
import isEqual from 'react-fast-compare';
import CopyOnClick from '@/components/elements/CopyOnClick';
import { ip } from '@/lib/formatters';
import { Button } from '@/components/elements/button/index';
import { Card, SectionLabel } from '@/components/ui/Card';
import ServerPageHeader from '@/components/server/ServerPageHeader';
import AutoOrderCard from '@/components/server/settings/AutoOrderCard';

export default () => {
    const username = useStoreState((state) => state.user.data!.username);
    const id = ServerContext.useStoreState((state) => state.server.data!.id);
    const uuid = ServerContext.useStoreState((state) => state.server.data!.uuid);
    const node = ServerContext.useStoreState((state) => state.server.data!.node);
    const sftp = ServerContext.useStoreState((state) => state.server.data!.sftpDetails, isEqual);

    return (
        <ServerContentBlock title={'Settings'}>
            <ServerPageHeader
                chip={'Pengaturan'}
                title={'Pengaturan'}
                description={'Detail koneksi SFTP, informasi debug, dan pengaturan server.'}
            />
            <FlashMessageRender byKey={'settings'} className={'mb-4'} />
            <div className={'grid lg:grid-cols-2 gap-3'}>
                <div className={'space-y-3'}>
                    <Can action={'file.sftp'}>
                        <Card className={'p-5'}>
                            <SectionLabel className={'mb-3'}>Detail SFTP</SectionLabel>
                            <div className={'space-y-2 text-sm'}>
                                <div className={'flex justify-between gap-3'}>
                                    <span className={'text-muted'}>Alamat</span>
                                    <CopyOnClick text={`sftp://${ip(sftp.ip)}:${sftp.port}`}>
                                        <span className={'mono text-ink break-all'}>
                                            {ip(sftp.ip)}:{sftp.port}
                                        </span>
                                    </CopyOnClick>
                                </div>
                                <div className={'flex justify-between gap-3'}>
                                    <span className={'text-muted'}>Username</span>
                                    <CopyOnClick text={`${username}.${id}`}>
                                        <span className={'mono text-ink'}>{`${username}.${id}`}</span>
                                    </CopyOnClick>
                                </div>
                                <div className={'flex justify-between gap-3'}>
                                    <span className={'text-muted'}>Node</span>
                                    <span className={'text-ink'}>{node}</span>
                                </div>
                            </div>
                            <p className={'mt-3 text-xs text-muted'}>
                                Password SFTP sama dengan password yang Anda gunakan untuk masuk panel.
                            </p>
                            <a href={`sftp://${username}.${id}@${ip(sftp.ip)}:${sftp.port}`} className={'block mt-4'}>
                                <Button.Text variant={Button.Variants.Secondary}>Buka klien SFTP</Button.Text>
                            </a>
                        </Card>
                    </Can>
                    <Card className={'p-5'}>
                        <SectionLabel className={'mb-3'}>Debug</SectionLabel>
                        <div className={'space-y-2 text-sm'}>
                            <div className={'flex justify-between gap-3'}>
                                <span className={'text-muted'}>Server UUID</span>
                                <CopyOnClick text={uuid}>
                                    <span className={'mono text-ink break-all'}>{uuid}</span>
                                </CopyOnClick>
                            </div>
                        </div>
                    </Card>
                </div>
                <div className={'space-y-3'}>
                    <AutoOrderCard />
                    <Can action={'settings.rename'}>
                        <RenameServerBox />
                    </Can>
                    <Can action={'settings.reinstall'}>
                        <ReinstallServerBox />
                    </Can>
                </div>
            </div>
        </ServerContentBlock>
    );
};