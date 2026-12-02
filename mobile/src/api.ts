import * as SecureStore from 'expo-secure-store';
import Constants from 'expo-constants';
import * as Device from 'expo-device';
import { Platform } from 'react-native';

function getDefaultApiHost(): string {
  const hostUri = Constants.expoConfig?.hostUri;
  const metroHost = hostUri
    ? new URL(hostUri.includes('://') ? hostUri : `http://${hostUri}`).hostname
    : null;

  if (Device.isDevice && metroHost && metroHost !== 'localhost') {
    return metroHost;
  }
  if (Platform.OS === 'android') {
    return '10.0.2.2';
  }
  return 'localhost';
}

export const API_BASE_URL = (
  process.env.EXPO_PUBLIC_API_URL?.trim() ||
  `http://${getDefaultApiHost()}/pgms_website/api/v1`
).replace(/\/+$/, '');

const TOKEN_KEY = 'pgms_access_token';

export type Account = {
  id: number;
  parent_id?: number;
  username: string;
  name: string;
  type: 'parent' | 'staff';
  role: string;
};

type ApiEnvelope<T> = {
  data?: T;
  error?: string;
  message?: string;
};

export async function saveToken(token: string): Promise<void> {
  if (Platform.OS === 'web') {
    globalThis.sessionStorage.setItem(TOKEN_KEY, token);
    return;
  }
  await SecureStore.setItemAsync(TOKEN_KEY, token);
}

export async function readToken(): Promise<string | null> {
  if (Platform.OS === 'web') {
    return globalThis.sessionStorage.getItem(TOKEN_KEY);
  }
  return SecureStore.getItemAsync(TOKEN_KEY);
}

export async function clearToken(): Promise<void> {
  if (Platform.OS === 'web') {
    globalThis.sessionStorage.removeItem(TOKEN_KEY);
    return;
  }
  await SecureStore.deleteItemAsync(TOKEN_KEY);
}

export async function request<T>(
  route: string,
  options: {
    method?: 'GET' | 'POST' | 'PATCH';
    body?: Record<string, unknown>;
    authenticated?: boolean;
  } = {},
): Promise<T> {
  const token = options.authenticated === false ? null : await readToken();
  let response: Response;
  try {
    response = await fetch(`${API_BASE_URL}/${route.replace(/^\/+/, '')}`, {
      method: options.method ?? 'GET',
      headers: {
        Accept: 'application/json',
        ...(options.body ? { 'Content-Type': 'application/json' } : {}),
        ...(token ? { Authorization: `Bearer ${token}` } : {}),
      },
      ...(options.body ? { body: JSON.stringify(options.body) } : {}),
    });
  } catch (cause) {
    throw new Error(
      `Could not reach the PHP API at ${API_BASE_URL}. Confirm Apache is running and this device can reach the computer over the network.${cause instanceof Error ? ` (${cause.message})` : ''}`,
    );
  }

  const payload = (await response.json().catch(() => ({}))) as ApiEnvelope<T>;
  if (!response.ok) {
    throw new Error(payload.error || payload.message || `Request failed (${response.status}).`);
  }
  return (payload.data ?? payload) as T;
}

export async function signIn(
  username: string,
  password: string,
  accountType: 'parent' | 'staff',
): Promise<Account> {
  const result = await request<{
    access_token: string;
    user: Account;
  }>('auth/login', {
    method: 'POST',
    authenticated: false,
    body: { username, password, account_type: accountType },
  });
  if (!result.access_token || !result.user) {
    throw new Error('The server returned an incomplete sign-in response.');
  }
  await saveToken(result.access_token);
  return result.user;
}
