import styled from 'styled-components/macro';

export default styled.div<{ $hoverable?: boolean; $flat?: boolean }>`
    display: flex;
    align-items: center;
    gap: 0.5rem;
    padding: 1rem;
    color: var(--text);
    transition: background 0.15s, border-color 0.15s;
    overflow: hidden;

    ${(props) =>
        props.$flat
            ? `
        border-radius: 0;
        border: 0;
        border-top: 1px solid var(--border);
        background: transparent;

        &:first-of-type {
            border-top: 0;
        }

        &:hover {
            background: var(--surface-2);
        }
    `
            : `
        border-radius: 12px;
        border: 1px solid var(--border);
        background: var(--surface);

        ${
            props.$hoverable !== false &&
            `
            &:hover {
                background: var(--surface-2);
                border-color: var(--text-muted);
            }
        `
        }
    `};

    & .icon {
        border-radius: 8px;
        width: 2.5rem;
        height: 2.5rem;
        display: flex;
        align-items: center;
        justify-content: center;
        background: var(--surface-2);
        color: var(--text-muted);
        padding: 0.5rem;
    }
`;