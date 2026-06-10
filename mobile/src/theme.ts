/**
 * Tokens de design centralizados — cores, espaçamentos, raios.
 *
 * Dois temas (light/dark) com a mesma estrutura. Componentes consomem via
 * useTheme() do ThemeContext, nunca importando este módulo diretamente.
 * O export `theme` existe apenas como fallback de compatibilidade.
 */

export type Colors = {
  primary:     string;
  primaryDark: string;
  bg:          string;
  card:        string;
  text:        string;
  muted:       string;
  border:      string;
  danger:      string;
  warning:     string;
  success:     string;
};

export type Theme = {
  colors:  Colors;
  spacing: (n: number) => number;
  radius:  number;
};

export type Mode = 'light' | 'dark';

const spacing = (n: number): number => n * 8;
const radius  = 16;

export const lightTheme: Theme = {
  colors: {
    primary:     '#0F766E', // teal-700
    primaryDark: '#115E59',
    bg:          '#F8FAFC', // slate-50
    card:        '#FFFFFF',
    text:        '#0F172A', // slate-900
    muted:       '#64748B', // slate-500
    border:      '#E2E8F0', // slate-200
    danger:      '#DC2626',
    warning:     '#D97706',
    success:     '#16A34A',
  },
  spacing,
  radius,
};

export const darkTheme: Theme = {
  colors: {
    primary:     '#2DD4BF', // teal-400
    primaryDark: '#14B8A6', // teal-500
    bg:          '#0F172A', // slate-900
    card:        '#1E293B', // slate-800
    text:        '#F1F5F9', // slate-100
    muted:       '#94A3B8', // slate-400
    border:      '#334155', // slate-700
    danger:      '#F87171', // red-400
    warning:     '#FBBF24', // amber-400
    success:     '#4ADE80', // green-400
  },
  spacing,
  radius,
};

/** Backward-compat: exporta o tema light para código ainda não migrado. */
export const theme = lightTheme;

/** Mapeia categoria de recomendação para emoji (UI leve, sem assets). */
export function categoryIcon(category: string): string {
  const map: Record<string, string> = {
    sleep:     '😴',
    nutrition: '🥗',
    activity:  '🏃',
    stress:    '🧘',
    general:   '💡',
  };
  return map[category] ?? '💡';
}
