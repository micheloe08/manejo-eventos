import ConsentFields from '@/components/registro/consent-fields';
import EventHero, { formatDate } from '@/components/registro/event-hero';
import PhoneField from '@/components/registro/phone-field';
import QuestionField from '@/components/registro/question-field';
import StationTheme from '@/components/registro/station-theme';
import type { EventProps, LookupResult, Question, SharedData, StationProps } from '@/types';
import { isValidNational, nationalDigits } from '@/lib/phone';
import { Head, useForm, usePage } from '@inertiajs/react';
import { FormEvent, useEffect, useState } from 'react';

interface Props {
    event: EventProps;
    station: StationProps;
    questions: Question[];
    privacyNoticeUrl: string;
}

type Identity = 'unknown' | 'confirmed' | 'update';

type RegisterForm = {
    phone: string;
    full_name: string;
    email: string;
    answers: Record<string, string | string[] | boolean>;
    privacy: boolean;
    promo: boolean;
    website: string;
};

function xsrf(): string {
    const m = document.cookie.match(/(?:^|; )XSRF-TOKEN=([^;]+)/);
    return m ? decodeURIComponent(m[1]) : '';
}

export default function Show({ event, station, questions, privacyNoticeUrl }: Props) {
    const { flash } = usePage<SharedData>().props;
    const [lookup, setLookup] = useState<LookupResult | null>(null);
    const [lookupError, setLookupError] = useState<string | undefined>();
    const [busy, setBusy] = useState(false);
    const [identity, setIdentity] = useState<Identity>('unknown');

    const form = useForm<RegisterForm>({
        phone: '',
        full_name: '',
        email: '',
        answers: {} as Record<string, string | string[] | boolean>,
        privacy: false,
        promo: false,
        website: '',
    });

    const national = nationalDigits(form.data.phone);
    const phoneComplete = isValidNational(national);

    useEffect(() => {
        setLookup(null);
        setIdentity('unknown');
        setLookupError(undefined);
        if (!phoneComplete) return;

        const ctrl = new AbortController();
        setBusy(true);
        fetch(`/e/${event.slug}/buscar`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-XSRF-TOKEN': xsrf() },
            body: JSON.stringify({ phone: national }),
            signal: ctrl.signal,
        })
            .then(async (r) => {
                if (r.status === 429) throw new Error('Demasiados intentos. Espera un minuto y vuelve a intentarlo.');
                if (!r.ok) throw new Error((await r.json()).message ?? 'Revisa tu número.');
                return r.json();
            })
            .then((data: LookupResult) => setLookup(data))
            .catch((e: Error) => e.name !== 'AbortError' && setLookupError(e.message))
            .finally(() => setBusy(false));

        return () => ctrl.abort();
    }, [national, phoneComplete, event.slug]);

    const known = lookup?.status === 'known';
    const blocked = lookup?.status === 'already_registered';
    const showForm = phoneComplete && lookup && !blocked && (!known || identity !== 'unknown');
    const askName = lookup?.status === 'new' || identity === 'update';

    function submit(e: FormEvent) {
        e.preventDefault();
        form.transform((d) => ({ ...(askName ? d : { ...d, full_name: '', email: '' }), phone: nationalDigits(d.phone) }));
        form.post(`/e/${event.slug}/registro`, { preserveScroll: true });
    }

    const err = form.errors as Record<string, string | undefined>;

    return (
        <StationTheme station={station}>
            <Head title={`${event.name} · ${station.name}`} />
            <main className="mx-auto max-w-6xl pb-16 lg:grid lg:grid-cols-[minmax(0,5fr)_minmax(0,6fr)] lg:gap-14 lg:px-8 lg:pt-10">
                <div className="lg:sticky lg:top-10 lg:self-start">
                    <EventHero event={event} station={station} />
                </div>

                <section className="mt-8 px-5 lg:mt-0 lg:px-0" aria-labelledby="registro-titulo">
                    <div className="rounded-[28px] bg-panel p-5 sm:p-8">
                        {event.state !== 'open' ? (
                            <ClosedNotice state={event.state} opensAt={event.opensAt} />
                        ) : (
                            <form onSubmit={submit} noValidate className="space-y-6">
                                <h2 id="registro-titulo" className="font-display text-2xl font-extrabold [font-stretch:115%]">
                                    Regístrate
                                </h2>

                                {err.form && (
                                    <p className="rounded-2xl bg-danger/15 p-4 text-base text-danger" role="alert">
                                        {err.form}
                                    </p>
                                )}

                                <PhoneField value={form.data.phone} onChange={(v) => form.setData('phone', v)} error={err.phone ?? lookupError} busy={busy} />

                                {blocked && (
                                    <div className="rounded-2xl border-[1.5px] border-signal p-4" role="status">
                                        <p className="text-lg font-bold">Este número ya está registrado en este evento</p>
                                        <p className="mt-1 text-muted">
                                            Tu folio es <span className="font-bold text-text tabular-nums">{lookup?.maskedFolio}</span>. No necesitas registrarte otra vez.
                                        </p>
                                    </div>
                                )}
                                {!blocked && flash.maskedFolio && err.phone && (
                                    <p className="text-muted">
                                        Tu folio es <span className="font-bold text-text">{flash.maskedFolio}</span>.
                                    </p>
                                )}

                                {known && identity === 'unknown' && (
                                    <div className="rounded-2xl bg-panel-2 p-5" role="status">
                                        <p className="text-lg">
                                            ¿Eres <span className="font-bold">{lookup?.maskedName}</span>?
                                        </p>
                                        {lookup?.maskedEmail && <p className="mt-1 text-sm text-muted">Correo registrado: {lookup.maskedEmail}</p>}
                                        <div className="mt-4 flex flex-wrap gap-3">
                                            <button type="button" onClick={() => setIdentity('confirmed')} className="rounded-full bg-signal px-5 py-3 text-base font-bold text-night">
                                                Sí, soy yo
                                            </button>
                                            <button type="button" onClick={() => setIdentity('update')} className="rounded-full border-[1.5px] border-line px-5 py-3 text-base">
                                                No, escribir mis datos
                                            </button>
                                        </div>
                                    </div>
                                )}

                                {showForm && (
                                    <>
                                        {askName && (
                                            <>
                                                <Text label="Nombre completo" value={form.data.full_name} onChange={(v) => form.setData('full_name', v)} error={err.full_name} autoComplete="name" />
                                                <Text label="Correo" optional type="email" value={form.data.email} onChange={(v) => form.setData('email', v)} error={err.email} autoComplete="email" />
                                            </>
                                        )}

                                        {questions.map((q) => (
                                            <QuestionField
                                                key={q.key}
                                                q={q}
                                                value={form.data.answers[q.key] as never}
                                                onChange={(v) => form.setData("answers", { ...form.data.answers, [q.key]: v as string })}
                                                error={err[`answers.${q.key}`]}
                                            />
                                        ))}

                                        <input type="text" name="website" tabIndex={-1} autoComplete="off" className="hidden" value={form.data.website} onChange={(e) => form.setData('website', e.target.value)} aria-hidden="true" />

                                        <ConsentFields
                                            privacy={form.data.privacy}
                                            promo={form.data.promo}
                                            onPrivacy={(v) => form.setData('privacy', v)}
                                            onPromo={(v) => form.setData('promo', v)}
                                            privacyUrl={privacyNoticeUrl}
                                            error={err.privacy}
                                        />

                                        <button
                                            type="submit"
                                            disabled={form.processing}
                                            className="w-full rounded-full bg-station px-6 py-4 font-display text-xl font-extrabold text-on-station uppercase [font-stretch:120%] ring-2 ring-signal ring-offset-4 ring-offset-panel transition-transform active:scale-[0.98] disabled:opacity-60"
                                        >
                                            {form.processing ? 'Registrando…' : 'Registrarme'}
                                        </button>
                                    </>
                                )}
                            </form>
                        )}
                    </div>
                </section>
            </main>
        </StationTheme>
    );
}

