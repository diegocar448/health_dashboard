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
  return (
    <PaperCard style={[{ borderRadius: 16 }, style]} mode="elevated">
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
    <View>
      <TextInput
        mode="outlined"
        label={label}
        value={value}
        onChangeText={onChangeText}
        placeholder={placeholder}
        keyboardType={keyboardType}
        secureTextEntry={secureTextEntry}
        autoCapitalize={autoCapitalize}
        error={!!error}
        // O "notch" do label (modo outlined) usa a cor de fundo do input para
        // cortar a borda. Igualando à cor do Card, o label deixa de ser
        // "riscado" pela borda — visível sobretudo no tema escuro.
        style={{ backgroundColor: theme.colors.card }}
      />
      {error ? (
        <HelperText type="error" visible={!!error}>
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
