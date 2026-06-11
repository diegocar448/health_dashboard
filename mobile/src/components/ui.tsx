/**
 * Primitivos de UI — wrappers finos sobre React Native Paper.
 *
 * Mantém a interface dos componentes idêntica à versão anterior para que as
 * telas não precisem mudar suas props; só a implementação interna usa Paper.
 */
import React, { type ReactNode } from 'react';
import { ScrollView, View } from 'react-native';
import {
  Button as PaperButton,
  Card as PaperCard,
  HelperText,
  Text,
  TextInput,
} from 'react-native-paper';
import { useSafeAreaInsets } from 'react-native-safe-area-context';
import { useTheme } from '@/theme/ThemeContext';

export function Screen({ children }: { children: ReactNode }) {
  const { theme } = useTheme();
  const insets = useSafeAreaInsets();
  return (
    <ScrollView
      style={{ flex: 1, backgroundColor: theme.colors.bg }}
      contentContainerStyle={{
        padding: theme.spacing(2),
        gap: theme.spacing(2),
        paddingTop: theme.spacing(2) + insets.top,
        paddingBottom: theme.spacing(2) + insets.bottom,
      }}
      keyboardShouldPersistTaps="handled"
    >
      {children}
    </ScrollView>
  );
}

export function Card({
  children,
  style,
}: {
  children: ReactNode;
  style?: object;
}) {
  const { theme } = useTheme();
  return (
    // backgroundColor explícito = theme.colors.card: anula o "surface tint" de
    // elevação do Paper (que, no tema escuro, clareava o fundo). Sem isso, o
    // fundo real do card não bate com o notch do label dos TextInput outlined,
    // e a borda "risca" o label ("Horas de sono", "Glicose"…).
    <PaperCard
      style={[{ borderRadius: 16, backgroundColor: theme.colors.card }, style]}
      mode="elevated"
    >
      <PaperCard.Content style={{ gap: 12, paddingTop: 20 }}>{children}</PaperCard.Content>
    </PaperCard>
  );
}

export function Button({
  label,
  onPress,
  loading = false,
  variant = 'primary',
}: {
  label: string;
  onPress: () => void;
  loading?: boolean;
  variant?: 'primary' | 'ghost';
}) {
  return (
    <PaperButton
      mode={variant === 'ghost' ? 'text' : 'contained'}
      onPress={onPress}
      loading={loading}
      disabled={loading}
      contentStyle={{ paddingVertical: 4 }}
      labelStyle={{ fontSize: 15, fontWeight: '700' }}
    >
      {label}
    </PaperButton>
  );
}

export function TextField({
  label,
  value,
  onChangeText,
  placeholder,
  keyboardType,
  secureTextEntry,
  autoCapitalize = 'none',
  error,
}: {
  label: string;
  value: string;
  onChangeText: (t: string) => void;
  placeholder?: string;
  keyboardType?: 'default' | 'email-address' | 'numeric' | 'phone-pad' | 'decimal-pad' | 'number-pad';
  secureTextEntry?: boolean;
  autoCapitalize?: 'none' | 'sentences' | 'words' | 'characters';
  error?: string;
}) {
  const { theme } = useTheme();
  return (
    <View style={{ gap: 6 }}>
      {/*
        Label como texto FIXO acima do campo, em vez do label flutuante do Paper.
        O label flutuante do TextInput outlined depende de um "notch" (recorte na
        borda) que não é renderizado corretamente no React Native 0.85
        (New Architecture/Fabric) — a borda superior acaba "riscando" o texto do
        label. Tirando o label flutuante, o bug desaparece e o visual fica limpo.
      */}
      <Text
        variant="bodySmall"
        style={{ color: error ? theme.colors.danger : theme.colors.muted, fontWeight: '600' }}
      >
        {label}
      </Text>
      <TextInput
        mode="outlined"
        value={value}
        onChangeText={onChangeText}
        placeholder={placeholder}
        keyboardType={keyboardType}
        secureTextEntry={secureTextEntry}
        autoCapitalize={autoCapitalize}
        error={!!error}
      />
      {error ? (
        <HelperText type="error" visible={!!error} style={{ paddingHorizontal: 0 }}>
          {error}
        </HelperText>
      ) : null}
    </View>
  );
}

/** Cabeçalho de seção reutilizável. */
export function SectionTitle({ children }: { children: ReactNode }) {
  return (
    <Text variant="titleLarge" style={{ fontWeight: '600' }}>
      {children}
    </Text>
  );
}
