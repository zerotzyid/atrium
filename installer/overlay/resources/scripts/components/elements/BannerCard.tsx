import React from 'react';
import tw from 'twin.macro';

interface BannerCardProps {
    eyebrow?: string;
    title: string;
    description?: string;
    children?: React.ReactNode;
    className?: string;
}

const BannerCard: React.FC<BannerCardProps> = ({ eyebrow, title, description, children, className }) => {
    return (
        <div
            className={className}
            css={tw`relative mb-6 overflow-hidden rounded-2xl border border-neutral-800 bg-neutral-900/70 p-6 shadow-sm sm:p-8`}
        >
            <div
                css={tw`pointer-events-none absolute inset-0 bg-gradient-to-br from-neutral-800/40 via-neutral-900/0 to-neutral-900/0`}
            />
            <div
                css={tw`pointer-events-none absolute -right-12 -top-12 h-40 w-40 rounded-full bg-neutral-700/10 blur-3xl`}
            />
            <div css={tw`relative flex flex-col gap-6 sm:flex-row sm:items-center sm:justify-between`}>
                <div css={tw`max-w-2xl`}>
                    {eyebrow && (
                        <span
                            css={tw`inline-flex items-center gap-2 rounded-full border border-neutral-700/80 bg-neutral-900/80 px-3 py-1 text-[11px] font-medium uppercase tracking-[0.16em] text-neutral-400`}
                        >
                            <span css={tw`h-1.5 w-1.5 rounded-full bg-neutral-300`} />
                            {eyebrow}
                        </span>
                    )}
                    <h1 css={tw`mt-3 text-2xl font-semibold tracking-tight text-neutral-100 sm:text-3xl`}>{title}</h1>
                    {description && <p css={tw`mt-2 text-sm leading-relaxed text-neutral-400`}>{description}</p>}
                </div>
                {children && <div css={tw`flex flex-shrink-0 flex-col gap-3 sm:items-end`}>{children}</div>}
            </div>
        </div>
    );
};

export default BannerCard;
