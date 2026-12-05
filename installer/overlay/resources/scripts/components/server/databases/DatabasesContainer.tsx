import React, { useEffect, useState } from 'react';
import getServerDatabases from '@/api/server/databases/getServerDatabases';
import { ServerContext } from '@/state/server';
import { httpErrorToHuman } from '@/api/http';
import FlashMessageRender from '@/components/FlashMessageRender';
import DatabaseRow from '@/components/server/databases/DatabaseRow';
import Spinner from '@/components/elements/Spinner';
import CreateDatabaseButton from '@/components/server/databases/CreateDatabaseButton';
import Can from '@/components/elements/Can';
import useFlash from '@/plugins/useFlash';
import Fade from '@/components/elements/Fade';
import ServerContentBlock from '@/components/elements/ServerContentBlock';
import { Card } from '@/components/ui/Card';
import ServerPageHeader from '@/components/server/ServerPageHeader';
import { useDeepMemoize } from '@/plugins/useDeepMemoize';

export default () => {
    const uuid = ServerContext.useStoreState((state) => state.server.data!.uuid);
    const databaseLimit = ServerContext.useStoreState((state) => state.server.data!.featureLimits.databases);

    const { addError, clearFlashes } = useFlash();
    const [loading, setLoading] = useState(true);

    const databases = useDeepMemoize(ServerContext.useStoreState((state) => state.databases.data));
    const setDatabases = ServerContext.useStoreActions((state) => state.databases.setDatabases);

    useEffect(() => {
        setLoading(!databases.length);
        clearFlashes('databases');

        getServerDatabases(uuid)
            .then((databases) => setDatabases(databases))
            .catch((error) => {
                console.error(error);
                addError({ key: 'databases', message: httpErrorToHuman(error) });
            })
            .then(() => setLoading(false));
    }, []);

    return (
        <ServerContentBlock title={'Databases'}>
            <ServerPageHeader
                chip={'Database'}
                title={'Database'}
                description={'Kelola database MySQL untuk server ini.'}
                actions={
                    databaseLimit > 0 ? (
                        <Can action={'database.create'}>
                            {databaseLimit !== databases.length && <CreateDatabaseButton />}
                        </Can>
                    ) : undefined
                }
            />
            <FlashMessageRender byKey={'databases'} className={'mb-4'} />
            {!databases.length && loading ? (
                <Spinner size={'large'} centered />
            ) : (
                <Fade timeout={150}>
                    {databases.length > 0 ? (
                        <Card className={'overflow-hidden'}>
                            {databases.map((database) => (
                                <DatabaseRow key={database.id} database={database} />
                            ))}
                        </Card>
                    ) : (
                        <Card className={'p-8 text-center text-sm text-muted'}>
                            {databaseLimit > 0
                                ? 'Belum ada database untuk server ini.'
                                : 'Database tidak dapat dibuat untuk server ini.'}
                        </Card>
                    )}
                </Fade>
            )}
        </ServerContentBlock>
    );
};