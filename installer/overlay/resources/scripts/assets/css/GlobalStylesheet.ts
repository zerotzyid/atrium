import tw from 'twin.macro';
import { createGlobalStyle } from 'styled-components/macro';

export default createGlobalStyle`
    html {
        scroll-padding-top: env(safe-area-inset-top, 0px);
        max-width: 100%;
        overflow-x: clip;
    }

    body {
        width: 100%;
        max-width: 100%;
        margin: 0;
        overflow-x: clip;
        background-color: var(--bg, #09090b);
        background-image:
            linear-gradient(var(--grid, rgba(255,255,255,.035)) 1px, transparent 1px),
            linear-gradient(90deg, var(--grid, rgba(255,255,255,.035)) 1px, transparent 1px);
        background-size: 32px 32px;
        color: var(--text, #f4f4f5);
        font-family: var(--font-sans, Inter, system-ui, sans-serif);
        font-size: 16px;
        letter-spacing: normal;
    }

    h1, h2, h3, h4, h5, h6 {
        ${tw`font-medium tracking-tight font-header`};
    }

    p {
        ${tw`text-ink leading-snug font-sans`};
    }

    .mono {
        font-family: var(--font-mono, ui-monospace, monospace);
    }

    #app {
        width: 100%;
        max-width: 100%;
        min-width: 0;
    }

    .desktop-sidebar { display: none !important; }
    .mobile-bottom-tabs { display: flex !important; }
    .mobile-bottom-tabs::-webkit-scrollbar { display: none; }

    @media (min-width: 860px) {
        .desktop-sidebar { display: flex !important; }
        .mobile-bottom-tabs { display: none !important; }
        .desktop-main-padding { padding-bottom: 1.5rem !important; }
    }

    @media (max-width: 399px) {
        .stats-grid { grid-template-columns: minmax(0, 1fr); }
    }

    /* Bridge old neutral palette to new design tokens so every page matches the standard. */
    .bg-neutral-900, .bg-neutral-900\/60, .bg-neutral-900\/70 { background-color: var(--surface) !important; }
    .bg-neutral-800, .bg-neutral-800\/60 { background-color: var(--surface-2) !important; }
    .bg-neutral-700 { background-color: var(--surface-2) !important; }
    .border-neutral-800, .border-neutral-700 { border-color: var(--border) !important; }
    .text-neutral-100, .text-neutral-200 { color: var(--text) !important; }
    .text-neutral-300, .text-neutral-400, .text-neutral-500 { color: var(--text-muted) !important; }
    .hover\:bg-neutral-900:hover { background-color: var(--surface) !important; }
    .hover\:bg-neutral-800:hover { background-color: var(--surface-2) !important; }
    .hover\:text-neutral-300:hover, .hover\:text-neutral-100:hover { color: var(--text) !important; }
    .ring-neutral-800 { --tw-ring-color: var(--border) !important; }

    form {
        ${tw`m-0`};
    }

    textarea, select, input, button, button:focus, button:focus-visible {
        ${tw`outline-none`};
    }

    input[type=number]::-webkit-outer-spin-button,
    input[type=number]::-webkit-inner-spin-button {
        -webkit-appearance: none !important;
        margin: 0;
    }

    input[type=number] {
        -moz-appearance: textfield !important;
    }

    /* Scroll Bar Style */
    ::-webkit-scrollbar {
        background: none;
        width: 16px;
        height: 16px;
    }

    ::-webkit-scrollbar-thumb {
        border: solid 0 rgb(0 0 0 / 0%);
        border-right-width: 4px;
        border-left-width: 4px;
        -webkit-border-radius: 9px 4px;
        -webkit-box-shadow: inset 0 0 0 1px hsl(211, 10%, 53%), inset 0 0 0 4px hsl(209deg 18% 30%);
    }

    ::-webkit-scrollbar-track-piece {
        margin: 4px 0;
    }

    ::-webkit-scrollbar-thumb:horizontal {
        border-right-width: 0;
        border-left-width: 0;
        border-top-width: 4px;
        border-bottom-width: 4px;
        -webkit-border-radius: 4px 9px;
    }

    ::-webkit-scrollbar-corner {
        background: transparent;
    }
`;
