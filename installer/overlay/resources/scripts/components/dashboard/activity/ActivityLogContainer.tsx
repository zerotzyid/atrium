import React, { useEffect, useState } from 'react';
import { ActivityLogFilters, useActivityLogs } from '@/api/account/activity';
import { useFlashKey } from '@/plugins/useFlash';
import PageContentBlock from '@/components/elements/PageContentBlock';
import FlashMessageRender from '@/components/FlashMessageRender';
import { Link } from 'react-router-dom';
import PaginationFooter from '@/components/elements/table/PaginationFooter';
import { DesktopComputerIcon, XCircleIcon } from '@heroicons/react/solid';
import Spinner from '@/components/elements/Spinner';
import { styles as btnStyles } from '@/components/elements/button/index';
import classNames from 'classnames';
import ActivityLogEntry from '@/components/elements/activity/ActivityLogEntry';
import Tooltip from '@/components/elements/tooltip/Tooltip';
import useLocationHash from '@/plugins/useLocationHash';

import PageHeader from '@/components/ui/PageHeader';
import { Card } from '@/components/ui/Card';

export default () => {
    const { hash } = useLocationHash();
    const { clearAndAddHttpError } = useFlashKey('account');
    const [filters, setFilters] = useState<ActivityLogFilters>({ page: 1, sorts: { timestamp: -1 } });
    const { data, isValidating, error } = useActivityLogs(filters, {
        revalidateOnMount: true,
        revalidateOnFocus: false,
    });

    useEffect(() => {
        setFilters((value) => ({ ...value, filters: { ip: hash.ip, event: hash.event } }));
    }, [hash]);

    useEffect(() => {
        clearAndAddHttpError(error);
    }, [error]);

    return (
        <PageContentBlock title={'Account Activity Log'}>
            <FlashMessageRender byKey={'account'} />
            <div className={'space-y-4'}>
                <PageHeader
                    chip={'Keamanan'}
                    title={'Aktivitas Akun'}
                    description={'Riwayat login dan perubahan pada akun Anda.'}
                    actions={
                        (filters.filters?.event || filters.filters?.ip) ? (
                            <Link
                                to={'#'}
                                className={classNames(btnStyles.button, btnStyles.text, 'w-full sm:w-auto')}
                                onClick={() => setFilters((value) => ({ ...value, filters: {} }))}
                            >
                                Clear Filters <XCircleIcon className={'w-4 h-4 ml-2'} />
                            </Link>
                        ) : undefined
                    }
                />
                {!data && isValidating ? (
                    <Spinner centered />
                ) : (
                    <Card className={'overflow-hidden'}>
                        {data?.items.map((activity) => (
                            <ActivityLogEntry key={activity.id} activity={activity}>
                                {typeof activity.properties.useragent === 'string' && (
                                    <Tooltip content={activity.properties.useragent} placement={'top'}>
                                        <span>
                                            <DesktopComputerIcon />
                                        </span>
                                    </Tooltip>
                                )}
                            </ActivityLogEntry>
                        ))}
                    </Card>
                )}
                {data && (
                    <PaginationFooter
                        pagination={data.pagination}
                        onPageSelect={(page) => setFilters((value) => ({ ...value, page }))}
                    />
                )}
            </div>
        </PageContentBlock>
    );
};
