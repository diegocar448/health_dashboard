/**
 * Tela de nova leitura — formulário com inputs Paper e resultado inline da IA.
 */
import React, { useState } from 'react';
import { View } from 'react-native';
import { Divider, Text } from 'react-native-paper';
import { Button, Card, Screen, TextField } from '@/components/ui';
import { RecommendationCard } from '@/components/RecommendationCard';
import { api, ApiError } from '@/api/client';
import type { HealthInsight } from '@/api/types';
import { useTheme } from '@/theme/ThemeContext';

export function AddReadingScreen({ onSaved }: { onSaved: () => void }) {
  const { theme } = useTheme();

  const [sleep,   setSleep]   = useState('7.5');
  const [glucose, setGlucose] = useState('95');
  const [hrv,     setHrv]     = useState('55');

  const [loading,      setLoading]      = useState(false);
  const [errors,       setErrors]       = useState<Record<string, string[]>>({});
  const [generalError, setGeneralError] = useState<string | null>(null);
  const [insight,      setInsight]      = useState<HealthInsight | null>(null);

  async function submit(): Promise<void> {
    setLoading(true);
    setErrors({});
    setGeneralError(null);
    setInsight(null);
    try {
      const { data } = await api.createReading({
        sleep_hours:   Number(sleep.replace(',', '.')),
        glucose_mg_dl: Number(glucose),
        hrv_ms:        Number(hrv),
      });
      setInsight(data.insight ?? null);
    } catch (e) {
      if (e instanceof ApiError) {
        setErrors(e.errors);
        if (Object.keys(e.errors).length === 0) setGeneralError(e.message);
      } else {
        setGeneralError('Erro inesperado.');
      }
    } finally {
      setLoading(false);
    }
  }

  return (
    <Screen>
      <Text variant="headlineSmall" style={{ fontWeight: '600' }}>
        Nova leitura
      </Text>
      <Text variant="bodyMedium" style={{ color: theme.colors.muted }}>
        Informe seus biomarcadores. A IA interpreta e sugere hábitos.
      </Text>

      <Card>
        <TextField
          label="Horas de sono"
          value={sleep}
          onChangeText={setSleep}
          keyboardType="decimal-pad"
          placeholder="Ex.: 7.5"
          error={errors.sleep_hours?.[0]}
        />
        <TextField
          label="Glicose (mg/dL)"
          value={glucose}
          onChangeText={setGlucose}
          keyboardType="number-pad"
          placeholder="Ex.: 95"
          error={errors.glucose_mg_dl?.[0]}
        />
        <TextField
          label="HRV (ms)"
          value={hrv}
          onChangeText={setHrv}
          keyboardType="number-pad"
          placeholder="Ex.: 55"
          error={errors.hrv_ms?.[0]}
        />

        {generalError ? (
          <Text variant="bodySmall" style={{ color: theme.colors.danger }}>
            {generalError}
          </Text>
        ) : null}

        <Button label="Analisar com IA ✨" onPress={submit} loading={loading} />
      </Card>

      {insight && (
        <Card>
          <Text variant="titleMedium" style={{ fontWeight: '800' }}>
            ✨ Resultado
          </Text>
          <Text variant="bodyLarge" style={{ lineHeight: 22 }}>
            {insight.summary}
          </Text>
          <Divider />
          <Text variant="titleSmall" style={{ fontWeight: '700' }}>
            Recomendações
          </Text>
          <View style={{ gap: 4 }}>
            {insight.recommendations.map((rec, i) => (
              <RecommendationCard key={i} item={rec} />
            ))}
          </View>
          <Button label="Ver no dashboard" variant="ghost" onPress={onSaved} />
        </Card>
      )}
    </Screen>
  );
}
