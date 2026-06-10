/**
 * Cartão de biomarcador — usa Paper Card com layout centrado e MD3 typography.
 */
import React from 'react';
import { View } from 'react-native';
import { Card, Text } from 'react-native-paper';

export function MetricCard({
  icon,
  label,
  value,
  unit,
}: {
  icon: string;
  label: string;
  value: string | number;
  unit: string;
}) {
  return (
    <Card style={{ flex: 1, borderRadius: 16 }} mode="elevated">
      <Card.Content style={{ alignItems: 'center', paddingVertical: 12, gap: 2 }}>
        <Text style={{ fontSize: 26 }}>{icon}</Text>
        <View style={{ flexDirection: 'row', alignItems: 'baseline', gap: 2 }}>
          <Text variant="headlineSmall" style={{ fontWeight: '800' }}>
            {value}
          </Text>
          <Text variant="bodySmall">{unit}</Text>
        </View>
        <Text variant="bodySmall" style={{ textAlign: 'center' }}>{label}</Text>
      </Card.Content>
    </Card>
  );
}
