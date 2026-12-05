import React, { useEffect, useState } from 'react';
import { ServerContext } from '@/state/server';
import { NavLink, useLocation } from 'react-router-dom';
import { encodePathSegments, hashToPath } from '@/helpers';

interface Props {
    renderLeft?: JSX.Element;
    withinFileEditor?: boolean;
    isNewFile?: boolean;
}

export default ({ renderLeft, withinFileEditor, isNewFile }: Props) => {
    const [file, setFile] = useState<string | null>(null);
    const id = ServerContext.useStoreState((state) => state.server.data!.id);
    const directory = ServerContext.useStoreState((state) => state.files.directory);
    const { hash } = useLocation();

    useEffect(() => {
        const path = hashToPath(hash);

        if (withinFileEditor && !isNewFile) {
            const name = path.split('/').pop() || null;
            setFile(name);
        }
    }, [withinFileEditor, isNewFile, hash]);

    const breadcrumbs = (): { name: string; path?: string }[] =>
        directory
            .split('/')
            .filter((dir) => !!dir)
            .map((dir, index, dirs) => {
                if (!withinFileEditor && index === dirs.length - 1) {
                    return { name: dir };
                }

                return { name: dir, path: `/${dirs.slice(0, index + 1).join('/')}` };
            });

    return (
        <div className="flex flex-1 min-w-0 items-center mono text-sm text-muted overflow-x-auto whitespace-nowrap">
            {renderLeft && <div className="w-10 shrink-0 flex items-center justify-center">{renderLeft}</div>}
            <span className="px-1">/</span>
            <span className="px-1">home</span>
            <span className="px-1">/</span>
            <NavLink
                to={`/server/${id}/files`}
                className={`px-1 no-underline transition-colors ${
                    breadcrumbs().length === 0 && !file ? 'text-ink font-medium' : 'text-muted hover:text-ink'
                }`}
            >
                container
            </NavLink>
            {breadcrumbs().map((crumb, index) => (
                <React.Fragment key={index}>
                    <span className="px-1">/</span>
                    {crumb.path ? (
                        <NavLink
                            to={`/server/${id}/files#${encodePathSegments(crumb.path)}`}
                            className="px-1 no-underline text-muted hover:text-ink transition-colors"
                        >
                            {crumb.name}
                        </NavLink>
                    ) : (
                        <span className="px-1 text-ink font-medium">{crumb.name}</span>
                    )}
                </React.Fragment>
            ))}
            {file && (
                <>
                    <span className="px-1">/</span>
                    <span className="px-1 text-ink font-medium">{file}</span>
                </>
            )}
        </div>
    );
};
