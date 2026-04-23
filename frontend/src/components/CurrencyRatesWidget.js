import React from 'react';
import { useRates } from '../hooks/useRates';
import CurrencyRateCard from './CurrencyRateCard';
import './CurrencyRatesWidget.css';

function CurrencyRatesWidget() {
  const { rates, loading, error, lastUpdated, refreshInterval, reload } = useRates();

  if (loading) {
    return (
      <div className="widget">
        <div className="widget-loading">
          <div className="spinner" />
          <p>Loading exchange rates...</p>
        </div>
      </div>
    );
  }

  if (error) {
    return (
      <div className="widget">
        <div className="widget-error">
          <p className="error-icon">!</p>
          <p className="error-message">Failed to load rates</p>
          <p className="error-detail">{error}</p>
          <button className="retry-button" onClick={reload}>
            Retry
          </button>
        </div>
      </div>
    );
  }

  if (rates.length === 0) {
    return (
      <div className="widget">
        <div className="widget-empty">
          <p>No exchange rates available.</p>
          <p className="empty-hint">
            Run the sync command to fetch today's rates.
          </p>
        </div>
      </div>
    );
  }

  return (
    <div className="widget">
      <div className="widget-grid">
        {rates.map((rate) => (
          <CurrencyRateCard key={rate.code} rate={rate} />
        ))}
      </div>
      <div className="widget-footer">
        <span className="footer-update">
          Last updated: {lastUpdated ? lastUpdated.toLocaleTimeString() : '—'}
        </span>
        <span className="footer-refresh">
          Auto-refresh: {refreshInterval}s
        </span>
      </div>
    </div>
  );
}

export default CurrencyRatesWidget;
