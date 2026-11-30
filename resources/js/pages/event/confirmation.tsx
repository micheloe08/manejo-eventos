import { formatDate } from '@/components/registro/event-hero';
import Dial from '@/components/registro/dial';
import StationTheme from '@/components/registro/station-theme';
import type { EventProps, StationProps } from '@/types';
import { Head } from '@inertiajs/react';

interface Props {
    event: EventProps;
    station: StationProps;
    ticket: { uuid: string; folio: string; fullName: string; createdAt: string };
    whatsappUrl: string | null;
}

export default function Confirmation({ event, station, ticket, whatsappUrl }: Props) {
    function openWhatsApp() {
        navigator.sendBeacon?.(`/boleto/${ticket.uuid}/whatsapp`, new Blob([], { type: 'text/plain' }));
    }

    return (
        <StationTheme station={station}>
            <Head title={`Registro confirmado · ${event.name}`} />
            <main className="mx-auto flex min-h-dvh w-full max-w-md min-w-0 flex-col justify-center px-[16px] py-10 sm:px-5">
                <p className="text-lg font-bold text-signal">¡Listo, ya estás registrado!</p>

                <article className="mt-5 overflow-hidden rounded-[28px] bg-station text-on-station" aria-label="Tu registro">
                    <div className="px-[20px] pt-6 sm:px-6">
                        <p className="text-base font-bold opacity-80">{station.name}</p>
                        <h1 className="tune-in mt-1 text-4xl leading-[0.95] break-words uppercase hyphens-auto">{event.name}</h1>
                        {event.eventDate && <p className="mt-2 first-letter:uppercase opacity-90">{formatDate(event.eventDate)}</p>}
                    </div>
                    <div className="mt-6 border-t-2 border-dashed border-current/40 bg-night px-[20px] py-6 text-text sm:px-6">
                        <p className="text-sm text-muted">Folio</p>
                        <p className="font-display text-[1.7rem] leading-tight font-extrabold tabular-nums [font-stretch:100%] sm:text-[2rem]">
                            {ticket.folio.split('-').map((part, i) => (
                                <span key={i} className="inline-block">
                                    {i > 0 && '-'}
                                    {part}
                                </span>
                            ))}
                        </p>
                        <p className="mt-4 text-sm text-muted">A nombre de</p>
                        <p className="text-lg font-bold break-words">{ticket.fullName}</p>
                        <div className="mt-5">
                            <Dial stationName={station.name} />
                        </div>
                    </div>
                </article>

                <p className="mt-5 text-base text-muted">Toma una captura de pantalla para tener tu folio a la mano.</p>

                {whatsappUrl && (
                    <a
                        href={whatsappUrl}
                        onClick={openWhatsApp}
                        target="_blank"
                        rel="noopener"
                        className="mt-6 block w-full rounded-full bg-[#25d366] px-6 py-4 text-center text-lg font-bold text-[#062b14]"
                    >
                        Enviar por WhatsApp
                    </a>
                )}
            </main>
        </StationTheme>
    );
}
