import { ref, type Ref } from 'vue';
import { useRouter } from 'vue-router';
import { deleteTimetable, updateTimetable } from '../../api/adminRest';
import { adminConfirm } from '../adminConfirm';
import type {
  AdminClientConfig,
  TimetableCalendarRule,
  TimetableCalendarWeekdays,
  TimetableDetail,
} from '../../types';
import { adminErrorMessage, adminFmt, adminStr } from '../../utils/adminLabels';

type RunMutation = <T>(fn: () => Promise<T>, fallbackKey: string) => Promise<boolean>;

function emptyWeekdays(): TimetableCalendarWeekdays {
  return {
    mon: false,
    tue: false,
    wed: false,
    thu: false,
    fri: false,
    sat: false,
    sun: false,
  };
}

function emptyCalendarRule(): TimetableCalendarRule {
  return {
    start_date: '',
    end_date: '',
    weekdays: emptyWeekdays(),
    added_dates: [],
    removed_dates: [],
  };
}

function parseCommaDates(raw: string): string[] {
  return raw
    .split(',')
    .map((part) => part.trim())
    .filter((part) => /^\d{4}-\d{2}-\d{2}$/.test(part));
}

export function useTimetableEditorDatesMeta(options: {
  timetableId: () => number;
  detail: Ref<TimetableDetail | null>;
  cfg: AdminClientConfig;
  error: Ref<string>;
  runMutation: RunMutation;
  syncSnapshots: () => void;
  showSaveNotice: (message: string) => void;
}) {
  const { timetableId, detail, cfg, error, runMutation, syncSnapshots, showSaveNotice } = options;
  const router = useRouter();
  const dateInput = ref('');
  const editTitle = ref('');
  const editType = ref('');
  const calendarRule = ref<TimetableCalendarRule>(emptyCalendarRule());
  const addedDatesInput = ref('');
  const removedDatesInput = ref('');

  function addDate(): void {
    if (!detail.value || !dateInput.value) {
      return;
    }
    if (!detail.value.dates.includes(dateInput.value)) {
      detail.value.dates = [...detail.value.dates, dateInput.value].sort();
    }
    dateInput.value = '';
  }

  function removeDate(date: string): void {
    if (!detail.value) {
      return;
    }
    detail.value.dates = detail.value.dates.filter((value) => value !== date);
  }

  async function saveDates(): Promise<void> {
    if (!detail.value || !cfg.canManage) {
      return;
    }
    const ok = await runMutation(async () => {
      detail.value = await updateTimetable(timetableId(), { dates: detail.value!.dates });
    }, 'saveFailed');
    if (!ok) {
      return;
    }
    syncSnapshots();
    showSaveNotice(adminStr(cfg, 'editorSavedDates'));
  }

  async function applyCalendarRule(): Promise<void> {
    if (!detail.value || !cfg.canManage) {
      return;
    }
    const rule: TimetableCalendarRule = {
      ...calendarRule.value,
      weekdays: { ...calendarRule.value.weekdays },
      added_dates: parseCommaDates(addedDatesInput.value),
      removed_dates: parseCommaDates(removedDatesInput.value),
    };
    const ok = await runMutation(async () => {
      detail.value = await updateTimetable(timetableId(), {
        calendar_rule: rule,
        apply_calendar_rule: true,
      });
    }, 'saveFailed');
    if (!ok || !detail.value) {
      return;
    }
    syncCalendarFromDetail(detail.value);
    syncSnapshots();
    showSaveNotice(adminStr(cfg, 'editorCalendarApplied'));
  }

  async function saveMeta(): Promise<void> {
    if (!detail.value || !cfg.canManage) {
      return;
    }
    const ok = await runMutation(async () => {
      detail.value = await updateTimetable(timetableId(), {
        title: editTitle.value.trim(),
        type: editType.value,
      });
    }, 'saveFailed');
    if (!ok) {
      return;
    }
    editTitle.value = detail.value!.title;
    editType.value = detail.value!.type || '';
    syncSnapshots();
    showSaveNotice(adminStr(cfg, 'editorSavedMeta'));
  }

  async function removeTimetable(): Promise<void> {
    if (!detail.value || !cfg.canManage) {
      return;
    }
    const ok = await adminConfirm({
      title: adminStr(cfg, 'timetablesDeleteTitle'),
      message: adminFmt(cfg, 'timetablesDeleteMessage', detail.value.title),
      confirmLabel: adminStr(cfg, 'delete'),
      danger: true,
    });
    if (!ok) {
      return;
    }
    try {
      await deleteTimetable(timetableId());
      await router.push('/timetables');
    } catch (e) {
      error.value = adminErrorMessage(cfg, e, 'timetablesDeleteFailed');
    }
  }

  function syncCalendarFromDetail(next: TimetableDetail): void {
    const rule = next.calendar_rule ?? emptyCalendarRule();
    calendarRule.value = {
      start_date: rule.start_date || '',
      end_date: rule.end_date || '',
      weekdays: { ...emptyWeekdays(), ...(rule.weekdays ?? {}) },
      added_dates: [...(rule.added_dates ?? [])],
      removed_dates: [...(rule.removed_dates ?? [])],
    };
    addedDatesInput.value = calendarRule.value.added_dates.join(', ');
    removedDatesInput.value = calendarRule.value.removed_dates.join(', ');
  }

  function syncMetaFromDetail(next: TimetableDetail): void {
    editTitle.value = next.title;
    editType.value = next.type || '';
    syncCalendarFromDetail(next);
  }

  return {
    dateInput,
    editTitle,
    editType,
    calendarRule,
    addedDatesInput,
    removedDatesInput,
    addDate,
    removeDate,
    saveDates,
    applyCalendarRule,
    saveMeta,
    removeTimetable,
    syncMetaFromDetail,
  };
}
