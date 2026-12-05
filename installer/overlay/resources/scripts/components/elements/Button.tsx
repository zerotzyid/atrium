import React from 'react';
import styled, { css } from 'styled-components/macro';
import tw from 'twin.macro';
import Spinner from '@/components/elements/Spinner';

interface Props {
    isLoading?: boolean;
    size?: 'xsmall' | 'small' | 'large' | 'xlarge';
    color?: 'green' | 'red' | 'primary' | 'grey';
    isSecondary?: boolean;
}

const ButtonStyle = styled.button<Omit<Props, 'isLoading'>>`
    ${tw`relative inline-flex items-center justify-center gap-1.5 rounded-lg border text-sm font-medium transition-all duration-150`};
    ${tw`bg-surface2 border-line text-ink`};

    &:hover:not(:disabled) {
        border-color: var(--text-muted);
    }

    ${(props) =>
        ((!props.isSecondary && !props.color) || props.color === 'primary') &&
        css<Props>`
            ${tw`bg-accent border-accent text-accentink`};

            &:hover:not(:disabled) {
                opacity: 0.88;
                border-color: var(--accent);
            }
        `};

    ${(props) =>
        props.color === 'grey' &&
        css`
            ${tw`bg-surface2 border-line text-ink`};

            &:hover:not(:disabled) {
                ${tw`border-muted`};
            }
        `};

    ${(props) =>
        props.color === 'green' &&
        css<Props>`
            ${tw`bg-surface2 border-line text-ok`};

            &:hover:not(:disabled) {
                border-color: var(--success);
            }
        `};

    ${(props) =>
        props.color === 'red' &&
        css<Props>`
            ${tw`bg-surface2 border-line text-err`};

            &:hover:not(:disabled) {
                border-color: var(--danger);
            }
        `};

    ${(props) => props.size === 'xsmall' && tw`px-2 py-1 text-xs`};
    ${(props) => (!props.size || props.size === 'small') && tw`px-3.5 py-2`};
    ${(props) => props.size === 'large' && tw`p-3.5`};
    ${(props) => props.size === 'xlarge' && tw`p-3.5 w-full`};

    ${(props) =>
        props.isSecondary &&
        css<Props>`
            ${tw`bg-surface2 border-line text-ink`};

            &:hover:not(:disabled) {
                ${tw`border-muted`};
            }
        `};

    &:disabled {
        opacity: 0.55;
        cursor: default;
    }
`;

type ComponentProps = Omit<JSX.IntrinsicElements['button'], 'ref' | keyof Props> & Props;

const Button: React.FC<ComponentProps> = ({ children, isLoading, ...props }) => (
    <ButtonStyle {...props}>
        {isLoading && (
            <div css={tw`flex absolute justify-center items-center w-full h-full left-0 top-0`}>
                <Spinner size={'small'} />
            </div>
        )}
        <span css={isLoading ? tw`text-transparent` : undefined}>{children}</span>
    </ButtonStyle>
);

type LinkProps = Omit<JSX.IntrinsicElements['a'], 'ref' | keyof Props> & Props;

const LinkButton: React.FC<LinkProps> = (props) => <ButtonStyle as={'a'} {...props} />;

export { LinkButton, ButtonStyle };
export default Button;
