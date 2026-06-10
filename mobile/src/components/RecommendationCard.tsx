/**
 * Cartão de recomendação gerada pela IA — Paper List.Item com ícone emoji.
 */
import React from 'react';
import { Text, View } from 'react-native';
import { List } from 'react-native-paper';
import { categoryIcon } from '@/theme';
import type { Recommendation } from '@/api/types';

export function RecommendationCard({ item }: { item: Recommendation }) {
  return (
    <List.Item
      title={item.title}
      description={item.description}
      titleStyle={{ fontWeight: '700', fontSize: 14 }}
      descriptionStyle={{ fontSize: 13, lineHeight: 18 }}
      descriptionNumberOfLines={3}
      left={() => (
        <View style={{ justifyContent: 'center', paddingLeft: 4, paddingRight: 8 }}>
          <Text style={{ fontSize: 24 }}>{categoryIcon(item.category)}</Text>
        </View>
      )}
      style={{ paddingHorizontal: 0, paddingVertical: 2 }}
    />
  );
}
