import React, { useEffect, useState } from 'react';
import getServerSchedules from '@/api/server/schedules/getServerSchedules';
import { ServerContext } from '@/state/server';
import Spinner from '@/components/elements/Spinner';
import { useHistory, useRouteMatch } from 'react-router-dom';
import FlashMessageRender from '@/components/FlashMessageRender';
import ScheduleRow from '@/components/server/schedules/ScheduleRow';
import { httpErrorToHuman } from '@/api/http';
import EditScheduleModal from '@/components/server/schedules/EditScheduleModal';
import Can from '@/components/elements/Can';
import useFlash from '@/plugins/useFlash';
import GreyRowBox from '@/components/elements/GreyRowBox';
import { Button } from '@/components/elements/button/index';
import ServerContentBlock from '@/components/elements/ServerContentBlock';
import { Card } from '@/components/ui/Card';
import ServerPageHeader from '@/components/server/ServerPageHeader';

export default () => {
    const match = useRouteMatch();
    const history = useHistory();

    const uuid = ServerContext.useStoreState((state) => state.server.data!.uuid);
    const { clearFlashes, addError } = useFlash();
    const [loading, setLoading] = useState(true);
    const [visible, setVisible] = useState(false);

    const schedules = ServerContext.useStoreState((state) => state.schedules.data);
    const setSchedules = ServerContext.useStoreActions((actions) => actions.schedules.setSchedules);

    useEffect(() => {
        clearFlashes('schedules');
        getServerSchedules(uuid)
            .then((schedules) => setSchedules(schedules))
            .catch((error) => {
                addError({ message: httpErrorToHuman(error), key: 'schedules' });
                console.error(error);
            })
            .then(() => setLoading(false));
    }, []);

    return (
        <ServerContentBlock title={'Schedules'}>
            <ServerPageHeader
                chip={'Otomatisasi'}
                title={'Jadwal'}
                description={'Jalankan tugas secara otomatis pada waktu tertentu.'}
                actions={
                    <Can action={'schedule.create'}>
                        <EditScheduleModal visible={visible} onModalDismissed={() => setVisible(false)} />
                        <Button type={'button'} onClick={() => setVisible(true)}>
                            Jadwal baru
                        </Button>
                    </Can>
                }
            />
            <FlashMessageRender byKey={'schedules'} className={'mb-4'} />
            {!schedules.length && loading ? (
                <Spinner size={'large'} centered />
            ) : schedules.length === 0 ? (
                <Card className={'p-8 text-center text-sm text-muted'}>
                    Belum ada jadwal untuk server ini.
                </Card>
            ) : (
                <Card className={'overflow-hidden'}>
                    {schedules.map((schedule) => (
                        <GreyRowBox
                            $flat
                            as={'a'}
                            key={schedule.id}
                            href={`${match.url}/${schedule.id}`}
                            css={['cursor-pointer flex-wrap']}
                            onClick={(e: any) => {
                                e.preventDefault();
                                history.push(`${match.url}/${schedule.id}`);
                            }}
                        >
                            <ScheduleRow schedule={schedule} />
                        </GreyRowBox>
                    ))}
                </Card>
            )}
        </ServerContentBlock>
    );
};