const API_BASE_URL = process.env.REACT_APP_API_BASE_URL || 'http://localhost:8080/api';

export async function fetchWidgetRates() {
  const response = await fetch(`${API_BASE_URL}/widget/rates`);

  if (!response.ok) {
    throw new Error(`API error: ${response.status} ${response.statusText}`);
  }

  return response.json();
}

export async function fetchCurrencies() {
  const response = await fetch(`${API_BASE_URL}/currencies`);

  if (!response.ok) {
    throw new Error(`API error: ${response.status} ${response.statusText}`);
  }

  return response.json();
}

export async function triggerSync() {
  const response = await fetch(`${API_BASE_URL}/rates/sync`, {
    method: 'POST',
  });

  if (!response.ok) {
    throw new Error(`API error: ${response.status} ${response.statusText}`);
  }

  return response.json();
}
