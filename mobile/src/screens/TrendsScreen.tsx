/**
 * Tendências e anomalias detectadas pela IA a partir do histórico.
 */
import React, { useEffect, useState } from 'react';
import { View } from 'react-native';
import {
  ActivityIndicator,
  Card,
  Divider,
  List,
  Text,
} from 'react-native-paper';
import { Screen } from '@/components/ui';
import { api, ApiError } from '@/api/client';
import type { TrendAnalysis, TrendSignal } from '@/api/types';
import { useTheme } from '@/theme/ThemeContext';

const METRIC_LABEL: Record<string, string> = {
  sleep_hours:   'Sono',
  glucose_mg_dl: 'Glicose',
  hrv_ms:        'HRV',
};

const DIRECTION_ICON: Record<string, string> = {
  rising:  '↗️',
  falling: '↘️',
  stable:  '➡️',
};

export function TrendsScreen() {
  const { theme } = useTheme();

  const [data,    setData]    = useState<TrendAnalysis | null>(null);
  const [loading, setLoading] = useState(true);
  const [error,   setError]   = useState<string | null>(null);

  useEffect(() => {
    (async () => {
      try {
        const res = await api.getTrends();
        setData(res.data);
      } catch (e) {
        setError(e instanceof ApiError ? e.message : 'Erro ao carregar.');
      } finally {
        setLoading(false);
      }
    })();
  }, []);

  if (loading) {
    return (
      <View style={{ flex: 1, alignItems: 'center', justifyContent: 'center', backgroundColor: theme.colors.bg }}>
        <ActivityIndicator size="large" />
      </View>
    );
  }

  return (
    <Screen>
      <Text variant="headlineSmall" style={{ fontWeight: '600' }}>
        Tendências & anomalias
      </Text>
      <Text variant="bodyMedium" style={{ color: theme.colors.muted }}>
        Análise do seu histórico pela IA
      </Text>

      {error ? (
        <Text variant="bodyMedium" style={{ color: theme.colors.danger }}>
          {error}
        </Text>
      ) : null}

      {data && (
        <>
          {/* ── Visão geral ── */}
          <Card mode="elevated" style={{ borderRadius: 16 }}>
            <Card.Content>
              <Text variant="bodyLarge" style={{ lineHeight: 22 }}>
                {data.overview}
              </Text>
            </Card.Content>
          </Card>

          {/* ── Sinais por métrica ── */}
          {data.signals.length > 0 && (
            <Card mode="elevated" style={{ borderRadius: 16 }}>
              <Card.Content style={{ gap: 4 }}>
                <Text variant="titleMedium" style={{ fontWeight: '600', marginBottom: 4 }}>
                  Direção de cada indicador
                </Text>
                {data.signals.map((sig: TrendSignal, i) => (
                  <React.Fragment key={i}>
                    <List.Item
                      title={METRIC_LABEL[sig.metric] ?? sig.metric}
                      description={sig.note}
                      titleStyle={{ fontWeight: '700', fontSize: 14 }}
                      descriptionStyle={{ fontSize: 13 }}
                      left={() => (
                        <View style={{ justifyContent: 'center', paddingHorizontal: 8 }}>
                          <Text style={{ fontSize: 22 }}>
                            {DIRECTION_ICON[sig.direction] ?? '➡️'}
                          </Text>
                        </View>
                      )}
                      style={{ paddingHorizontal: 0 }}
                    />
                    {i < data.signals.length - 1 && <Divider />}
                  </React.Fragment>
                ))}
              </Card.Content>
            </Card>
          )}

          {/* ── Alertas ── */}
          <Card mode="elevated" style={{ borderRadius: 16 }}>
            <Card.Content style={{ gap: 8 }}>
              <Text variant="titleMedium" style={{ fontWeight: '700' }}>
                Alertas
              </Text>
              {data.alerts.length === 0 ? (
                <Text variant="bodyMedium" style={{ color: theme.colors.muted }}>
                  Nenhuma anomalia preocupante detectada. 👍
                </Text>
              ) : (
                <View style={{ gap: 8 }}>
                  {data.alerts.map((alert, i) => (
                    // Linha (ícone fixo + texto flex:1) em vez de Chip: textos
                    // longos da IA quebram em várias linhas em vez de serem
                    // cortados na borda.
                    <View
                      key={i}
                      style={{
                        flexDirection: 'row',
                        alignItems: 'flex-start',
                        gap: 8,
                        backgroundColor: theme.colors.warning + '22',
                        borderRadius: 10,
                        paddingVertical: 10,
                        paddingHorizontal: 12,
                      }}
                    >
                      <Text style={{ fontSize: 16, lineHeight: 20 }}>⚠️</Text>
                      <Text variant="bodyMedium" style={{ flex: 1, lineHeight: 20 }}>
                        {alert}
                      </Text>
                    </View>
                  ))}
                </View>
              )}
            </Card.Content>
          </Card>

          <Text
            variant="bodySmall"
            style={{ color: theme.colors.muted, fontStyle: 'italic', textAlign: 'center' }}
          >
            Gerado por {data.generated_by.provider} · {data.generated_by.model}
          </Text>
        </>
      )}
    </Screen>
  );
}
