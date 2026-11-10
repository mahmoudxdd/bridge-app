import { bootstrapApplication } from '@angular/platform-browser';
import { appConfig } from './app/app.config';
import { AppComponent } from './app/app.component';

fetch('/assets/runtime-config.json', { cache: 'no-store' })
  .then(async (response) => {
    if (!response.ok) {
      throw new Error(`Failed to load runtime configuration: ${response.status}`);
    }

    const config: unknown = await response.json();
    if (
      typeof config !== 'object'
      || config === null
      || !('apiUrl' in config)
      || typeof config.apiUrl !== 'string'
      || !config.apiUrl
    ) {
      throw new Error('Runtime configuration must contain a non-empty apiUrl.');
    }

    window.__BRIDGE_CONFIG__ = { apiUrl: config.apiUrl };
    return bootstrapApplication(AppComponent, appConfig);
  })
  .catch((error) => console.error('Unable to start Bridge frontend:', error));
