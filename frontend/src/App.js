import React from 'react';
import CurrencyRatesWidget from './components/CurrencyRatesWidget';
import './App.css';

function App() {
  return (
    <div className="app">
      <header className="app-header">
        <h1>Exchange Rates</h1>
        <p className="app-subtitle">Central Bank of Russia — Daily Rates</p>
      </header>
      <main className="app-main">
        <CurrencyRatesWidget />
      </main>
    </div>
  );
}

export default App;
