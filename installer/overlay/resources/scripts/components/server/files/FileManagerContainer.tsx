import React, { useEffect } from 'react';
import { httpErrorToHuman } from '@/api/http';
import { CSSTransition } from 'react-transition-group';
import Spinner from '@/components/elements/Spinner';
import FileObjectRow from '@/components/server/files/FileObjectRow';
import FileManagerBreadcrumbs from '@/components/server/files/FileManagerBreadcrumbs';
import { FileObject } from '@/api/server/files/loadDirectory';
import NewDirectoryButton from '@/components/server/files/NewDirectoryButton';
import { NavLink, useLocation } from 'react-router-dom';
import Can from '@/components/elements/Can';
import { ServerError } from '@/components/elements/ScreenBlock';
import { Button } from '@/components/elements/button/index';
import { ServerContext } from '@/state/server';
import useFileManagerSwr from '@/plugins/useFileManagerSwr';
import FileManagerStatus from '@/components/server/files/FileManagerStatus';
import MassActionsBar from '@/components/server/files/MassActionsBar';
import UploadButton from '@/components/server/files/UploadButton';
import ServerContentBlock from '@/components/elements/ServerContentBlock';
import { useStoreActions } from '@/state/hooks';
import ErrorBoundary from '@/components/elements/ErrorBoundary';
import { FileActionCheckbox } from '@/components/server/files/SelectFileCheckbox';
import { hashToPath } from '@/helpers';
import { Card } from '@/components/ui/Card';
import ServerPageHeader from '@/components/server/ServerPageHeader';

const sortFiles = (files: FileObject[]): FileObject[] => {
    const sortedFiles = files
        .sort((a, b) => a.name.localeCompare(b.name))
        .sort((a, b) => (a.isFile === b.isFile ? 0 : a.isFile ? 1 : -1));
    return sortedFiles.filter((file, index) => index === 0 || file.name !== sortedFiles[index - 1].name);
};

export default () => {
    const id = ServerContext.useStoreState((state) => state.server.data!.id);
    const { hash } = useLocation();
    const { data: files, error, mutate } = useFileManagerSwr();
    const directory = ServerContext.useStoreState((state) => state.files.directory);
    const clearFlashes = useStoreActions((actions) => actions.flashes.clearFlashes);
    const setDirectory = ServerContext.useStoreActions((actions) => actions.files.setDirectory);

    const setSelectedFiles = ServerContext.useStoreActions((actions) => actions.files.setSelectedFiles);
    const selectedFilesLength = ServerContext.useStoreState((state) => state.files.selectedFiles.length);

    useEffect(() => {
        clearFlashes('files');
        setSelectedFiles([]);
        setDirectory(hashToPath(hash));
    }, [hash]);

    useEffect(() => {
        mutate();
    }, [directory]);

    const onSelectAllClick = (e: React.ChangeEvent<HTMLInputElement>) => {
        setSelectedFiles(e.currentTarget.checked ? files?.map((file) => file.name) || [] : []);
    };

    if (error) {
        return <ServerError message={httpErrorToHuman(error)} onRetry={() => mutate()} />;
    }

    return (
        <ServerContentBlock title={'File Manager'} showFlashKey={'files'}>
            <ErrorBoundary>
                <ServerPageHeader
                    chip={'File manager'}
                    title={'Files'}
                    description={'Kelola berkas dan folder server Anda.'}
                    actions={
                        <Can action={'file.create'}>
                            <div className={'flex flex-wrap gap-2'}>
                                <NewDirectoryButton />
                                <UploadButton />
                                <NavLink to={`/server/${id}/files/new${window.location.hash}`}>
                                    <Button variant={Button.Variants.Secondary}>Berkas baru</Button>
                                </NavLink>
                            </div>
                        </Can>
                    }
                />
                {!files ? (
                    <Spinner size={'large'} centered />
                ) : (
                    <Card className={'overflow-hidden'}>
                        <div
                            className={
                                'flex flex-wrap-reverse md:flex-nowrap items-center gap-3 pr-4 py-3 border-b border-line'
                            }
                        >
                            <FileManagerBreadcrumbs
                                renderLeft={
                                    <FileActionCheckbox
                                        type={'checkbox'}
                                        checked={selectedFilesLength === (files?.length === 0 ? -1 : files?.length)}
                                        onChange={onSelectAllClick}
                                    />
                                }
                            />
                            <FileManagerStatus />
                        </div>
                        {files.length === 0 ? (
                            <p className={'p-8 text-center text-sm text-muted'}>Direktori ini kosong.</p>
                        ) : (
                            <CSSTransition classNames={'fade'} timeout={150} appear in>
                                <div>
                                    <div className={'flex items-center py-2 text-[11px] tracking-[0.08em] uppercase text-muted border-t border-line bg-surface'}>
                                        <div className={'w-10 shrink-0'} />
                                        <div className={'flex-1 min-w-0 px-3 sm:px-4'}>Nama</div>
                                        <div className={'w-24 text-right hidden sm:block shrink-0'}>Ukuran</div>
                                        <div className={'w-36 text-right hidden md:block shrink-0 ml-4'}>Diubah</div>
                                        <div className={'w-10 shrink-0 mr-3 sm:mr-4'} />
                                    </div>
                                    {sortFiles(files.slice(0, 250)).map((file) => (
                                        <FileObjectRow key={file.key} file={file} />
                                    ))}
                                    <MassActionsBar />
                                </div>
                            </CSSTransition>
                        )}
                    </Card>
                )}
            </ErrorBoundary>
        </ServerContentBlock>
    );
};