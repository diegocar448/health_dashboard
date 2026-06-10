/**
 * Contexto de autenticação.
 *
 * Fonte única de verdade sobre "quem está logado". Gerencia o ciclo de vida do
 * token (carregar no boot, salvar no login, limpar no logout) e o sincroniza
 * com o cliente HTTP. Os componentes consomem `useAuth()` sem conhecer os
 * detalhes de armazenamento ou de rede (separação de responsabilidades).
 */
import React, {
  createContext,
  useContext,
  useEffect,
  useMemo,
  useState,
  type ReactNode,
} from 'react';
import { api, setAuthToken } from '@/api/client';
import type { AuthUser } from '@/api/types';
import { clearToken, loadToken, saveToken } from '@/auth/storage';

interface AuthContextValue {
  user: AuthUser | null;
  booting: boolean;
  login: (email: string, password: string) => Promise<void>;
  register: (
    name: string,
    email: string,
    password: string,
    passwordConfirmation: string,
  ) => Promise<void>;
  logout: () => Promise<void>;
}

const AuthContext = createContext<AuthContextValue | undefined>(undefined);

export function AuthProvider({ children }: { children: ReactNode }) {
  const [user, setUser] = useState<AuthUser | null>(null);
  const [booting, setBooting] = useState(true);

  // No boot: tenta restaurar a sessão a partir do token persistido.
  useEffect(() => {
    (async () => {
      try {
        const token = await loadToken();
        if (token) {
          setAuthToken(token);
          const { data } = await api.me();
          setUser(data);
        }
      } catch {
        // Token inválido/expirado → limpa silenciosamente.
        await clearToken();
        setAuthToken(null);
      } finally {
        setBooting(false);
      }
    })();
  }, []);

  async function persistSession(token: string, nextUser: AuthUser): Promise<void> {
    await saveToken(token);
    setAuthToken(token);
    setUser(nextUser);
  }

  async function login(email: string, password: string): Promise<void> {
    const { data } = await api.login({ email, password });
    await persistSession(data.token, data.user);
  }

  async function register(
    name: string,
    email: string,
    password: string,
    passwordConfirmation: string,
  ): Promise<void> {
    const { data } = await api.register({
      name,
      email,
      password,
      password_confirmation: passwordConfirmation,
    });
    await persistSession(data.token, data.user);
  }

  async function logout(): Promise<void> {
    try {
      await api.logout(); // revoga o token no servidor (best-effort)
    } catch {
      // Ignora falhas de rede no logout — limpamos localmente de qualquer forma.
    }
    await clearToken();
    setAuthToken(null);
    setUser(null);
  }

  const value = useMemo(
    () => ({ user, booting, login, register, logout }),
    [user, booting],
  );

  return <AuthContext.Provider value={value}>{children}</AuthContext.Provider>;
}

/** Hook de acesso ao contexto, com proteção contra uso fora do provider. */
export function useAuth(): AuthContextValue {
  const ctx = useContext(AuthContext);
  if (!ctx) {
    throw new Error('useAuth deve ser usado dentro de <AuthProvider>.');
  }
  return ctx;
}