function ClosedNotice({ state, opensAt }: { state: 'upcoming' | 'closed'; opensAt: string }) {
    return (
        <div className="py-6 text-center">
            <p className="font-display text-3xl font-extrabold uppercase [font-stretch:130%]">{state === 'upcoming' ? 'Próximamente' : 'Registro cerrado'}</p>
            <p className="mt-3 text-muted">
                {state === 'upcoming' ? <>El registro abre el {formatDate(opensAt)}.</> : 'Gracias a todos los que se registraron. Sigue la estación para enterarte del próximo evento.'}
            </p>
        </div>
    );
}

function Text({ label, value, onChange, error, optional, type = 'text', autoComplete }: { label: string; value: string; onChange: (v: string) => void; error?: string; optional?: boolean; type?: string; autoComplete?: string }) {
    return (
        <label className="block">
            <span className="mb-2 block text-base font-bold">
                {label}
                {optional && <span className="ml-1 font-normal text-muted">(opcional)</span>}
            </span>
            <input className="field" type={type} value={value} onChange={(e) => onChange(e.target.value)} autoComplete={autoComplete} aria-invalid={error ? 'true' : undefined} />
            {error && (
                <span className="mt-2 block text-sm text-danger" role="alert">
                    {error}
                </span>
            )}
        </label>
    );
}
