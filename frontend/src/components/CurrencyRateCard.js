import React from 'react';
import './CurrencyRateCard.css';

function CurrencyRateCard({ rate }) {
  const {
    code,
    name,
    nominal,
    value,
    normalized_value,
    previous_day_value,
    difference,
    difference_percent,
    trend,
  } = rate;

  const trendClass =
    trend === 'up' ? 'trend-up' : trend === 'down' ? 'trend-down' : 'trend-same';

  const trendArrow =
    trend === 'up' ? '\u25B2' : trend === 'down' ? '\u25BC' : '\u25CF';

  const formattedValue = parseFloat(normalized_value).toFixed(4);
  const formattedDiff = difference ? parseFloat(difference).toFixed(4) : null;
  const formattedPercent = difference_percent
    ? parseFloat(difference_percent).toFixed(2)
    : null;

  return (
    <div className={`rate-card ${trendClass}`}>
      <div className="rate-card-header">
        <span className="rate-code">{code}</span>
        <span className={`rate-trend-badge ${trendClass}`}>
          <span className="trend-arrow">{trendArrow}</span>
        </span>
      </div>

      <div className="rate-card-name">{name}</div>

      <div className="rate-card-value">
        <span className="main-value">{formattedValue}</span>
        <span className="rate-nominal">
          {nominal > 1 ? `per 1 unit (${nominal} in CBR)` : 'per 1 unit'}
        </span>
      </div>

      {nominal > 1 && (
        <div className="rate-raw-value">
          Raw CBR rate: {parseFloat(value).toFixed(4)} / {nominal}
        </div>
      )}

      {formattedDiff !== null && (
        <div className={`rate-card-diff ${trendClass}`}>
          <span className="diff-value">
            {parseFloat(difference) > 0 ? '+' : ''}
            {formattedDiff}
          </span>
          <span className="diff-percent">
            ({parseFloat(difference_percent) > 0 ? '+' : ''}
            {formattedPercent}%)
          </span>
        </div>
      )}

      {previous_day_value && (
        <div className="rate-prev">
          Previous: {parseFloat(previous_day_value).toFixed(4)}
        </div>
      )}
    </div>
  );
}

export default CurrencyRateCard;
