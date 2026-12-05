import React, { forwardRef } from 'react';
import { Form } from 'formik';
import { useStoreState } from 'easy-peasy';
import { ApplicationStore } from '@/state';
import FlashMessageRender from '@/components/FlashMessageRender';
import Icon from '@/components/ui/icons';

type Props = React.DetailedHTMLProps<React.FormHTMLAttributes<HTMLFormElement>, HTMLFormElement> & {
    title?: string;
};

export default forwardRef<HTMLFormElement, Props>(({ title, className, children, ...props }, ref) => {
    const appName = useStoreState((state: ApplicationStore) => state.settings.data?.name || 'Pterodactyl');

    return (
        <div className={`w-full max-w-md mx-auto px-4 ${className || ''}`}>
            <div className="flex items-center justify-center gap-2.5 mb-6">
                <div className="w-9 h-9 rounded-lg grid place-items-center bg-accent text-accentink">
                    <Icon name="hexagon" size={18} />
                </div>
                <span className="text-lg font-semibold tracking-tight text-ink">{appName}</span>
            </div>

            <FlashMessageRender className="mb-3" />

            <Form {...props} ref={ref}>
                <div className="rounded-xl border border-line bg-surface p-6">
                    {title && (
                        <div className="mb-5">
                            <span className="inline-flex items-center gap-1.5 text-[11px] px-2 py-0.5 rounded-full border border-line bg-surface2 text-muted">
                                Autentikasi
                            </span>
                            <h1 className="text-xl font-semibold tracking-tight text-ink mt-2">{title}</h1>
                        </div>
                    )}
                    {children}
                </div>
            </Form>

            <p className="text-center text-muted text-xs mt-5">
                &copy; 2015 - {new Date().getFullYear()}&nbsp;
                <a
                    rel="noopener nofollow noreferrer"
                    href="https://pterodactyl.io"
                    target="_blank"
                    className="no-underline text-muted hover:text-ink transition-colors"
                >
                    Pterodactyl Software
                </a>
            </p>
        </div>
    );
});
