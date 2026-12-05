import React from 'react';

export interface Column<T> {
    header: string;
    cell: (row: T) => React.ReactNode;
    className?: string;
}

export interface TableProps<T> {
    columns: Array<Column<T>>;
    rows: T[];
    rowKey: (row: T, index: number) => string;
    minWidth?: number;
    empty?: React.ReactNode;
    hover?: boolean;
    onRowClick?: (row: T) => void;
}

/**
 * Table inside a card with horizontal scroll, per the reference design.
 */
const Table = <T,>({ columns, rows, rowKey, minWidth = 520, empty, hover = true, onRowClick }: TableProps<T>) => (
    <div className="w-full min-w-0 max-w-full overflow-x-auto overscroll-x-contain">
        <table className="w-full text-left text-sm" style={{ minWidth }}>
            <thead>
                <tr className="text-[11px] tracking-[0.08em] uppercase text-muted">
                    {columns.map((c) => (
                        <th key={c.header} className={`px-4 py-2.5 font-normal ${c.className || ''}`}>
                            {c.header}
                        </th>
                    ))}
                </tr>
            </thead>
            <tbody>
                {rows.map((row, i) => (
                    <tr
                        key={rowKey(row, i)}
                        onClick={onRowClick ? () => onRowClick(row) : undefined}
                        className={`border-t border-line ${
                            hover ? 'hover:bg-surface2 transition-colors duration-150' : ''
                        } ${onRowClick ? 'cursor-pointer' : ''}`}
                    >
                        {columns.map((c, ci) => (
                            <td key={`${c.header}-${ci}`} className={`px-4 py-3 text-ink ${c.className || ''}`}>
                                {c.cell(row)}
                            </td>
                        ))}
                    </tr>
                ))}
                {rows.length === 0 && (
                    <tr className="border-t border-line">
                        <td className="px-4 py-8 text-center text-muted" colSpan={columns.length}>
                            {empty ?? 'Tidak ada data.'}
                        </td>
                    </tr>
                )}
            </tbody>
        </table>
    </div>
);

export default Table;
