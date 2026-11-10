declare global {
  interface Window {
    __BRIDGE_CONFIG__?: {
      apiUrl: string;
    };
  }
}

export const environment = {
  production: false,
  get apiUrl(): string {
    return window.__BRIDGE_CONFIG__?.apiUrl ?? '/api';
  },
  appName: 'Bridge - Système de Gestion des Changes',
  version: '1.0.0'
};
