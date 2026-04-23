import { useState, useEffect, useCallback, useRef } from 'react';
import { fetchWidgetRates } from '../services/api';

export function useRates() {
  const [rates, setRates] = useState([]);
  const [refreshInterval, setRefreshInterval] = useState(60);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState(null);
  const [lastUpdated, setLastUpdated] = useState(null);
  const intervalRef = useRef(null);

  const loadRates = useCallback(async () => {
    try {
      setError(null);
      const data = await fetchWidgetRates();
      setRates(data.rates || []);
      setRefreshInterval(data.refresh_interval || 60);
      setLastUpdated(new Date());
    } catch (err) {
      setError(err.message);
    } finally {
      setLoading(false);
    }
  }, []);

  useEffect(() => {
    loadRates();
  }, [loadRates]);

  useEffect(() => {
    if (intervalRef.current) {
      clearInterval(intervalRef.current);
    }

    intervalRef.current = setInterval(() => {
      loadRates();
    }, refreshInterval * 1000);

    return () => {
      if (intervalRef.current) {
        clearInterval(intervalRef.current);
      }
    };
  }, [refreshInterval, loadRates]);

  return {
    rates,
    loading,
    error,
    lastUpdated,
    refreshInterval,
    reload: loadRates,
  };
}
