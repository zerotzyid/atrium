import styled from 'styled-components/macro';

const SubNavigation = styled.div`
    width: 100%;
    background: color-mix(in srgb, var(--surface) 60%, transparent);
    border-bottom: 1px solid var(--border);
    overflow-x: auto;

& > div {
            display: flex;
            align-items: center;
            font-size: 13px;
            margin: 0 auto;
            padding: 0 0.5rem;
            max-width: 1200px;

            & > a,
            & > div {
                display: inline-block;
                padding: 10px 14px;
                color: var(--text-muted);
                text-decoration: none;
                white-space: nowrap;
                border-bottom: 2px solid transparent;
                transition: all 0.15s;

                &:not(:first-of-type) {
                    margin-left: 0.25rem;
                }

                &:hover {
                    color: var(--text);
                }

                &:active,
                &.active {
                    color: var(--text);
                    border-bottom-color: var(--text);
                }
            }
        }
`;

export default SubNavigation;
