import React from 'react';

type TextareaProps = React.TextareaHTMLAttributes<HTMLTextAreaElement>;

const Textarea = React.forwardRef<HTMLTextAreaElement, TextareaProps>(({ className = '', rows = 4, ...props }, ref) => (
    <textarea
        ref={ref}
        rows={rows}
        className={`w-full rounded-lg border border-line bg-surface2 px-3 py-2 text-sm text-ink placeholder:text-muted outline-none transition-colors focus:border-muted disabled:opacity-50 ${className}`}
        {...props}
    />
));

Textarea.displayName = 'Textarea';

export default Textarea;