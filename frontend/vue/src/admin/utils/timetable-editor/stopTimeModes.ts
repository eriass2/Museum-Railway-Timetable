import type { StopTimeMode } from '../../types';

export const STOP_TIME_MODES: StopTimeMode[] = ['none', 'scheduled', 'on_request'];

export const STOP_TIME_MODE_LABEL_KEYS: Record<StopTimeMode, string> = {
  none: 'stopTimeModeNone',
  scheduled: 'stopTimeModeScheduled',
  on_request: 'stopTimeModeOnRequest',
};

const STOP_TIME_MODE_RANK: Record<StopTimeMode, number> = {
  none: 0,
  scheduled: 1,
  on_request: 2,
};

export function stopTimeModeRank(mode: StopTimeMode): number {
  return STOP_TIME_MODE_RANK[mode] ?? 0;
}

/** Effective max mode: none < scheduled < on_request. */
export function maxStopTimeMode(a: StopTimeMode, b: StopTimeMode): StopTimeMode {
  return stopTimeModeRank(a) >= stopTimeModeRank(b) ? a : b;
}
