/**
 * Dashboard: última leitura, pontuação de bem-estar, resumo da IA,
 * recomendações e histórico — com pull-to-refresh.
 */
import React, { useCallback, useEffect, useState } from 'react';
import {
  RefreshControl,
  ScrollView,
  View,
} from 'react-native';
import {
  ActivityIndicator,
  Card,
  Divider,
  ProgressBar,
  Text,
} from 'react-native-paper';
import { Card as UiCard } from '@/components/ui';
import { MetricCard } from '@/components/MetricCard';
import { RecommendationCard } from '@/components/RecommendationCard';
import { api, ApiError } from '@/api/client';
import type { HealthReading } from '@/api/types';
import { useTheme } from '@/theme/ThemeContext';

export function DashboardScreen() {
  const { theme } = useTheme();

  const [readings,   setReadings]   = useState<HealthReading[]>([]);
  const [loading,    setLoading]    = useState(true);
  const [refreshing, setRefreshing] = useState(false);
  const [error,      setError]      = useState<string | null>(null);

  const load = useCallback(async () => {
    setError(null);
    try {
      const { data } = await api.getReadings();
      setReadings(data);
    } catch (e) {
      setError(e instanceof ApiError ? e.message : 'Erro ao carregar.');
    } finally {
      setLoading(false);
      setRefreshing(false);
    }
  }, []);

  useEffect(() => { void load(); }, [load]);

  if (loading) {
    return (
      <View style={{ flex: 1, alignItems: 'center', justifyContent: 'center', backgroundColor: theme.colors.bg }}>
        <ActivityIndicator size="large" />
      </View>
    );
  }

  const latest = readings[0];

  return (
    <ScrollView
      style={{ flex: 1, backgroundColor: theme.colors.bg }}
      contentContainerStyle={{ padding: 16, gap: 12 }}
      refreshControl={
        <RefreshControl
          refreshing={refreshing}
          onRefresh={() => { setRefreshing(true); void load(); }}
        />
      }
    >
      {error ? (
        <Text variant="bodyMedium" style={{ color: theme.colors.danger }}>{error}</Text>
      ) : null}

      {!latest ? (
        <UiCard>
          <Text variant="titleMedium" style={{ fontWeight: '700' }}>
            Nenhuma leitura ainda
          </Text>
          <Text variant="bodyMedium" style={{ color: theme.colors.muted }}>
            Use a aba "Nova leitura" para registrar seus biomarcadores e receber
            recomendações da IA.
          </Text>
        </UiCard>
      ) : (
        <>
          {/* ── Métricas ── */}
          <Text variant="titleLarge" style={{ fontWeight: '600' }}>
            Última leitura
          </Text>
          <View style={{ flexDirection: 'row', gap: 8 }}>
            <MetricCard icon="😴" label="Sono"    value={latest.biomarkers.sleep_hours}   unit="h"     />
            <MetricCard icon="🩸" label="Glicose" value={latest.biomarkers.glucose_mg_dl} unit="mg/dL" />
            <MetricCard icon="💓" label="HRV"     value={latest.biomarkers.hrv_ms}        unit="ms"    />
          </View>

          {/* ── Score + Resumo da IA ── */}
          {latest.insight && (
            <Card mode="elevated" style={{ borderRadius: 16 }}>
              <Card.Content style={{ gap: 12 }}>
                {latest.insight.wellness_score !== null && (
                  <View style={{ alignItems: 'center', gap: 6 }}>
                    <Text
                      variant="displayMedium"
                      style={{ fontWeight: '700', color: theme.colors.primary }}
                    >
                      {latest.insight.wellness_score}
                      <Text variant="titleMedium" style={{ color: theme.colors.muted }}>
                        {' '}/100
                      </Text>
                    </Text>
                    <Text variant="bodySmall" style={{ color: theme.colors.muted }}>
                      Índice de bem-estar
                    </Text>
                    <ProgressBar
                      progress={latest.insight.wellness_score / 100}
                      style={{ width: '80%', height: 6, borderRadius: 3 }}
                    />
                  </View>
                )}

                <Divider />

                <Text variant="bodyLarge" style={{ lineHeight: 22 }}>
                  {latest.insight.summary}
                </Text>

                <Text variant="titleSmall" style={{ fontWeight: '700', marginTop: 4 }}>
                  Recomendações de hoje
                </Text>
                {latest.insight.recommendations.map((rec, i) => (
                  <RecommendationCard key={i} item={rec} />
                ))}

                <Text
                  variant="bodySmall"
                  style={{ color: theme.colors.muted, fontStyle: 'italic', marginTop: 4 }}
                >
                  Gerado por {latest.insight.generated_by.provider} ·{' '}
                  {latest.insight.generated_by.model}
                </Text>
              </Card.Content>
            </Card>
          )}

          {/* ── Histórico ── */}
          {readings.length > 1 && (
            <>
              <Text variant="titleLarge" style={{ fontWeight: '600', marginTop: 4 }}>
                Histórico
              </Text>
              {readings.slice(1).map((r) => (
                <Card key={r.id} mode="outlined" style={{ borderRadius: 12 }}>
                  <Card.Content style={{ gap: 2, paddingVertical: 10 }}>
                    <Text variant="labelLarge" style={{ fontWeight: '700' }}>
                      {formatDate(r.recorded_at)}
                    </Text>
                    <Text variant="bodySmall" style={{ color: theme.colors.muted }}>
                      Sono {r.biomarkers.sleep_hours}h · Glicose{' '}
                      {r.biomarkers.glucose_mg_dl} · HRV {r.biomarkers.hrv_ms}ms
                    </Text>
                  </Card.Content>
                </Card>
              ))}
            </>
          )}
        </>
      )}
    </ScrollView>
  );
}

function formatDate(iso: string | null): string {
  if (!iso) return '';
  return new Date(iso).toLocaleDateString('pt-BR', { day: '2-digit', month: 'short' });
}
