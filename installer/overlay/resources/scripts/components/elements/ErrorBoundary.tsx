import React from 'react';
import tw from 'twin.macro';
import Icon from '@/components/elements/Icon';
import { faExclamationTriangle } from '@fortawesome/free-solid-svg-icons';

interface State {
    hasError: boolean;
    message?: string;
}

// eslint-disable-next-line @typescript-eslint/ban-types
class ErrorBoundary extends React.Component<{}, State> {
    state: State = {
        hasError: false,
    };

    static getDerivedStateFromError(error: Error) {
        return { hasError: true, message: error?.message || String(error) };
    }

    componentDidCatch(error: Error) {
        console.error(error);
    }

    render() {
        return this.state.hasError ? (
            <div css={tw`flex items-center justify-center w-full my-4`}>
                <div css={tw`flex items-start bg-neutral-900 rounded p-3 text-red-500 max-w-full`}>
                    <Icon icon={faExclamationTriangle} css={tw`h-4 w-auto mr-2 mt-0.5`} />
                    <p css={tw`text-sm text-neutral-100 break-words`}>
                        An error was encountered by the application while rendering this view. Try refreshing the page.
                        {this.state.message && (
                            <span css={tw`block mt-1 text-xs text-red-400 font-mono`}>{this.state.message}</span>
                        )}
                    </p>
                </div>
            </div>
        ) : (
            this.props.children
        );
    }
}

export default ErrorBoundary;
