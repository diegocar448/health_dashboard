/**
 * Tela de autenticação (login + cadastro).
 */
import React, { useState } from 'react';
import { View } from 'react-native';
import { Text } from 'react-native-paper';
import MaterialCommunityIcons from '@expo/vector-icons/MaterialCommunityIcons';
import { Button, Card, Screen, TextField } from '@/components/ui';
import { useAuth } from '@/auth/AuthContext';
import { ApiError } from '@/api/client';
import { useTheme } from '@/theme/ThemeContext';

export function LoginScreen() {
  const { login, register } = useAuth();
  const { theme } = useTheme();

  const [mode, setMode]         = useState<'login' | 'register'>('login');
  const [name, setName]         = useState('');
  const [email, setEmail]       = useState('demo@health.test');
  const [password, setPassword] = useState('password');
  const [confirm, setConfirm]   = useState('');
  const [loading, setLoading]   = useState(false);
  const [error, setError]       = useState<string | null>(null);

  async function submit(): Promise<void> {
    setLoading(true);
    setError(null);
    try {
      if (mode === 'login') {
        await login(email.trim(), password);
      } else {
        await register(name.trim(), email.trim(), password, confirm);
      }
    } catch (e) {
      setError(e instanceof ApiError ? e.message : 'Algo deu errado.');
    } finally {
      setLoading(false);
    }
  }

  return (
    <Screen>
      <View style={{ alignItems: 'center', gap: 4, marginTop: theme.spacing(4) }}>
        {/*
          Ícone VETORIAL em vez do emoji 🫀: emojis grandes em <Text> são
          cortados no Android (o glifo excede o lineHeight e varia por aparelho).
          O vetorial escala sem cortar e segue a cor da marca.
        */}
        <MaterialCommunityIcons name="heart-pulse" size={72} color={theme.colors.primary} />
        <Text variant="headlineMedium" style={{ fontWeight: '600' }}>
          Health Dashboard
        </Text>
        <Text variant="bodyMedium" style={{ color: theme.colors.muted }}>
          Acompanhe seus biomarcadores com IA
        </Text>
      </View>

      <Card>
        {mode === 'register' && (
          <TextField
            label="Nome"
            value={name}
            onChangeText={setName}
            placeholder="Seu nome"
            autoCapitalize="words"
          />
        )}
        <TextField
          label="E-mail"
          value={email}
          onChangeText={setEmail}
          placeholder="voce@email.com"
          keyboardType="email-address"
        />
        <TextField
          label="Senha"
          value={password}
          onChangeText={setPassword}
          placeholder="••••••••"
          secureTextEntry
        />
        {mode === 'register' && (
          <TextField
            label="Confirmar senha"
            value={confirm}
            onChangeText={setConfirm}
            placeholder="••••••••"
            secureTextEntry
          />
        )}

        {error ? (
          <Text variant="bodySmall" style={{ color: theme.colors.danger }}>
            {error}
          </Text>
        ) : null}

        <Button
          label={mode === 'login' ? 'Entrar' : 'Criar conta'}
          onPress={submit}
          loading={loading}
        />
        <Button
          label={
            mode === 'login'
              ? 'Não tem conta? Cadastre-se'
              : 'Já tem conta? Entrar'
          }
          variant="ghost"
          onPress={() => {
            setError(null);
            setMode(mode === 'login' ? 'register' : 'login');
          }}
        />
      </Card>

      {mode === 'login' && (
        <Text
          variant="bodySmall"
          style={{ textAlign: 'center', color: theme.colors.muted }}
        >
          Demo: demo@health.test / password
        </Text>
      )}
    </Screen>
  );
}
