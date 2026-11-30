import ConsentFields from '@/components/registro/consent-fields';
import EventHero, { formatDate } from '@/components/registro/event-hero';
import PhoneField from '@/components/registro/phone-field';
import QuestionField from '@/components/registro/question-field';
import StationTheme from '@/components/registro/station-theme';
import type { EventProps, LookupResult, Question, SharedData, StationProps } from '@/types';
import { phoneState } from '@/lib/phone';
import { Head, useForm, usePage } from '@inertiajs/react';
import { FormEvent, useEffect, useId, useRef, useState } from 'react';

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

type LookupFail = { message: string; action: 'retry' | 'reload' | 'none' };

class LookupError extends Error {
    constructor(
        message: string,
        public action: LookupFail['action'],
    ) {
        super(message);
    }
}

/** Espera antes de buscar: evita buscar un número a medio escribir y gastar el límite de búsquedas. */
const LOOKUP_DELAY_MS = 450;
const AMBIGUOUS_DELAY_MS = 1500;

function xsrf(): string {
    const m = document.cookie.match(/(?:^|; )XSRF-TOKEN=([^;]+)/);
    return m ? decodeURIComponent(m[1]) : '';
}

export default function Show({ event, station, questions, privacyNoticeUrl }: Props) {
    const { flash } = usePage<SharedData>().props;
    const [lookup, setLookup] = useState<LookupResult | null>(null);
    const [lookupFail, setLookupFail] = useState<LookupFail | null>(null);
    const [retry, setRetry] = useState(0);
    const [busy, setBusy] = useState(false);
    const [identity, setIdentity] = useState<Identity>('unknown');
    const [submittedPhone, setSubmittedPhone] = useState<string | null>(null);
    const [focusTick, setFocusTick] = useState(0);
    const formRef = useRef<HTMLFormElement>(null);
    const fieldsRef = useRef<HTMLDivElement>(null);

    const form = useForm<RegisterForm>({
        phone: '',
        full_name: '',
        email: '',
        answers: {} as Record<string, string | string[] | boolean>,
        privacy: false,
        promo: false,
        website: '',
    });

    const { national, complete: phoneComplete, ambiguous, needsMore } = phoneState(form.data.phone);

    useEffect(() => {
        setLookup(null);
        setIdentity('unknown');
        setLookupFail(null);
        setBusy(false);
        if (!phoneComplete) return;

        const ctrl = new AbortController();
        const timer = setTimeout(() => {
            setBusy(true);
            fetch(`/e/${event.slug}/buscar`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-XSRF-TOKEN': xsrf() },
                body: JSON.stringify({ phone: national }),
                signal: ctrl.signal,
            })
                .then(async (r) => {
                    if (r.ok) return r.json();
                    if (r.status === 429) throw new LookupError('Hiciste muchas búsquedas seguidas. Espera un minuto y vuelve a intentarlo.', 'retry');
                    if (r.status === 419) throw new LookupError('Tu sesión expiró. Recarga la página para continuar.', 'reload');
                    if (r.status === 422) {
                        const body = await r.json().catch(() => null);
                        throw new LookupError(body?.message ?? 'Revisa tu número.', 'none');
                    }
                    throw new LookupError('No pudimos buscar tu número. Inténtalo de nuevo.', 'retry');
                })
                .then((data: LookupResult) => setLookup(data))
                .catch((e: Error) => {
                    if (e.name === 'AbortError') return;
                    setLookupFail(
                        e instanceof LookupError
                            ? { message: e.message, action: e.action }
                            : { message: 'No pudimos conectarnos. Revisa tu conexión e inténtalo de nuevo.', action: 'retry' },
                    );
                })
                .finally(() => setBusy(false));
        }, ambiguous ? AMBIGUOUS_DELAY_MS : LOOKUP_DELAY_MS);

        return () => {
            clearTimeout(timer);
            ctrl.abort();
        };
    }, [national, phoneComplete, ambiguous, event.slug, retry]);

    // Después de un envío con errores, el foco va al primer campo con error (cuando ya se pintó).
    useEffect(() => {
        if (!focusTick) return;
        const el = formRef.current?.querySelector<HTMLElement>('[data-form-error], [aria-invalid="true"]');
        el?.focus();
        el?.scrollIntoView({ block: 'center' });
    }, [focusTick]);

    // Al elegir "Sí, soy yo" o "No, escribir mis datos", el botón desaparece: el foco pasa al primer campo nuevo.
    useEffect(() => {
        if (identity === 'unknown') return;
        fieldsRef.current?.querySelector<HTMLElement>('input:not([tabindex="-1"]):not([type="hidden"]), textarea, select')?.focus();
    }, [identity]);

    const known = lookup?.status === 'known';
    const blocked = lookup?.status === 'already_registered';
    const showForm = phoneComplete && lookup && !blocked && (!known || identity !== 'unknown');
    const askName = lookup?.status === 'new' || identity === 'update';

    // Los errores del servidor sobre el celular solo valen para el número que se envió.
    const samePhoneAsSubmit = submittedPhone !== null && submittedPhone === national;
    const err = form.errors as Record<string, string | undefined>;
    const phoneError = (samePhoneAsSubmit ? err.phone : undefined) ?? lookupFail?.message;

    function changePhone(v: string) {
        form.setData('phone', v);
        if (form.hasErrors) form.clearErrors();
    }

    function setField<K extends keyof RegisterForm>(key: K, value: RegisterForm[K]) {
        form.setData(key, value);
        if (err[key as string]) form.clearErrors(key);
    }

    function setAnswer(key: string, value: string | string[] | boolean) {
        form.setData('answers', { ...form.data.answers, [key]: value });
        if (err[`answers.${key}`]) form.clearErrors(`answers.${key}` as keyof RegisterForm);
    }

    function submit(e: FormEvent) {
        e.preventDefault();
        if (form.processing || !phoneComplete) return;
        setSubmittedPhone(national);
        form.transform((d) => ({ ...(askName ? d : { ...d, full_name: '', email: '' }), phone: national }));
        form.post(`/e/${event.slug}/registro`, { preserveScroll: true, onError: () => setFocusTick((t) => t + 1) });
    }

    return (
        <StationTheme station={station}>
            <Head title={`${event.name} · ${station.name}`} />
            <main className="mx-auto max-w-6xl pb-16 lg:grid lg:grid-cols-[minmax(0,5fr)_minmax(0,6fr)] lg:gap-14 lg:px-8 lg:pt-10">
                <div className="min-w-0 lg:sticky lg:top-10 lg:self-start">
                    <EventHero event={event} station={station} />
                </div>

                <section className="mt-8 min-w-0 px-[16px] sm:px-5 lg:mt-0 lg:px-0" aria-labelledby="registro-titulo">
                    <div className="min-w-0 rounded-[28px] bg-panel p-[18px] sm:p-8">
                        {event.state !== 'open' ? (
                            <ClosedNotice state={event.state} opensAt={event.opensAt} />
                        ) : (
                            <form ref={formRef} onSubmit={submit} noValidate className="min-w-0 space-y-6">
                                <h2 id="registro-titulo" className="font-display text-2xl font-extrabold break-words [font-stretch:115%]">
                                    Regístrate
                                </h2>

                                {err.form && (
                                    <p className="rounded-2xl bg-danger/15 p-4 text-base break-words text-danger" role="alert" tabIndex={-1} data-form-error>
                                        {err.form}
                                    </p>
                                )}

                                <div>
                                    <PhoneField
                                        value={form.data.phone}
                                        onChange={changePhone}
                                        error={phoneError}
                                        busy={busy}
                                        hint={needsMore ? 'Sigue escribiendo: con +52 son 12 dígitos y con +52 1 son 13.' : undefined}
                                    />
                                    {lookupFail?.action === 'retry' && (
                                        <button type="button" onClick={() => setRetry((n) => n + 1)} className="mt-3 rounded-full border-[1.5px] border-field-line px-5 py-3 text-base">
                                            Reintentar
                                        </button>
                                    )}
                                    {lookupFail?.action === 'reload' && (
                                        <button type="button" onClick={() => window.location.reload()} className="mt-3 rounded-full border-[1.5px] border-field-line px-5 py-3 text-base">
                                            Recargar página
                                        </button>
                                    )}
                                </div>

                                {blocked && (
                                    <div className="rounded-2xl border-[1.5px] border-signal p-4 break-words" role="status">
                                        <p className="text-lg font-bold">Este número ya está registrado en este evento</p>
                                        <p className="mt-1 text-muted">
                                            Tu folio es <span className="font-bold text-text tabular-nums">{lookup?.maskedFolio}</span>. No necesitas registrarte otra vez.
                                        </p>
                                    </div>
                                )}
                                {!blocked && samePhoneAsSubmit && flash.maskedFolio && err.phone && (
                                    <p className="break-words text-muted">
                                        Tu folio es <span className="font-bold text-text">{flash.maskedFolio}</span>.
                                    </p>
                                )}

                                {known && identity === 'unknown' && (
                                    <div className="rounded-2xl bg-panel-2 p-5 break-words" role="status">
                                        <p className="text-lg">
                                            ¿Eres <span className="font-bold">{lookup?.maskedName}</span>?
                                        </p>
                                        <div className="mt-4 flex flex-wrap gap-3">
                                            <button type="button" onClick={() => setIdentity('confirmed')} className="rounded-full bg-signal px-5 py-3 text-base font-bold text-night">
                                                Sí, soy yo
                                            </button>
                                            <button type="button" onClick={() => setIdentity('update')} className="rounded-full border-[1.5px] border-field-line px-5 py-3 text-base">
                                                No, escribir mis datos
                                            </button>
                                        </div>
                                    </div>
                                )}

                                {showForm && (
                                    <div ref={fieldsRef} className="min-w-0 space-y-6">
                                        {askName && (
                                            <>
                                                <Text label="Nombre completo" value={form.data.full_name} onChange={(v) => setField('full_name', v)} error={err.full_name} autoComplete="name" />
                                                <Text label="Correo" optional type="email" value={form.data.email} onChange={(v) => setField('email', v)} error={err.email} autoComplete="email" />
                                            </>
                                        )}

                                        {questions.map((q) => (
                                            <QuestionField key={q.key} q={q} value={form.data.answers[q.key] as never} onChange={(v) => setAnswer(q.key, v as string)} error={err[`answers.${q.key}`]} />
                                        ))}

                                        <input type="text" name="website" tabIndex={-1} autoComplete="off" className="hidden" value={form.data.website} onChange={(e) => form.setData('website', e.target.value)} aria-hidden="true" />

                                        <ConsentFields
                                            privacy={form.data.privacy}
                                            promo={form.data.promo}
                                            onPrivacy={(v) => setField('privacy', v)}
                                            onPromo={(v) => form.setData('promo', v)}
                                            privacyUrl={privacyNoticeUrl}
                                            error={err.privacy}
                                        />

                                        <button
                                            type="submit"
                                            aria-disabled={form.processing || undefined}
                                            className="w-full rounded-full bg-station px-6 py-4 font-display text-xl font-extrabold break-words whitespace-normal text-on-station uppercase [font-stretch:120%] ring-2 ring-signal ring-offset-4 ring-offset-panel transition-transform active:scale-[0.98] aria-disabled:opacity-60"
                                        >
                                            {form.processing ? 'Registrando…' : 'Registrarme'}
                                        </button>
                                    </div>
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
        <div className="py-6 text-center break-words">
            <p className="font-display text-3xl font-extrabold uppercase [font-stretch:130%]">{state === 'upcoming' ? 'Próximamente' : 'Registro cerrado'}</p>
            <p className="mt-3 text-muted">
                {state === 'upcoming' ? <>El registro abre el {formatDate(opensAt)}.</> : 'Gracias a todos los que se registraron. Sigue la estación para enterarte del próximo evento.'}
            </p>
        </div>
    );
}

function Text({ label, value, onChange, error, optional, type = 'text', autoComplete }: { label: string; value: string; onChange: (v: string) => void; error?: string; optional?: boolean; type?: string; autoComplete?: string }) {
    const id = useId();

    return (
        <div className="min-w-0">
            <label htmlFor={id} className="mb-2 block text-base font-bold break-words">
                {label}
                {optional && (
                    <>
                        {' '}
                        <span className="font-normal text-muted">(opcional)</span>
                    </>
                )}
            </label>
            <input
                id={id}
                className="field"
                type={type}
                value={value}
                onChange={(e) => onChange(e.target.value)}
                autoComplete={autoComplete}
                required={!optional}
                aria-required={!optional || undefined}
                aria-invalid={error ? 'true' : undefined}
                aria-describedby={error ? `${id}-err` : undefined}
            />
            {error && (
                <p id={`${id}-err`} className="mt-2 text-sm break-words text-danger">
                    {error}
                </p>
            )}
        </div>
    );
}
