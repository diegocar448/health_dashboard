/**
 * Tipos compartilhados que espelham os contratos da API (Resources do Laravel).
 * Tipar as respostas dá segurança em tempo de compilação na camada de UI.
 */

export interface AuthUser {
  id: number;
  name: string;
  email: string;
}

export interface Recommendation {
  title: string;
  description: string;
  category: string;
}

export interface HealthInsight {
  summary: string;
  wellness_score: number | null;
  recommendations: Recommendation[];
  generated_by: { provider: string; model: string };
}

export interface Biomarkers {
  sleep_hours: number;
  glucose_mg_dl: number;
  hrv_ms: number;
}

export interface HealthReading {
  id: number;
  biomarkers: Biomarkers;
  recorded_at: string | null;
  insight?: HealthInsight | null;
  created_at: string | null;
}

export interface TrendSignal {
  metric: string;
  direction: 'rising' | 'falling' | 'stable';
  note: string;
}

export interface TrendAnalysis {
  overview: string;
  signals: TrendSignal[];
  alerts: string[];
  generated_by: { provider: string; model: string };
}
