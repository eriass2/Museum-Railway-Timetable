<script setup lang="ts">
import { AdminDateList, AdminFieldStack, AdminInlineForm, AdminPanel, AdminUnsavedBanner, MrtButton } from '../ui';
import { adminStr } from '../../utils/adminLabels';
import { adminConfig, type TimetableCalendarRule } from '../../types';

defineProps<{
  canManage: boolean;
  datesDirty: boolean;
  dates: string[];
}>();

const cfg = adminConfig();
const dateInput = defineModel<string>('dateInput', { required: true });
const calendarRule = defineModel<TimetableCalendarRule>('calendarRule', { required: true });
const addedDatesInput = defineModel<string>('addedDatesInput', { required: true });
const removedDatesInput = defineModel<string>('removedDatesInput', { required: true });

const weekdayKeys = [
  ['mon', 'editorCalendarWeekdayMon'],
  ['tue', 'editorCalendarWeekdayTue'],
  ['wed', 'editorCalendarWeekdayWed'],
  ['thu', 'editorCalendarWeekdayThu'],
  ['fri', 'editorCalendarWeekdayFri'],
  ['sat', 'editorCalendarWeekdaySat'],
  ['sun', 'editorCalendarWeekdaySun'],
] as const;

const emit = defineEmits<{
  add: [];
  remove: [date: string];
  save: [];
  applyCalendar: [];
}>();
</script>

<template>
  <AdminPanel>
    <h2 class="mrt-tt-dates-heading">{{ adminStr(cfg, 'editorCalendarRuleTitle') }}</h2>
    <div v-if="canManage" class="mrt-tt-calendar-rule">
      <AdminInlineForm>
        <AdminFieldStack :label="adminStr(cfg, 'editorCalendarStart')" label-for="mrt-tt-cal-start">
          <input id="mrt-tt-cal-start" v-model="calendarRule.start_date" type="date" />
        </AdminFieldStack>
        <AdminFieldStack :label="adminStr(cfg, 'editorCalendarEnd')" label-for="mrt-tt-cal-end">
          <input id="mrt-tt-cal-end" v-model="calendarRule.end_date" type="date" />
        </AdminFieldStack>
        <fieldset class="mrt-tt-weekdays">
          <legend>{{ adminStr(cfg, 'editorCalendarWeekdays') }}</legend>
          <label v-for="[key, labelKey] in weekdayKeys" :key="key" class="mrt-tt-weekday">
            <input v-model="calendarRule.weekdays[key]" type="checkbox" />
            {{ adminStr(cfg, labelKey) }}
          </label>
        </fieldset>
        <AdminFieldStack :label="adminStr(cfg, 'editorCalendarAddedDates')" label-for="mrt-tt-cal-added">
          <input id="mrt-tt-cal-added" v-model="addedDatesInput" type="text" class="regular-text" />
        </AdminFieldStack>
        <AdminFieldStack
          :label="adminStr(cfg, 'editorCalendarRemovedDates')"
          label-for="mrt-tt-cal-removed"
        >
          <input id="mrt-tt-cal-removed" v-model="removedDatesInput" type="text" class="regular-text" />
        </AdminFieldStack>
        <MrtButton context="admin" variant="primary" @click="emit('applyCalendar')">
          {{ adminStr(cfg, 'editorCalendarApply') }}
        </MrtButton>
      </AdminInlineForm>
    </div>

    <h2 class="mrt-tt-dates-heading">{{ adminStr(cfg, 'editorDatesManualTitle') }}</h2>
    <AdminUnsavedBanner :show="datesDirty" :message="adminStr(cfg, 'editorDatesUnsaved')" />
    <AdminInlineForm v-if="canManage">
      <AdminFieldStack :label="adminStr(cfg, 'editorColDate')" label-for="mrt-tt-date-input">
        <input id="mrt-tt-date-input" v-model="dateInput" type="date" />
      </AdminFieldStack>
      <MrtButton context="admin" variant="secondary" @click="emit('add')">
        {{ adminStr(cfg, 'editorDatesAdd') }}
      </MrtButton>
      <MrtButton context="admin" variant="primary" @click="emit('save')">
        {{ adminStr(cfg, 'save') }}
      </MrtButton>
    </AdminInlineForm>
    <p v-if="canManage" class="description">{{ adminStr(cfg, 'editorDatesBatchHint') }}</p>
    <AdminDateList>
      <li v-for="d in dates" :key="d">
        <span>{{ d }}</span>
        <MrtButton v-if="canManage" context="admin" variant="link" @click="emit('remove', d)">
          {{ adminStr(cfg, 'delete') }}
        </MrtButton>
      </li>
    </AdminDateList>
  </AdminPanel>
</template>

<style scoped>
.mrt-tt-dates-heading {
  margin: 0 0 0.75rem;
  font-size: 1.1rem;
}

.mrt-tt-calendar-rule {
  margin-bottom: 1.5rem;
}

.mrt-tt-weekdays {
  margin: 0.5rem 0;
  padding: 0;
  border: 0;
}

.mrt-tt-weekdays legend {
  font-weight: 600;
  margin-bottom: 0.35rem;
}

.mrt-tt-weekday {
  display: inline-flex;
  align-items: center;
  gap: 0.25rem;
  margin-right: 0.75rem;
  white-space: nowrap;
}
</style>
