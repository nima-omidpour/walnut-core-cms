import type { ApiItem } from '../../types/api';
import type { RecoveryCodesData, TwoFactorSetupData } from '../../types/generated';
import { API_BASE, http } from '../../lib/http';

/** The signed-in user's own two-factor settings (task 3.6). Every call needs a recent password (423). */

export async function startTwoFactorSetup(): Promise<TwoFactorSetupData> {
    const response = await http.post<ApiItem<TwoFactorSetupData>>(`${API_BASE}/me/two-factor`);
    return response.data.data;
}

export async function confirmTwoFactorSetup(code: string): Promise<RecoveryCodesData> {
    const response = await http.post<ApiItem<RecoveryCodesData>>(
        `${API_BASE}/me/two-factor/confirm`,
        { code },
    );
    return response.data.data;
}

export async function regenerateRecoveryCodes(): Promise<RecoveryCodesData> {
    const response = await http.post<ApiItem<RecoveryCodesData>>(
        `${API_BASE}/me/two-factor/recovery-codes`,
    );
    return response.data.data;
}

export async function disableTwoFactor(): Promise<void> {
    await http.delete(`${API_BASE}/me/two-factor`);
}

/** Turns off another user's two-factor (lost phone and recovery codes); needs users.update. */
export async function resetUserTwoFactor(userId: number): Promise<void> {
    await http.delete(`${API_BASE}/users/${userId}/two-factor`);
}

/** Groups the secret in fours so it is easier to type into an app. */
export function groupSecret(secret: string): string {
    return secret.replace(/(.{4})(?=.)/g, '$1 ');
}
