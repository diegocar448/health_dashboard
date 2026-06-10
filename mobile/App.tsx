/**
 * Ponto de entrada do app.
 *
 * Shell principal usa Appbar.Header do Paper para o cabeçalho e
 * BottomNavigation.Bar para as abas — ambos reagem ao tema MD3 automaticamente.
 */
import React, { useCallback, useState } from 'react';
import { View } from 'react-native';
import { Appbar, BottomNavigation } from 'react-native-paper';
import { SafeAreaProvider } from 'react-native-safe-area-context';
import * as SplashScreen from 'expo-splash-screen';
import { AuthProvider, useAuth } from '@/auth/AuthContext';
import { ThemeProvider, useTheme } from '@/theme/ThemeContext';
import { LoginScreen } from '@/screens/LoginScreen';
import { DashboardScreen } from '@/screens/DashboardScreen';
import { AddReadingScreen } from '@/screens/AddReadingScreen';
import { TrendsScreen } from '@/screens/TrendsScreen';

// Mantém o splash nativo (coração no teal) visível desde o launch até o app
// terminar o boot (sessão + tema). Sem isso, o Expo esconderia o splash cedo
// demais, deixando um flash em branco antes da UI montar.
void SplashScreen.preventAutoHideAsync();
SplashScreen.setOptions({ duration: 400, fade: true });

type Tab = 'dashboard' | 'add' | 'trends';

const ROUTES: {
  key: Tab;
  title: string;
  focusedIcon: string;
  unfocusedIcon: string;
}[] = [
  { key: 'dashboard', title: 'Dashboard',    focusedIcon: 'view-dashboard',    unfocusedIcon: 'view-dashboard-outline' },
  { key: 'add',       title: 'Nova leitura', focusedIcon: 'plus-circle',       unfocusedIcon: 'plus-circle-outline' },
  { key: 'trends',    title: 'Tendências',   focusedIcon: 'chart-line',        unfocusedIcon: 'chart-bar' },
];

function MainShell() {
  const { user, logout } = useAuth();
  const { mode, toggleTheme } = useTheme();
  const [tab, setTab] = useState<Tab>('dashboard');

  const tabIndex = ROUTES.findIndex((r) => r.key === tab);

  return (
    <View style={{ flex: 1 }}>
      <Appbar.Header elevated>
        <Appbar.Content
          title={`Olá, ${user?.name ?? ''}`}
          titleStyle={{ fontSize: 18, fontWeight: '800' }}
        />
        <Appbar.Action
          icon={mode === 'dark' ? 'weather-sunny' : 'moon-waning-crescent'}
          onPress={toggleTheme}
          accessibilityLabel="Alternar tema"
        />
        <Appbar.Action
          icon="logout"
          onPress={logout}
          accessibilityLabel="Sair"
        />
      </Appbar.Header>

      <View style={{ flex: 1 }}>
        {tab === 'dashboard' && <DashboardScreen />}
        {tab === 'add' && (
          <AddReadingScreen onSaved={() => setTab('dashboard')} />
        )}
        {tab === 'trends' && <TrendsScreen />}
      </View>

      <BottomNavigation.Bar
        navigationState={{ index: tabIndex, routes: ROUTES }}
        onTabPress={({ route }) => setTab(route.key)}
      />
    </View>
  );
}

function Root() {
  const { user, booting } = useAuth();

  // Esconde o splash nativo só depois que a primeira tela real montou — evita
  // qualquer "flash" entre o splash e o conteúdo.
  const onLayoutRootView = useCallback(() => {
    if (!booting) void SplashScreen.hideAsync();
  }, [booting]);

  // Enquanto o boot não termina, retorna null e o splash nativo segue na tela.
  if (booting) return null;

  return (
    <View style={{ flex: 1 }} onLayout={onLayoutRootView}>
      {user ? <MainShell /> : <LoginScreen />}
    </View>
  );
}

function AppWithTheme() {
  return (
    <AuthProvider>
      <Root />
    </AuthProvider>
  );
}

export default function App() {
  return (
    <SafeAreaProvider>
      <ThemeProvider>
        <AppWithTheme />
      </ThemeProvider>
    </SafeAreaProvider>
  );
}
