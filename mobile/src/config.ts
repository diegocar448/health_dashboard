/**
 * Configuração de runtime do app.
 *
 * A URL da API vem de EXPO_PUBLIC_API_URL (definida em .env), com um padrão
 * sensato para desenvolvimento local. Centralizar aqui evita espalhar a URL
 * por toda a camada de rede.
 */
export const API_URL =
  process.env.EXPO_PUBLIC_API_URL?.replace(/\/$/, '') ?? 'http://localhost:9000/api';
