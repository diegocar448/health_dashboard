/**
 * Contexto global de tema (light / dark).
 *
 * Faz a ponte entre nossos tokens de cor e o sistema MD3 do React Native Paper,
 * para que PaperProvider e nosso useTheme() estejam sempre sincronizados.
 * Preferência persistida em localStorage (web) / expo-secure-store (nativo).
 */
import React, {
  createContext,
  useContext,
  useEffect,
  useState,
  type ReactNode,
} from 'react';
import { Platform } from 'react-native';
import * as SecureStore from 'expo-secure-store';
import {
  MD3LightTheme,
  MD3DarkTheme,
  PaperProvider,
} from 'react-native-paper';
import MaterialCommunityIcons from '@expo/vector-icons/MaterialCommunityIcons';
import { darkTheme, lightTheme, type Mode, type Theme } from '@/theme';

// ─── Temas Paper (MD3) mapeados a partir dos nossos tokens ────────────────────

const paperLight = {
  ...MD3LightTheme,
  colors: {
    ...MD3LightTheme.colors,
    primary:             '#0F766E',
    onPrimary:           '#FFFFFF',
    primaryContainer:    '#CCFBF1',
    onPrimaryContainer:  '#042F2E',
    background:          '#F8FAFC',
    onBackground:        '#0F172A',
    surface:             '#FFFFFF',
    onSurface:           '#0F172A',
    surfaceVariant:      '#F1F5F9',
    onSurfaceVariant:    '#64748B',
    outline:             '#E2E8F0',
    outlineVariant:      '#CBD5E1',
    error:               '#DC2626',
    onError:             '#FFFFFF',
    errorContainer:      '#FEE2E2',
    onErrorContainer:    '#991B1B',
  },
} as const;

const paperDark = {
  ...MD3DarkTheme,
  colors: {
    ...MD3DarkTheme.colors,
    primary:             '#2DD4BF',
    onPrimary:           '#042F2E',
    primaryContainer:    '#115E59',
    onPrimaryContainer:  '#CCFBF1',
    background:          '#0F172A',
    onBackground:        '#F1F5F9',
    surface:             '#1E293B',
    onSurface:           '#F1F5F9',
    surfaceVariant:      '#1E293B',
    onSurfaceVariant:    '#94A3B8',
    outline:             '#334155',
    outlineVariant:      '#1E293B',
    error:               '#F87171',
    onError:             '#450A0A',
    errorContainer:      '#7F1D1D',
    onErrorContainer:    '#FCA5A5',
  },
} as const;

// ─── Contexto ─────────────────────────────────────────────────────────────────

const STORAGE_KEY = 'theme_mode';

interface ThemeCtx {
  mode: Mode;
  theme: Theme;
  toggleTheme: () => void;
}

const ThemeCtx = createContext<ThemeCtx>({
  mode: 'light',
  theme: lightTheme,
  toggleTheme: () => {},
});

async function loadMode(): Promise<Mode> {
  try {
    const saved =
      Platform.OS === 'web'
        ? globalThis.localStorage?.getItem(STORAGE_KEY)
        : await SecureStore.getItemAsync(STORAGE_KEY);
    return saved === 'dark' ? 'dark' : 'light';
  } catch {
    return 'light';
  }
}

async function saveMode(mode: Mode): Promise<void> {
  try {
    if (Platform.OS === 'web') {
      globalThis.localStorage?.setItem(STORAGE_KEY, mode);
    } else {
      await SecureStore.setItemAsync(STORAGE_KEY, mode);
    }
  } catch {}
}

export function ThemeProvider({ children }: { children: ReactNode }) {
  const [mode, setMode] = useState<Mode>('light');

  useEffect(() => { void loadMode().then(setMode); }, []);

  function toggleTheme() {
    const next: Mode = mode === 'light' ? 'dark' : 'light';
    setMode(next);
    void saveMode(next);
  }

  const ourTheme   = mode === 'dark' ? darkTheme  : lightTheme;
  const paperTheme = mode === 'dark' ? paperDark  : paperLight;

  return (
    <ThemeCtx.Provider value={{ mode, theme: ourTheme, toggleTheme }}>
      <PaperProvider theme={paperTheme} settings={{ icon: (props) => <MaterialCommunityIcons {...props} /> }}>
        {children}
      </PaperProvider>
    </ThemeCtx.Provider>
  );
}

export function useTheme(): ThemeCtx {
  return useContext(ThemeCtx);
}
