/**
 * Cliente HTTP da API.
 *
 * Encapsula `fetch` num único lugar: injeta o token Bearer, serializa JSON e
 * normaliza erros (incluindo erros de validação 422 do Laravel). A UI nunca
 * fala com `fetch` diretamente — fala com este módulo, mantendo a camada de
 * rede coesa e fácil de evoluir.
 */
import { API_URL } from '@/config';
import type {
  AuthUser,
  HealthReading,
  TrendAnalysis,
} from '@/api/types';

/** Token em memória do processo; setado pela camada de autenticação. */
let authToken: string | null = null;

export function setAuthToken(token: string | null): void {
  authToken = token;
}

/** Erro de API com mensagem amigável e (opcionalmente) erros de validação. */
export class ApiError extends Error {
  constructor(
    message: string,
    public readonly status: number,
    public readonly errors: Record<string, string[]> = {},
  ) {
    super(message);
    this.name = 'ApiError';
  }
}

async function request<T>(
  method: string,
  path: string,
  body?: unknown,
): Promise<T> {
  const headers: Record<string, string> = {
    Accept: 'application/json',
    'Content-Type': 'application/json',
    // Evita a página de aviso do ngrok (plano free), que devolveria HTML e
    // quebraria o JSON.parse. Inofensivo quando a API não está atrás do ngrok.
    'ngrok-skip-browser-warning': 'true',
  };
  if (authToken) {
    headers.Authorization = `Bearer ${authToken}`;
  }

  let response: Response;
  try {
    response = await fetch(`${API_URL}${path}`, {
      method,
      headers,
      body: body ? JSON.stringify(body) : undefined,
    });
  } catch {
    // Falha de rede (servidor fora do ar, URL errada, etc.).
    throw new ApiError(
      'Não foi possível conectar ao servidor. Verifique a URL da API.',
      0,
    );
  }

  // 204 sem conteúdo (ex.: logout) — nada a desserializar.
  const text = await response.text();
  const data = text ? JSON.parse(text) : null;

  if (!response.ok) {
    throw new ApiError(
      data?.message ?? `Erro ${response.status}`,
      response.status,
      data?.errors ?? {},
    );
  }

  return data as T;
}

/**
 * Funções de alto nível, uma por endpoint. Tipadas de ponta a ponta.
 */
export const api = {
  register: (payload: {
    name: string;
    email: string;
    password: string;
    password_confirmation: string;
  }) =>
    request<{ data: { user: AuthUser; token: string } }>(
      'POST',
      '/register',
      payload,
    ),

  login: (payload: { email: string; password: string }) =>
    request<{ data: { user: AuthUser; token: string } }>(
      'POST',
      '/login',
      payload,
    ),

  me: () => request<{ data: AuthUser }>('GET', '/me'),

  logout: () => request<{ message: string }>('POST', '/logout'),

  getReadings: () => request<{ data: HealthReading[] }>('GET', '/readings'),

  createReading: (payload: {
    sleep_hours: number;
    glucose_mg_dl: number;
    hrv_ms: number;
  }) => request<{ data: HealthReading }>('POST', '/readings', payload),

  getTrends: () => request<{ data: TrendAnalysis }>('GET', '/trends'),
};
