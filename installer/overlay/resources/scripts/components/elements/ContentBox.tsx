import React from 'react';
import FlashMessageRender from '@/components/FlashMessageRender';
import SpinnerOverlay from '@/components/elements/SpinnerOverlay';

type Props = Readonly<
    React.DetailedHTMLProps<React.HTMLAttributes<HTMLDivElement>, HTMLDivElement> & {
        title?: string;
        borderColor?: string;
        showFlashes?: string | boolean;
        showLoadingOverlay?: boolean;
    }
>;

const ContentBox = ({ title, borderColor, showFlashes, showLoadingOverlay, children, ...props }: Props) => (
    <div {...props}>
        {title && (
            <h2 className='mb-4 px-1 text-lg font-semibold' style={{ color: 'var(--text)' }}>
                {title}
            </h2>
        )}
        {showFlashes && (
            <FlashMessageRender
                byKey={typeof showFlashes === 'string' ? showFlashes : undefined}
                css={{ marginBottom: '1rem' } as any}
            />
        )}
        <div
            className='relative rounded-xl border p-4 shadow-sm'
            style={{
                background: 'var(--surface)',
                borderColor: borderColor ? borderColor : 'var(--border)',
                ...(borderColor ? { borderTopWidth: 4, borderTopColor: borderColor } : {}),
            }}
        >
            <SpinnerOverlay visible={showLoadingOverlay || false} />
            {children}
        </div>
    </div>
);

export default ContentBox;
