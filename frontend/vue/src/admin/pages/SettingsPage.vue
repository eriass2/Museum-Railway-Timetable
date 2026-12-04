<script setup lang="ts">
import { RouterLink } from 'vue-router';
import {
  AdminFormActions,
  AdminMediaImageField,
  AdminPageHeader,
  AdminPanel,
  AdminUnsavedBanner,
  MrtAlert,
  MrtAsyncState,
  MrtButton,
} from '../components/ui';
import { useSettingsPage } from '../composables/useSettingsPage';
import { useMobileAdmin } from '../composables/mobile/useMobileAdmin';
import AdminMobilePageShell from '../components/mobile/AdminMobilePageShell.vue';
import { adminStr } from '../utils/adminLabels';

const { isMobile } = useMobileAdmin();
const { cfg, form, dirty, loading, error, saveMsg, load, submit } = useSettingsPage();
</script>

<template>
  <AdminMobilePageShell :mobile="isMobile">
    <AdminPageHeader :title="adminStr(cfg, 'settingsTitle', 'Inställningar')" />

    <MrtAsyncState
      context="admin"
      :loading="loading"
      :error="error"
      :loading-text="adminStr(cfg, 'settingsLoading')"
      :retry-label="adminStr(cfg, 'retry', 'Försök igen')"
      @retry="load"
    >
      <AdminPanel>
        <form @submit.prevent="submit">
          <AdminUnsavedBanner :show="dirty" :message="adminStr(cfg, 'settingsUnsaved')" />

          <table class="form-table">
            <tbody>
              <tr>
                <th scope="row">{{ adminStr(cfg, 'settingsEnabledLabel') }}</th>
                <td>
                  <label>
                    <input v-model="form.enabled" type="checkbox" />
                    {{ adminStr(cfg, 'settingsEnabledCheckbox') }}
                  </label>
                </td>
              </tr>
              <tr>
                <th scope="row">{{ adminStr(cfg, 'settingsNote') }}</th>
                <td>
                  <input v-model="form.note" type="text" class="regular-text" />
                </td>
              </tr>
              <tr>
                <th scope="row">{{ adminStr(cfg, 'settingsOperatorName') }}</th>
                <td>
                  <input v-model="form.operator_name" type="text" class="regular-text" />
                  <p class="description">{{ adminStr(cfg, 'settingsOperatorNameHint') }}</p>
                </td>
              </tr>
              <tr>
                <th scope="row">{{ adminStr(cfg, 'settingsAgencyId') }}</th>
                <td>
                  <input v-model="form.agency_id" type="text" class="regular-text" />
                  <p class="description">{{ adminStr(cfg, 'settingsAgencyIdHint') }}</p>
                </td>
              </tr>
              <tr>
                <th scope="row">{{ adminStr(cfg, 'settingsAgencyTimezone') }}</th>
                <td>
                  <input v-model="form.agency_timezone" type="text" class="regular-text" />
                  <p class="description">{{ adminStr(cfg, 'settingsAgencyTimezoneHint') }}</p>
                </td>
              </tr>
              <tr>
                <th scope="row">{{ adminStr(cfg, 'settingsTicketUrl') }}</th>
                <td>
                  <input v-model="form.ticket_url" type="url" class="large-text" />
                  <p class="description">{{ adminStr(cfg, 'settingsTicketUrlHint') }}</p>
                </td>
              </tr>
              <tr>
                <th scope="row">{{ adminStr(cfg, 'settingsHeroBackground') }}</th>
                <td>
                  <AdminMediaImageField v-model="form.hero_background_url" />
                  <p class="description">{{ adminStr(cfg, 'settingsHeroBackgroundHint') }}</p>
                </td>
              </tr>
              <tr>
                <th scope="row">{{ adminStr(cfg, 'settingsWizardBeta') }}</th>
                <td>
                  <label>
                    <input v-model="form.wizard_beta_enabled" type="checkbox" />
                    {{ adminStr(cfg, 'settingsWizardBetaCheckbox') }}
                  </label>
                  <p class="description">{{ adminStr(cfg, 'settingsWizardBetaHint') }}</p>
                </td>
              </tr>
              <tr>
                <th scope="row">{{ adminStr(cfg, 'settingsWizardFeedback') }}</th>
                <td>
                  <label>
                    <input v-model="form.wizard_feedback_enabled" type="checkbox" />
                    {{ adminStr(cfg, 'settingsWizardFeedbackCheckbox') }}
                  </label>
                  <p class="description">{{ adminStr(cfg, 'settingsWizardFeedbackHint') }}</p>
                </td>
              </tr>
              <tr>
                <th scope="row">{{ adminStr(cfg, 'settingsMaxTransfers') }}</th>
                <td>
                  <input v-model.number="form.max_transfers" type="number" min="0" max="5" />
                  <p class="description">{{ adminStr(cfg, 'settingsMaxTransfersHint') }}</p>
                </td>
              </tr>
              <tr>
                <th scope="row">{{ adminStr(cfg, 'settingsMinTransfer') }}</th>
                <td>
                  <input v-model.number="form.min_transfer_minutes" type="number" min="0" max="60" />
                  <p class="description">{{ adminStr(cfg, 'settingsMinTransferHint') }}</p>
                </td>
              </tr>
              <tr>
                <th scope="row">{{ adminStr(cfg, 'settingsMaxTransfer') }}</th>
                <td>
                  <input v-model.number="form.max_transfer_minutes" type="number" min="0" max="480" />
                  <p class="description">{{ adminStr(cfg, 'settingsMaxTransferHint') }}</p>
                </td>
              </tr>
              <tr>
                <th scope="row">{{ adminStr(cfg, 'settingsAfternoonThreshold') }}</th>
                <td>
                  <p class="description">
                    {{ adminStr(cfg, 'settingsAfternoonMovedHint') }}
                    <RouterLink to="/prices">{{ adminStr(cfg, 'settingsPricesLink') }}</RouterLink>
                  </p>
                </td>
              </tr>
            </tbody>
          </table>
          <AdminFormActions>
            <MrtButton context="admin" variant="primary" type="submit">
              {{ adminStr(cfg, 'settingsSaveButton') }}
            </MrtButton>
            <MrtAlert v-if="saveMsg" context="admin" variant="success">{{ saveMsg }}</MrtAlert>
          </AdminFormActions>
          <p class="description">
            {{ adminStr(cfg, 'settingsImportHint') }}
          </p>
        </form>
      </AdminPanel>
    </MrtAsyncState>
  </AdminMobilePageShell>
</template>
