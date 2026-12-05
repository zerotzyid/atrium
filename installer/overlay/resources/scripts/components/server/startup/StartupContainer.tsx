import React, { useCallback, useEffect, useState } from 'react';
import tw from 'twin.macro';
import VariableBox from '@/components/server/startup/VariableBox';
import ServerContentBlock from '@/components/elements/ServerContentBlock';
import getServerStartup from '@/api/swr/getServerStartup';
import Spinner from '@/components/elements/Spinner';
import { ServerError } from '@/components/elements/ScreenBlock';
import { httpErrorToHuman } from '@/api/http';
import { ServerContext } from '@/state/server';
import { useDeepCompareEffect } from '@/plugins/useDeepCompareEffect';
import Select from '@/components/elements/Select';
import isEqual from 'react-fast-compare';
import Input from '@/components/elements/Input';
import setSelectedDockerImage from '@/api/server/setSelectedDockerImage';
import InputSpinner from '@/components/elements/InputSpinner';
import useFlash from '@/plugins/useFlash';
import { Card, SectionLabel } from '@/components/ui/Card';
import ServerPageHeader from '@/components/server/ServerPageHeader';

const StartupContainer = () => {
    const [loading, setLoading] = useState(false);
    const { clearFlashes, clearAndAddHttpError } = useFlash();

    const uuid = ServerContext.useStoreState((state) => state.server.data!.uuid);
    const variables = ServerContext.useStoreState(
        ({ server }) => ({
            variables: server.data!.variables,
            invocation: server.data!.invocation,
            dockerImage: server.data!.dockerImage,
        }),
        isEqual
    );

    const { data, error, isValidating, mutate } = getServerStartup(uuid, {
        ...variables,
        dockerImages: { [variables.dockerImage]: variables.dockerImage },
    });

    const setServerFromState = ServerContext.useStoreActions((actions) => actions.server.setServerFromState);
    const isCustomImage =
        data &&
        !Object.values(data.dockerImages)
            .map((v) => v.toLowerCase())
            .includes(variables.dockerImage.toLowerCase());

    useEffect(() => {
        // Since we're passing in initial data this will not trigger on mount automatically. We
        // want to always fetch fresh information from the API however when we're loading the startup
        // information.
        mutate();
    }, []);

    useDeepCompareEffect(() => {
        if (!data) return;

        setServerFromState((s) => ({
            ...s,
            invocation: data.invocation,
            variables: data.variables,
        }));
    }, [data]);

    const updateSelectedDockerImage = useCallback(
        (v: React.ChangeEvent<HTMLSelectElement>) => {
            setLoading(true);
            clearFlashes('startup:image');

            const image = v.currentTarget.value;
            setSelectedDockerImage(uuid, image)
                .then(() => setServerFromState((s) => ({ ...s, dockerImage: image })))
                .catch((error) => {
                    clearAndAddHttpError({ key: 'startup:image', error });
                })
                .then(() => setLoading(false));
        },
        [uuid]
    );

    return !data ? (
        !error || (error && isValidating) ? (
            <Spinner centered size={Spinner.Size.LARGE} />
        ) : (
            <ServerError title={'Oops!'} message={httpErrorToHuman(error)} onRetry={() => mutate()} />
        )
    ) : (
        <ServerContentBlock title={'Startup Settings'} showFlashKey={'startup:image'}>
            <ServerPageHeader
                chip={'Startup'}
                title={'Startup'}
                description={'Perintah dan variabel yang digunakan saat server dijalankan.'}
            />
            <div className={'grid lg:grid-cols-3 gap-3'}>
                <Card className={'p-5 lg:col-span-2'}>
                    <SectionLabel className={'mb-2'}>Startup command</SectionLabel>
                    <p className={'mono text-xs p-3 rounded-lg bg-surface2 text-ink break-all'}>{data.invocation}</p>
                </Card>
                <Card className={'p-5'}>
                    <SectionLabel className={'mb-3'}>Docker image</SectionLabel>
                    {Object.keys(data.dockerImages).length > 1 && !isCustomImage ? (
                        <InputSpinner visible={loading}>
                            <Select
                                disabled={Object.keys(data.dockerImages).length < 2}
                                onChange={updateSelectedDockerImage}
                                defaultValue={variables.dockerImage}
                            >
                                {Object.keys(data.dockerImages).map((key) => (
                                    <option key={data.dockerImages[key]} value={data.dockerImages[key]}>
                                        {key}
                                    </option>
                                ))}
                            </Select>
                        </InputSpinner>
                    ) : (
                        <Input disabled readOnly value={variables.dockerImage} />
                    )}
                    {isCustomImage && (
                        <p className={'mt-2 text-xs text-muted'}>
                            Docker image server ini diatur manual oleh administrator.
                        </p>
                    )}
                </Card>
            </div>
            <h3 className={'mt-6 mb-3 text-2xl font-semibold tracking-tight text-ink'}>Variables</h3>
            <div className={'grid gap-3 md:grid-cols-2'}>
                {data.variables.map((variable) => (
                    <VariableBox key={variable.envVariable} variable={variable} />
                ))}
            </div>
        </ServerContentBlock>
    );
};

export default StartupContainer;