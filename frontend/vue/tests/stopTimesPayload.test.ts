import { describe, expect, it } from 'vitest';
import { stopTimesToApiPayload } from '../src/admin/utils/timetable-editor/stopTimesPayload';

describe('stopTimesToApiPayload', () => {
  it('maps editor rows to REST stops', () => {
    expect(
      stopTimesToApiPayload([
        {
          id: 5,
          name: 'Uppsala',
          sequence: 1,
          stops_here: true,
          arrival_time: '10:00',
          departure_time: '10:05',
          pickup_mode: 'on_request',
          dropoff_mode: 'none',
          approximate_time: true,
        },
      ]),
    ).toEqual([
      {
        station_id: 5,
        stops_here: '1',
        arrival: '10:00',
        departure: '10:05',
        pickup_mode: 'on_request',
        dropoff_mode: 'none',
        ank_pickup_mode: undefined,
        ank_dropoff_mode: undefined,
        avg_pickup_mode: undefined,
        avg_dropoff_mode: undefined,
        approximate: '1',
        in_service_timetable: 1,
      },
    ]);
  });

  it('forwards separate ank/avg mode columns', () => {
    expect(
      stopTimesToApiPayload([
        {
          id: 5,
          name: 'Uppsala',
          sequence: 1,
          stops_here: true,
          arrival_time: '10:00',
          departure_time: '10:05',
          pickup_mode: 'scheduled',
          dropoff_mode: 'scheduled',
          ank_pickup_mode: 'none',
          ank_dropoff_mode: 'none',
          avg_pickup_mode: 'scheduled',
          avg_dropoff_mode: 'scheduled',
          approximate_time: false,
          in_service_timetable: true,
        },
      ]),
    ).toEqual([
      expect.objectContaining({
        ank_pickup_mode: 'none',
        avg_pickup_mode: 'scheduled',
        pickup_mode: 'scheduled',
        in_service_timetable: 1,
      }),
    ]);
  });
});
