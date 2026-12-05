import React, { useEffect, useState } from 'react';
import useSWR from 'swr';
import { createTicket, getTickets, getTicket, replyTicket, closeTicket, Ticket } from '@/api/tickets/getTickets';
import Button from '@/components/ui/Button';
import Input from '@/components/ui/Input';
import Textarea from '@/components/ui/Textarea';
import { Card, SectionLabel } from '@/components/ui/Card';
import { Chip } from '@/components/ui/Chip';
import Table from '@/components/ui/Table';
import Icon from '@/components/ui/icons';
import PageHeader from '@/components/ui/PageHeader';
import { SkeletonCard, SkeletonTable } from '@/components/ui/Skeleton';
import EmptyState from '@/components/ui/EmptyState';
import useFlash from '@/plugins/useFlash';
import { formatDate } from '@/utils/currency';

const CATEGORIES = ['general', 'billing', 'technical', 'abuse'];
const PRIORITIES = ['low', 'normal', 'high'];

const statusTone = (status: string): 'ok' | 'warn' | 'err' | 'muted' =>
    status === 'closed' ? 'ok' : status === 'answered' ? 'warn' : 'muted';

const TicketsContainer: React.FC = () => {
    const { clearFlashes, clearAndAddHttpError, addFlash } = useFlash();
    const { data: tickets, error, mutate } = useSWR('tickets', () => getTickets(), { revalidateOnFocus: false });
    const list: Ticket[] = Array.isArray(tickets) ? tickets : [];
    const [selected, setSelected] = useState<Ticket | null>(null);
    const [detail, setDetail] = useState<Ticket | null>(null);
    const [showForm, setShowForm] = useState(false);
    const [isSubmitting, setIsSubmitting] = useState(false);
    const [form, setForm] = useState({ subject: '', category: 'general', priority: 'normal', body: '' });
    const [errors, setErrors] = useState<{ subject?: string; body?: string }>({});
    const [reply, setReply] = useState('');

    useEffect(() => {
        if (error) clearAndAddHttpError({ key: 'tickets', error });
    }, [error]);

    const openTicket = async (ticket: Ticket) => {
        setSelected(ticket);
        setDetail(null);
        try {
            setDetail(await getTicket(ticket.id));
        } catch (e) {
            clearAndAddHttpError({ key: 'tickets', error: e });
        }
    };

    const handleSubmit = async () => {
        clearFlashes('tickets');

        const nextErrors: { subject?: string; body?: string } = {};
        if (form.subject.trim().length < 4) nextErrors.subject = 'Subjek minimal 4 karakter.';
        if (form.body.trim().length < 4) nextErrors.body = 'Isi tiket minimal 4 karakter.';
        setErrors(nextErrors);
        if (Object.keys(nextErrors).length > 0) return;

        if (isSubmitting) return;
        setIsSubmitting(true);
        try {
            const created = await createTicket({
                subject: form.subject.trim(),
                category: form.category,
                priority: form.priority,
                body: form.body.trim(),
            });
            addFlash({ key: 'tickets', type: 'success', message: 'Tiket dibuat.' });
            setForm({ subject: '', category: 'general', priority: 'normal', body: '' });
            setErrors({});
            setShowForm(false);
            await mutate();
            openTicket(created);
        } catch (e) {
            clearAndAddHttpError({ key: 'tickets', error: e });
        } finally {
            setIsSubmitting(false);
        }
    };

    const sendReply = async () => {
        if (!selected || reply.trim().length < 2) return;
        try {
            await replyTicket(selected.id, reply.trim());
            setReply('');
            setDetail(await getTicket(selected.id));
            await mutate();
        } catch (e) {
            clearAndAddHttpError({ key: 'tickets', error: e });
        }
    };

    const close = async () => {
        if (!selected) return;
        try {
            await closeTicket(selected.id);
            setDetail(await getTicket(selected.id));
            await mutate();
        } catch (e) {
            clearAndAddHttpError({ key: 'tickets', error: e });
        }
    };

    return (
        <div>
            <PageHeader
                chip={'Bantuan'}
                title={'Tiket'}
                description={'Hubungi support untuk kendala server atau pembayaran.'}
                actions={
                    <Button
                        type="button"
                        variant="primary"
                        icon="plus"
                        onClick={() => setShowForm((v) => !v)}
                    >
                        Tiket baru
                    </Button>
                }
            />

            {showForm && (
                <Card className="p-5 mb-3 space-y-3">
                    <SectionLabel>Tiket baru</SectionLabel>
                    <div>
                        <Input
                            placeholder="Subjek, mis. Server tidak bisa start"
                            value={form.subject}
                            onChange={(e) => {
                                const value = e.target.value;
                                setForm((f) => ({ ...f, subject: value }));
                                if (errors.subject) setErrors((prev) => ({ ...prev, subject: undefined }));
                            }}
                        />
                        {errors.subject && <p className="mt-1 text-xs text-err">{errors.subject}</p>}
                    </div>
                    <div className="grid sm:grid-cols-2 gap-2">
                        <select
                            className="h-10 rounded-lg border border-line bg-surface2 px-3 text-sm text-ink outline-none focus:border-muted"
                            value={form.category}
                            onChange={(e) => {
                                const value = e.target.value;
                                setForm((f) => ({ ...f, category: value }));
                            }}
                            aria-label="Kategori"
                        >
                            {CATEGORIES.map((c) => (
                                <option key={c} value={c}>
                                    {c}
                                </option>
                            ))}
                        </select>
                        <select
                            className="h-10 rounded-lg border border-line bg-surface2 px-3 text-sm text-ink outline-none focus:border-muted"
                            value={form.priority}
                            onChange={(e) => {
                                const value = e.target.value;
                                setForm((f) => ({ ...f, priority: value }));
                            }}
                            aria-label="Prioritas"
                        >
                            {PRIORITIES.map((p) => (
                                <option key={p} value={p}>
                                    {p}
                                </option>
                            ))}
                        </select>
                    </div>
                    <div>
                        <Textarea
                            rows={4}
                            placeholder="Jelaskan kendala Anda..."
                            value={form.body}
                            onChange={(e) => {
                                const value = e.target.value;
                                setForm((f) => ({ ...f, body: value }));
                                if (errors.body) setErrors((prev) => ({ ...prev, body: undefined }));
                            }}
                        />
                        {errors.body && <p className="mt-1 text-xs text-err">{errors.body}</p>}
                    </div>
                    <div className="flex gap-2">
                        <Button
                            variant="primary"
                            loading={isSubmitting}
                            disabled={isSubmitting}
                            onClick={handleSubmit}
                            icon="send"
                        >
                            Kirim tiket
                        </Button>
                        <Button type="button" onClick={() => setShowForm(false)}>
                            Batal
                        </Button>
                    </div>
                </Card>
            )}

            <div className="grid lg:grid-cols-5 gap-3">
                <div className="lg:col-span-2">
                    {!tickets ? (
                        <SkeletonTable rows={3} />
                    ) : list.length === 0 ? (
                        <Card>
                            <EmptyState icon="life-buoy" title="Belum ada tiket" description="Buat tiket baru untuk menghubungi support." />
                        </Card>
                    ) : (
                        <Card>
                            <Table<Ticket>
                                minWidth={320}
                                rows={list}
                                rowKey={(t) => String(t.id)}
                                onRowClick={(t) => openTicket(t)}
                                columns={[
                                    {
                                        header: 'Subjek',
                                        cell: (t) => (
                                            <div>
                                                <div className="font-medium text-ink">{t.subject}</div>
                                                <div className="text-xs text-muted mono">
                                                    #{t.id} · {formatDate(t.last_reply_at || t.created_at)}
                                                </div>
                                            </div>
                                        ),
                                    },
                                    {
                                        header: 'Status',
                                        cell: (t) => <Chip tone={statusTone(t.status)}>{t.status}</Chip>,
                                    },
                                ]}
                            />
                        </Card>
                    )}
                </div>

                <div className="lg:col-span-3">
                    {!selected ? (
                        <Card className="p-8 text-center text-muted text-sm">Pilih tiket untuk melihat percakapan.</Card>
                    ) : !detail ? (
                        <SkeletonCard />
                    ) : (
                        <Card className="p-5">
                            <div className="flex flex-wrap justify-between items-start mb-4 gap-3">
                                <div>
                                    <div className="font-medium text-ink">{detail.subject}</div>
                                    <div className="text-xs text-muted mono">
                                        #{detail.id} · {detail.category} · prioritas {detail.priority}
                                    </div>
                                </div>
                                <div className="flex items-center gap-2">
                                    <Chip tone={statusTone(detail.status)}>{detail.status}</Chip>
                                    {detail.status !== 'closed' && (
                                        <Button size="sm" onClick={close}>
                                            Tutup
                                        </Button>
                                    )}
                                </div>
                            </div>
                            <div className="space-y-3 text-sm">
                                {(detail.replies || []).map((r) => (
                                    <div
                                        key={r.id}
                                        className={`p-3 rounded-lg ${r.is_staff ? 'border border-line' : 'bg-surface2'}`}
                                    >
                                        <div className="text-xs text-muted mb-1">
                                            {r.is_staff ? 'Support' : r.user?.username || 'Anda'} · {formatDate(r.created_at)}
                                        </div>
                                        <div className="text-ink whitespace-pre-wrap break-words">{r.body}</div>
                                    </div>
                                ))}
                                {(detail.replies || []).length === 0 && <div className="text-muted">Belum ada balasan.</div>}
                            </div>
                            {detail.status !== 'closed' ? (
                                <div className="flex gap-2 mt-4">
                                    <Input
                                        placeholder="Tulis balasan..."
                                        value={reply}
                                        onChange={(e) => setReply(e.target.value)}
                                        onKeyDown={(e) => {
                                            if (e.key === 'Enter') sendReply();
                                        }}
                                    />
                                    <Button variant="primary" icon="send" onClick={sendReply}>
                                        Kirim
                                    </Button>
                                </div>
                            ) : (
                                <p className="text-xs text-muted mt-4 flex items-center gap-1.5">
                                    <Icon name="circle-check" size={12} />
                                    Tiket ditutup. Buat tiket baru bila kendala berlanjut.
                                </p>
                            )}
                        </Card>
                    )}
                </div>
            </div>
        </div>
    );
};

export default TicketsContainer;
