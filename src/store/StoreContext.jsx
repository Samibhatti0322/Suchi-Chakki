import { createContext, useContext, useState, useEffect, useCallback } from 'react';
import { API_BASE_URL } from '../config';

const STORE_SETTINGS_CACHE_KEY = 'store_settings_cache';

const DEFAULT_STORE_SETTINGS = {
  storeName: 'Atta Chakki',
  logo: '',
  phone: '+92 3228483029',
  email: '',
  address: 'Lahore, Pakistan',
  openingTime: '08:00',
  closingTime: '20:00',
  deliveryAreas: 'Lahore',
  announcement: '',
};

/**
 * Read cached store settings synchronously (safe for SSR/tests/non-React utilities).
 */
export function getCachedStoreSettings() {
  try {
    if (typeof window === 'undefined' || !window.localStorage) {
      return DEFAULT_STORE_SETTINGS;
    }
    const raw = window.localStorage.getItem(STORE_SETTINGS_CACHE_KEY);
    if (!raw) return DEFAULT_STORE_SETTINGS;
    const parsed = JSON.parse(raw);
    if (parsed && typeof parsed === 'object') {
      return { ...DEFAULT_STORE_SETTINGS, ...parsed };
    }
  } catch {
    // Ignore malformed cache
  }
  return DEFAULT_STORE_SETTINGS;
}

export function getCachedStoreName() {
  const cached = getCachedStoreSettings();
  return (cached.storeName || DEFAULT_STORE_SETTINGS.storeName).trim();
}

const StoreContext = createContext({
  storeSettings: DEFAULT_STORE_SETTINGS,
  storeName: DEFAULT_STORE_SETTINGS.storeName,
  storeLogo: null,
  isLoaded: false,
  refreshStoreSettings: async () => {},
});

export function StoreProvider({ children }) {
  const [storeSettings, setStoreSettings] = useState(() => getCachedStoreSettings());
  const [isLoaded, setIsLoaded] = useState(false);

  const refreshStoreSettings = useCallback(async () => {
    try {
      const response = await fetch(`${API_BASE_URL}/get_store_settings.php`);
      const data = await response.json();
      if (data.success && data.settings) {
        const merged = {
          ...DEFAULT_STORE_SETTINGS,
          ...data.settings,
          storeName: (data.settings.storeName || DEFAULT_STORE_SETTINGS.storeName).trim(),
        };
        setStoreSettings(merged);
        try {
          window.localStorage.setItem(STORE_SETTINGS_CACHE_KEY, JSON.stringify(merged));
        } catch {
          // Ignore storage quota errors
        }
      }
    } catch (error) {
      console.error('Could not load store settings:', error);
    } finally {
      setIsLoaded(true);
    }
  }, []);

  useEffect(() => {
    refreshStoreSettings();

    const handleSettingsUpdate = () => {
      refreshStoreSettings();
    };

    window.addEventListener('settingsUpdated', handleSettingsUpdate);
    return () => window.removeEventListener('settingsUpdated', handleSettingsUpdate);
  }, [refreshStoreSettings]);

  const storeName = (storeSettings.storeName || DEFAULT_STORE_SETTINGS.storeName).trim();
  const storeLogo = storeSettings.logo || null;

  return (
    <StoreContext.Provider
      value={{
        storeSettings,
        storeName,
        storeLogo,
        isLoaded,
        refreshStoreSettings,
      }}
    >
      {children}
    </StoreContext.Provider>
  );
}

export function useStore() {
  return useContext(StoreContext);
}
