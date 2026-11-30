import type { StationProps } from '@/types';
import type { CSSProperties, ReactNode } from 'react';

export default function StationTheme({ station, children }: { station: StationProps; children: ReactNode }) {
    const vars = {
        '--station': station.colorPrimary,
        '--station-2': station.colorSecondary,
        '--on-station': station.textOnPrimary,
    } as CSSProperties;

    return (
        <div style={vars} className="min-h-dvh bg-night text-text">
            {children}
        </div>
    );
}
