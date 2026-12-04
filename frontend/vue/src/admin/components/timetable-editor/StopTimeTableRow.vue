<script setup lang="ts">
import type { StopTimeMode, StopTimeRow } from '../../types';
import { maxStopTimeMode } from '../../utils/timetable-editor/stopTimeModes';
import StopTimeModeSelect from './StopTimeModeSelect.vue';

const props = defineProps<{
  row: StopTimeRow;
  canEditTimes: boolean;
  canEditModes: boolean;
  separateAnkAvg?: boolean;
}>();

function modeOr(fallback: StopTimeMode, value?: StopTimeMode): StopTimeMode {
  return value ?? fallback;
}

function setUnifiedPickup(val: StopTimeMode): void {
  props.row.pickup_mode = val;
  props.row.ank_pickup_mode = val;
  props.row.avg_pickup_mode = val;
}

function setUnifiedDropoff(val: StopTimeMode): void {
  props.row.dropoff_mode = val;
  props.row.ank_dropoff_mode = val;
  props.row.avg_dropoff_mode = val;
}

function setAnkPickup(val: StopTimeMode): void {
  props.row.ank_pickup_mode = val;
  const avg = props.row.avg_pickup_mode ?? props.row.pickup_mode;
  props.row.pickup_mode = maxStopTimeMode(val, avg);
}

function setAnkDropoff(val: StopTimeMode): void {
  props.row.ank_dropoff_mode = val;
  const avg = props.row.avg_dropoff_mode ?? props.row.dropoff_mode;
  props.row.dropoff_mode = maxStopTimeMode(val, avg);
}

function setAvgPickup(val: StopTimeMode): void {
  props.row.avg_pickup_mode = val;
  const ank = props.row.ank_pickup_mode ?? props.row.pickup_mode;
  props.row.pickup_mode = maxStopTimeMode(ank, val);
}

function setAvgDropoff(val: StopTimeMode): void {
  props.row.avg_dropoff_mode = val;
  const ank = props.row.ank_dropoff_mode ?? props.row.dropoff_mode;
  props.row.dropoff_mode = maxStopTimeMode(ank, val);
}
</script>

<template>
  <tr>
    <td>
      <input v-model="row.stops_here" type="checkbox" :disabled="!canEditTimes" />
    </td>
    <td>{{ row.name }}</td>
    <td>
      <input
        v-model="row.arrival_time"
        type="text"
        inputmode="numeric"
        maxlength="5"
        placeholder="HH:MM"
        spellcheck="false"
        autocomplete="off"
        class="mrt-input mrt-service-time"
        :disabled="!canEditTimes"
      />
    </td>
    <td>
      <input
        v-model="row.departure_time"
        type="text"
        inputmode="numeric"
        maxlength="5"
        placeholder="HH:MM"
        spellcheck="false"
        autocomplete="off"
        class="mrt-input mrt-service-time"
        :disabled="!canEditTimes"
      />
    </td>
    <template v-if="separateAnkAvg">
      <td>
        <StopTimeModeSelect
          :model-value="modeOr(row.pickup_mode, row.ank_pickup_mode)"
          kind="pickup"
          :disabled="!canEditModes"
          @update:model-value="setAnkPickup"
        />
      </td>
      <td>
        <StopTimeModeSelect
          :model-value="modeOr(row.dropoff_mode, row.ank_dropoff_mode)"
          kind="dropoff"
          :disabled="!canEditModes"
          @update:model-value="setAnkDropoff"
        />
      </td>
      <td>
        <StopTimeModeSelect
          :model-value="modeOr(row.pickup_mode, row.avg_pickup_mode)"
          kind="pickup"
          :disabled="!canEditModes"
          @update:model-value="setAvgPickup"
        />
      </td>
      <td>
        <StopTimeModeSelect
          :model-value="modeOr(row.dropoff_mode, row.avg_dropoff_mode)"
          kind="dropoff"
          :disabled="!canEditModes"
          @update:model-value="setAvgDropoff"
        />
      </td>
    </template>
    <template v-else>
      <td>
        <StopTimeModeSelect
          :model-value="row.pickup_mode"
          kind="pickup"
          :disabled="!canEditModes"
          @update:model-value="setUnifiedPickup"
        />
      </td>
      <td>
        <StopTimeModeSelect
          :model-value="row.dropoff_mode"
          kind="dropoff"
          :disabled="!canEditModes"
          @update:model-value="setUnifiedDropoff"
        />
      </td>
    </template>
    <td>
      <input v-model="row.approximate_time" type="checkbox" :disabled="!canEditTimes" />
    </td>
    <td>
      <input
        v-model="row.in_service_timetable"
        type="checkbox"
        :disabled="!canEditModes"
        @change="!row.in_service_timetable && (row.approximate_time = true)"
      />
    </td>
  </tr>
</template>
