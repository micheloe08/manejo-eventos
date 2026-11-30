/** Banda de FM (88–108). La aguja se coloca en la frecuencia que aparece en el nombre de la estación. */
export default function Dial({ stationName }: { stationName: string }) {
    const match = stationName.match(/(\d{2,3}(?:\.\d)?)/);
    const freq = match ? parseFloat(match[1]) : null;
    const pos = freq && freq >= 88 && freq <= 108 ? ((freq - 88) / 20) * 100 : 50;
    const ticks = Array.from({ length: 41 }, (_, i) => i);

    return (
        <div className="relative h-9 w-full select-none" aria-hidden="true">
            <div className="absolute inset-x-0 bottom-0 flex h-full items-end justify-between">
                {ticks.map((i) => (
                    <span
                        key={i}
                        className="block w-px bg-line"
                        style={{ height: i % 10 === 0 ? '100%' : i % 5 === 0 ? '60%' : '32%' }}
                    />
                ))}
            </div>
            <span
                className="dial-needle absolute bottom-0 h-[130%] w-[3px] -translate-x-1/2 rounded-full bg-signal shadow-[0_0_12px_var(--signal)]"
                style={{ left: `${pos}%` }}
            />
        </div>
    );
}
