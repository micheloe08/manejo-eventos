import type { EventProps, StationProps } from '@/types';
import Dial from './dial';

const dateFmt = new Intl.DateTimeFormat('es-MX', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric', timeZone: 'America/Mazatlan' });

export function formatDate(iso: string | null): string | null {
    return iso ? dateFmt.format(new Date(iso)) : null;
}

export default function EventHero({ event, station }: { event: EventProps; station: StationProps }) {
    const date = formatDate(event.eventDate);

    return (
        <header className="relative">
            {event.imageUrl ? (
                <div className="relative aspect-[4/5] w-full overflow-hidden lg:rounded-[28px]">
                    <img src={event.imageUrl} alt={`Cartel de ${event.name}`} className="h-full w-full object-cover" />
                    <div className="absolute inset-x-0 bottom-0 h-1/5 bg-gradient-to-t from-night to-transparent lg:hidden" />
                </div>
            ) : (
                <div className="h-24 w-full bg-station lg:hidden" />
            )}

            <div className="relative -mt-4 px-5 lg:mt-0 lg:px-0 lg:pt-8">
                <div className="flex items-center gap-3">
                    {station.logoUrl && <img src={station.logoUrl} alt="" className="h-10 w-auto rounded-md bg-white/90 p-1" />}
                    <p className="text-base font-bold text-text">{station.name}</p>
                </div>

                <h1 className="tune-in mt-3 text-[2.6rem] leading-[0.92] break-words uppercase hyphens-auto sm:text-6xl">{event.name}</h1>

                <div className="mt-5 max-w-sm">
                    <Dial stationName={station.name} />
                </div>

                {date && <p className="mt-4 text-lg font-bold first-letter:uppercase text-signal">{date}</p>}
                {event.description && <p className="mt-3 max-w-prose text-base leading-relaxed text-muted">{event.description}</p>}
            </div>
        </header>
    );
}
