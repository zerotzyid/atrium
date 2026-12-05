import React from 'react';

type InputProps = React.InputHTMLAttributes<HTMLInputElement>;

const Input = React.forwardRef<HTMLInputElement, InputProps>(({ className = '', ...props }, ref) => (
    <input
        ref={ref}
        className={`flex h-10 w-full rounded-lg border border-line bg-surface2 px-3 py-2 text-sm text-ink placeholder:text-muted outline-none transition-colors focus:border-muted disabled:opacity-50 ${className}`}
        {...props}
    />
));

Input.displayName = 'Input';

export default Input;